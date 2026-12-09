<?php

declare(strict_types=1);

final class MysqlSessionHandler implements SessionHandlerInterface
{
    public function __construct(
        private mysqli $connection,
        private int $lifetime = 7200,
    ) {}

    public function open(string $path, string $name): bool
    {
        return true;
    }

    public function close(): bool
    {
        return true;
    }

    public function read(string $id): string|false
    {
        $statement = $this->connection->prepare(
            "SELECT session_data FROM app_sessions WHERE session_id=? AND expires_at>NOW()",
        );
        $statement->bind_param("s", $id);
        $statement->execute();
        $row = $statement->get_result()->fetch_assoc();
        $statement->close();
        return $row["session_data"] ?? "";
    }

    public function write(string $id, string $data): bool
    {
        $expiresAt = time() + $this->lifetime;
        $statement = $this->connection->prepare(
            "INSERT INTO app_sessions (session_id, session_data, expires_at) VALUES (?, ?, FROM_UNIXTIME(?)) ON DUPLICATE KEY UPDATE session_data=VALUES(session_data), expires_at=VALUES(expires_at)",
        );
        $statement->bind_param("ssi", $id, $data, $expiresAt);
        $success = $statement->execute();
        $statement->close();
        return $success;
    }

    public function destroy(string $id): bool
    {
        $statement = $this->connection->prepare(
            "DELETE FROM app_sessions WHERE session_id=?",
        );
        $statement->bind_param("s", $id);
        $success = $statement->execute();
        $statement->close();
        return $success;
    }

    public function gc(int $max_lifetime): int|false
    {
        $statement = $this->connection->prepare(
            "DELETE FROM app_sessions WHERE expires_at < FROM_UNIXTIME(?)",
        );
        $cutoff = time();
        $statement->bind_param("i", $cutoff);
        $success = $statement->execute();
        $deleted = $statement->affected_rows;
        $statement->close();
        return $success ? $deleted : false;
    }
}
