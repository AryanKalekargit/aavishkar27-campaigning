<?php
namespace App\Core;

use App\Models\Database;
use PDO;
use SessionHandlerInterface;

class DbSessionHandler implements SessionHandlerInterface {
    private PDO $db;
    private int $ttl;

    public function __construct(int $ttl = 86400) {
        $this->db = Database::getConnection();
        $this->ttl = $ttl;
    }

    public function open(string $path, string $name): bool {
        return true;
    }

    public function close(): bool {
        return true;
    }

    public function read(string $id): string|false {
        try {
            $stmt = $this->db->prepare("SELECT data, expires_at FROM php_sessions WHERE id = ?");
            $stmt->execute([$id]);
            $row = $stmt->fetch(PDO::FETCH_ASSOC);
            if (!$row) {
                return '';
            }
            if ((int)$row['expires_at'] < time()) {
                $this->destroy($id);
                return '';
            }
            return (string)$row['data'];
        } catch (\Throwable $e) {
            error_log('Session read failed: ' . $e->getMessage());
            return '';
        }
    }

    public function write(string $id, string $data): bool {
        try {
            $expiresAt = time() + $this->ttl;
            if (Database::driver() === 'pgsql') {
                $stmt = $this->db->prepare("
                    INSERT INTO php_sessions (id, data, expires_at)
                    VALUES (?, ?, ?)
                    ON CONFLICT (id) DO UPDATE SET data = EXCLUDED.data, expires_at = EXCLUDED.expires_at
                ");
            } else {
                $stmt = $this->db->prepare("INSERT OR REPLACE INTO php_sessions (id, data, expires_at) VALUES (?, ?, ?)");
            }
            return $stmt->execute([$id, $data, $expiresAt]);
        } catch (\Throwable $e) {
            error_log('Session write failed: ' . $e->getMessage());
            return false;
        }
    }

    public function destroy(string $id): bool {
        try {
            $stmt = $this->db->prepare("DELETE FROM php_sessions WHERE id = ?");
            return $stmt->execute([$id]);
        } catch (\Throwable $e) {
            return false;
        }
    }

    public function gc(int $max_lifetime): int|false {
        try {
            $stmt = $this->db->prepare("DELETE FROM php_sessions WHERE expires_at < ?");
            $stmt->execute([time()]);
            return $stmt->rowCount();
        } catch (\Throwable $e) {
            return false;
        }
    }
}
