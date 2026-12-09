<?php
declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

define('BLOOMCO_ROOT', dirname(__DIR__));
require BLOOMCO_ROOT . '/app/config/application.php';
require BLOOMCO_ROOT . '/app/config/database.php';

// In dependency order, with the primary key columns used for portable row ordering.
const BLOOMCO_MIGRATION_TABLES = [
    'users' => ['id'],
    'products' => ['id'],
    'categories' => ['id'],
    'orders' => ['id'],
    'order_items' => ['order_id', 'product_id'],
    'contact_messages' => ['id'],
    'newsletter_subscribers' => ['id'],
    'site_settings' => ['setting_key'],
    'customer_reviews' => ['id'],
    'fulfillment_blackouts' => ['blackout_date'],
    'fulfillment_slots' => ['fulfillment_date', 'slot_code'],
    'promo_codes' => ['code'],
    'customer_carts' => ['user_id'],
    'account_profiles' => ['user_id'],
    'customer_addresses' => ['id'],
    'customer_wishlist' => ['user_id', 'product_id'],
    'password_reset_tokens' => ['user_id'],
];

const BLOOMCO_MIGRATION_CORE_TABLES = [
    'users', 'products', 'orders', 'order_items', 'contact_messages', 'newsletter_subscribers',
];

function migrationMysqlConnection(): PDO
{
    $host = getenv('MYSQL_HOST');
    $port = getenv('MYSQL_PORT');
    $database = getenv('MYSQL_DATABASE');
    $username = getenv('MYSQL_USERNAME');
    $password = getenv('MYSQL_PASSWORD');
    if ($host === false || !preg_match('/\A[a-zA-Z0-9.:-]+\z/', $host)
        || !filter_var($port, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 65535]])
        || $database === false || !preg_match('/\A[a-zA-Z0-9_]+\z/', $database)
        || $username === false || $username === '') {
        throw new RuntimeException('Set MYSQL_HOST, MYSQL_PORT, MYSQL_DATABASE and MYSQL_USERNAME in the CLI environment.');
    }

    $mysqlAttribute = static function (string $name): int {
        $modern = 'Pdo\\Mysql::ATTR_' . $name;
        return constant(defined($modern) ? $modern : 'PDO::MYSQL_ATTR_' . $name);
    };
    $options = [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_EMULATE_PREPARES => false,
        $mysqlAttribute('USE_BUFFERED_QUERY') => false,
    ];
    $ca = getenv('MYSQL_SSL_CA');
    if ($ca !== false && $ca !== '') {
        if (!is_file($ca) || !is_readable($ca)) {
            throw new RuntimeException('MYSQL_SSL_CA must point to a readable certificate file.');
        }
        $options[$mysqlAttribute('SSL_CA')] = $ca;
        $options[$mysqlAttribute('SSL_VERIFY_SERVER_CERT')] = true;
    }

    return new PDO(
        "mysql:host={$host};port={$port};dbname={$database};charset=utf8mb4",
        $username,
        $password === false ? '' : $password,
        $options
    );
}

function migrationRowValues(array $row, array $types): array
{
    foreach ($types as $column => $type) {
        if ($row[$column] === null) {
            continue;
        }
        if (is_string($row[$column]) && str_contains($row[$column], "\0")) {
            throw new RuntimeException("The column {$column} contains a zero byte, which PostgreSQL text cannot store.");
        }
        $row[$column] = $type === 'boolean' ? match ($row[$column]) {
            true, 1, '1', 'true', 't' => 'true',
            false, 0, '0', 'false', 'f' => 'false',
            default => throw new RuntimeException("Unrecognized Boolean value in {$column}."),
        } : (string)$row[$column];
    }
    return array_values($row);
}

