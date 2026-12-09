<?php
declare(strict_types=1);

function db(): PDO
{
    static $connection;
    return $connection ??= bloomcoPostgres();
}

function bloomcoPostgres(string $prefix = 'DB_'): PDO
{
    $driver = bloomcoConfig($prefix . 'CONNECTION') ?: 'pgsql';
    $host = bloomcoConfig($prefix . 'HOST') ?? '';
    $port = bloomcoConfig($prefix . 'PORT') ?: '5432';
    $database = bloomcoConfig($prefix . 'DATABASE') ?: 'postgres';
    $user = bloomcoConfig($prefix . 'USERNAME') ?? '';
    $password = bloomcoConfig($prefix . 'PASSWORD');
    $ssl = bloomcoConfig($prefix . 'SSLMODE') ?: 'require';
    $certificate = bloomcoConfig($prefix . 'SSLROOTCERT');
    $poolMode = bloomcoConfig($prefix . 'POOL_MODE') ?: 'session';

    if (!in_array('pgsql', PDO::getAvailableDrivers(), true)) {
        throw new PDOException('BloomCo requires the PHP pdo_pgsql extension.');
    }
    if ($driver !== 'pgsql' || !preg_match('/\A[a-zA-Z0-9_.:\-]+\z/', $host)
        || filter_var($port, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 65535]]) === false
        || !preg_match('/\A[a-zA-Z0-9_-]+\z/', $database) || $user === '' || $password === null
        || !in_array($ssl, ['require', 'verify-ca', 'verify-full', 'disable'], true)
        || ($ssl === 'disable' && !in_array($host, ['127.0.0.1', 'localhost', '::1'], true))
        || !in_array($poolMode, ['session', 'transaction'], true)) {
        throw new PDOException('BloomCo PostgreSQL connection settings are incomplete or invalid.');
    }

    $dsn = "pgsql:host={$host};port={$port};dbname={$database};sslmode={$ssl};connect_timeout=5;client_encoding=UTF8";
    if ($certificate !== null && $certificate !== '') {
        if (strpbrk($certificate, ";\r\n\0") !== false) {
            throw new PDOException('BloomCo PostgreSQL certificate path is invalid.');
        }
        $dsn .= ";sslrootcert='" . addcslashes($certificate, "\\'") . "'";
    }

    $options = [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_EMULATE_PREPARES => false];
    if ($poolMode === 'transaction') {
        // Supavisor transaction mode needs single-use parameterized queries.
        $attribute = defined('Pdo\Pgsql::ATTR_DISABLE_PREPARES')
            ? Pdo\Pgsql::ATTR_DISABLE_PREPARES : PDO::PGSQL_ATTR_DISABLE_PREPARES;
        $options[$attribute] = true;
    }

    try {
        return new PDO($dsn, $user, $password, $options);
    } catch (PDOException $exception) {
        error_log('BloomCo PostgreSQL connection failed (' . $exception->getCode() . ').');
        throw new PDOException('BloomCo could not connect to PostgreSQL.');
    }
}
