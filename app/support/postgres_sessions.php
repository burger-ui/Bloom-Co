<?php
declare(strict_types=1);

final class BloomcoPostgresSessions implements SessionHandlerInterface, SessionUpdateTimestampHandlerInterface
{
    private ?PDO $connection = null;
    private array $locks = [];
    private array $loaded = [];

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
            $this->loaded = [];
        }
    }

    public function read(string $id): string|false
    {
        $data = $this->storedData($this->lock($id));
        return $data === false ? '' : base64_decode($data, true);
    }

    public function write(string $id, string $data): bool
    {
        $key = $this->lock($id);
        $query = $this->connection->prepare("INSERT INTO bloomco_sessions (session_key, data, expires_at)
            VALUES (?, ?, statement_timestamp() + CAST(? AS integer) * INTERVAL '1 second')
            ON CONFLICT (session_key) DO UPDATE SET data = EXCLUDED.data, expires_at = EXCLUDED.expires_at");
        $encoded = base64_encode($data);
        $written = $query->execute([$key, $encoded, (int)ini_get('session.gc_maxlifetime')]);
        if ($written) {
            $this->loaded[$key] = $encoded;
        }
        return $written;
    }

    public function destroy(string $id): bool
    {
        $key = $this->lock($id);
        $query = $this->connection->prepare('DELETE FROM bloomco_sessions WHERE session_key = ?');
        $deleted = $query->execute([$key]);
        if ($deleted) {
            $this->loaded[$key] = false;
        }
        return $deleted;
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
        return $this->storedData($this->lock($id)) !== false;
    }

    public function updateTimestamp(string $id, string $data): bool
    {
        return $this->write($id, $data);
    }

    private function storedData(string $key): string|false
    {
        if (!isset($this->loaded[$key])) {
            $query = $this->connection->prepare('SELECT data FROM bloomco_sessions
                WHERE session_key = ? AND expires_at > statement_timestamp()');
            $query->execute([$key]);
            $this->loaded[$key] = $query->fetchColumn();
        }
        return $this->loaded[$key];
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
