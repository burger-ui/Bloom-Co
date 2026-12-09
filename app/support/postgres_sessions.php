<?php
declare(strict_types=1);

final class BloomcoPostgresSessions implements SessionHandlerInterface, SessionUpdateTimestampHandlerInterface
{
    private ?PDO $connection = null;
    private array $locks = [];

    public function open(string $path, string $name): bool
    {
        return true;
    }

    public function close(): bool
    {
        try {
            return $this->connection === null || $this->connection->commit();
        } finally {
            $this->connection = null;
            $this->locks = [];
        }
    }

    public function read(string $id): string|false
    {
        $key = $this->lock($id);
        $query = $this->connection->prepare('SELECT data FROM bloomco_sessions
            WHERE session_key = ? AND expires_at > statement_timestamp()');
        $query->execute([$key]);
        $data = $query->fetchColumn();
        return $data === false ? '' : base64_decode($data, true);
    }

    public function write(string $id, string $data): bool
    {
        $key = $this->lock($id);
        $query = $this->connection->prepare("INSERT INTO bloomco_sessions (session_key, data, expires_at)
            VALUES (?, ?, statement_timestamp() + CAST(? AS integer) * INTERVAL '1 second')
            ON CONFLICT (session_key) DO UPDATE SET data = EXCLUDED.data, expires_at = EXCLUDED.expires_at");
        return $query->execute([$key, base64_encode($data), (int)ini_get('session.gc_maxlifetime')]);
    }

    public function destroy(string $id): bool
    {
        $key = $this->lock($id);
        $query = $this->connection->prepare('DELETE FROM bloomco_sessions WHERE session_key = ?');
        return $query->execute([$key]);
    }

    public function gc(int $max_lifetime): int|false
    {
        return $this->database()->exec('DELETE FROM bloomco_sessions WHERE session_key IN (
            SELECT session_key FROM bloomco_sessions WHERE expires_at <= statement_timestamp()
            ORDER BY expires_at LIMIT 250 FOR UPDATE SKIP LOCKED
        )');
    }

    public function validateId(string $id): bool
    {
        $key = $this->lock($id);
        $query = $this->connection->prepare('SELECT 1 FROM bloomco_sessions
            WHERE session_key = ? AND expires_at > statement_timestamp()');
        $query->execute([$key]);
        return $query->fetchColumn() !== false;
    }

    public function updateTimestamp(string $id, string $data): bool
    {
        return $this->write($id, $data);
    }

    private function database(): PDO
    {
        if ($this->connection === null) {
            // Keep session locking independent of the storefront's transactions.
            $connection = bloomcoPostgres();
            $connection->beginTransaction();
            $connection->exec("SET LOCAL lock_timeout TO '5s'");
            $this->connection = $connection;
        }
        return $this->connection;
    }

    private function lock(string $id): string
    {
        $key = hash('sha256', $id);
        if (!isset($this->locks[$key])) {
            $query = $this->database()->prepare('SELECT pg_advisory_xact_lock(hashtextextended(?, 0))');
            $query->execute([$key]);
            $this->locks[$key] = true;
        }
        return $key;
    }
}