function migrationTableData(PDO $source, PDO $target, string $table, array $keys, int|string|null $nextMysqlId): array
{
    $columns = $source->query("SELECT COLUMN_NAME FROM information_schema.COLUMNS
        WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = '{$table}' ORDER BY ORDINAL_POSITION")->fetchAll(PDO::FETCH_COLUMN);
    $targetColumns = $target->query("SELECT column_name, data_type FROM information_schema.columns
        WHERE table_schema = 'public' AND table_name = '{$table}'")->fetchAll(PDO::FETCH_KEY_PAIR);
    if (array_diff($columns, array_keys($targetColumns)) || array_diff($keys, $columns)) {
        throw new RuntimeException('The source columns do not match the PostgreSQL schema. Review schema drift before migrating.');
    }

    $types = [];
    $mysqlColumns = [];
    $postgresColumns = [];
    $postgresVerificationColumns = [];
    foreach ($columns as $column) {
        // Allow only the column names defined by the BloomCo schema.
        if (!preg_match('/\A[a-z][a-z0-9_]*\z/', $column)) {
            throw new RuntimeException('Unsupported source column name.');
        }
        $type = $types[$column] = $targetColumns[$column];
        $mysqlColumns[] = "`{$column}`";
        $postgresColumns[] = '"' . $column . '"';
        $postgresVerificationColumns[] = match ($type) {
            'timestamp with time zone' => "\"{$column}\" AT TIME ZONE 'UTC' AS \"{$column}\"",
            'character' => "\"{$column}\"::TEXT AS \"{$column}\"",
            default => '"' . $column . '"',
        };
    }

    $mysqlOrder = [];
    $postgresOrder = [];
    foreach ($keys as $key) {
        $textKey = $types[$key] === 'character varying';
        $mysqlOrder[] = $textKey ? "CAST(CONVERT(`{$key}` USING utf8mb4) AS BINARY)" : "`{$key}`";
        $postgresOrder[] = $textKey ? "\"{$key}\" COLLATE \"C\"" : '"' . $key . '"';
    }

    $count = $source->query("SELECT COUNT(*) FROM `{$table}`");
    $sourceCount = (int)$count->fetchColumn();
    $count->closeCursor();
    $sourceRows = $source->query('SELECT ' . implode(', ', $mysqlColumns) . " FROM `{$table}` ORDER BY " . implode(', ', $mysqlOrder));
    $insert = $target->prepare('INSERT INTO public.' . $table . ' (' . implode(', ', $postgresColumns) . ') VALUES (' .
        implode(', ', array_fill(0, count($columns), '?')) . ')');
    $sourceHash = hash_init('sha256');
    $copied = 0;
    while ($row = $sourceRows->fetch(PDO::FETCH_ASSOC)) {
        $values = migrationRowValues($row, $types);
        $insert->execute($values);
        hash_update($sourceHash, serialize($values));
        $copied++;
    }
    $sourceRows->closeCursor();

    $targetCount = (int)$target->query("SELECT COUNT(*) FROM public.{$table}")->fetchColumn();
    $verification = $target->query('SELECT ' . implode(', ', $postgresVerificationColumns) .
        ' FROM public.' . $table . ' ORDER BY ' . implode(', ', $postgresOrder));
    $targetHash = hash_init('sha256');
    while ($row = $verification->fetch(PDO::FETCH_ASSOC)) {
        hash_update($targetHash, serialize(migrationRowValues($row, $types)));
    }
    if ($copied !== $sourceCount || $copied !== $targetCount || hash_final($sourceHash) !== hash_final($targetHash)) {
        throw new RuntimeException('The source and target row counts or values differ.');
    }

    $nextId = null;
    if ($keys === ['id']) {
        if ($nextMysqlId === null) {
            throw new RuntimeException('The source AUTO_INCREMENT position is unavailable.');
        }
        $maxId = (int)$target->query("SELECT MAX(id) FROM public.{$table}")->fetchColumn();
        $nextId = max(1, $maxId + 1, (int)$nextMysqlId);
        // RESTART is transactional, so a failed migration can be rerun against the same target.
        $target->exec("ALTER TABLE public.{$table} ALTER COLUMN id RESTART WITH {$nextId}");
    }
    return [$sourceCount, $targetCount, $nextId];
}

if ($argc !== 2 || $argv[1] !== '--apply') {
    fwrite(STDERR, "Usage: php database/migrate_mysql.php --apply\n");
    exit(2);
}

$stage = 'configuration';
$target = null;
try {
    if (PHP_INT_SIZE < 8 || !extension_loaded('pdo_mysql') || !extension_loaded('pdo_pgsql')) {
        throw new RuntimeException('Use 64-bit PHP with pdo_mysql and pdo_pgsql enabled.');
    }
    $stage = 'MySQL connection';
    $source = migrationMysqlConnection();
    $stage = 'PostgreSQL connection';
    $target = bloomcoPostgres('MIGRATION_DB_');

    $stage = 'source snapshot';
    $source->exec("SET SESSION time_zone = '+00:00'");
    $source->exec('SET SESSION TRANSACTION ISOLATION LEVEL REPEATABLE READ');
    $source->exec('SET SESSION TRANSACTION READ ONLY');
    $source->beginTransaction();
    $sourceTables = [];
    $sourceMetadata = $source->query("SELECT TABLE_NAME AS name, ENGINE AS engine, AUTO_INCREMENT AS next_id
        FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_TYPE = 'BASE TABLE'");
    foreach ($sourceMetadata as $row) {
        if (!isset(BLOOMCO_MIGRATION_TABLES[$row['name']])) {
            throw new RuntimeException('The source contains a table outside the BloomCo schema. Resolve the extra table before migrating.');
        }
        if (strcasecmp($row['engine'], 'InnoDB') !== 0) {
            throw new RuntimeException('Every source table must support a consistent InnoDB snapshot.');
        }
        $sourceTables[$row['name']] = $row['next_id'];
    }
    $sourceMetadata->closeCursor();
    if (array_diff(BLOOMCO_MIGRATION_CORE_TABLES, array_keys($sourceTables))) {
        throw new RuntimeException('One or more required BloomCo tables are missing in the source database.');
    }

    $stage = 'target preflight';
    $target->beginTransaction();
    $target->exec("SET LOCAL TIME ZONE 'UTC'");
    $target->exec("SET LOCAL DateStyle TO 'ISO, YMD'");
    $target->exec('SET LOCAL row_security = off');
    $target->exec('LOCK TABLE public.' . implode(', public.', array_keys(BLOOMCO_MIGRATION_TABLES)) .
        ' IN SHARE ROW EXCLUSIVE MODE NOWAIT');
    foreach (BLOOMCO_MIGRATION_TABLES as $table => $keys) {
        if ($target->query("SELECT 1 FROM public.{$table} LIMIT 1")->fetchColumn() !== false) {
            throw new RuntimeException("The target table {$table} is not empty. Use a freshly initialized target database.");
        }
    }

    $results = [];
    foreach (BLOOMCO_MIGRATION_TABLES as $table => $keys) {
        if (!array_key_exists($table, $sourceTables)) {
            $results[$table] = 'absent from source; target empty';
            continue;
        }
        $stage = $table;
        [$sourceCount, $targetCount, $nextId] = migrationTableData($source, $target, $table, $keys, $sourceTables[$table]);
        $results[$table] = "source {$sourceCount}, target {$targetCount}, values verified";
        if ($nextId !== null) {
            $results[$table] .= ", next ID {$nextId}";
        }
    }

    $stage = 'commit';
    $source->commit();
    $target->commit();
    foreach ($results as $table => $message) {
        fwrite(STDOUT, "{$table}: {$message}\n");
    }
    if (!array_key_exists('categories', $sourceTables)) {
        fwrite(STDOUT, "Apply database/postgresql/seed_categories.sql to install category defaults and update legacy product occasions.\n");
    }
} catch (Throwable $exception) {
    if ($target?->inTransaction()) {
        $target->rollBack();
    }
    $message = match (true) {
        $exception instanceof PDOException => 'Database error (SQLSTATE ' . $exception->getCode() . ').',
        $exception instanceof RuntimeException => $exception->getMessage(),
        default => 'An unexpected error occurred.',
    };
    fwrite(STDERR, "Migration failed during {$stage}. {$message}\n");
    exit(1);
}
