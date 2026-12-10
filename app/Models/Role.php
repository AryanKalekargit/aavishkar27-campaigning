<?php
namespace App\Models;

use Exception;

class Role {
    public const VALID_PORTALS = ['campaigner', 'handler', 'admin'];

    public static function all(): array {
        $db = Database::getConnection();
        return $db->query("
            SELECT r.*,
                   COUNT(u.id) AS user_count
            FROM roles r
            LEFT JOIN users u ON u.role = r.slug
            GROUP BY r.id
            ORDER BY r.is_system DESC, r.id ASC
        ")->fetchAll();
    }

    public static function allActive(): array {
        $db = Database::getConnection();
        return $db->query("
            SELECT * FROM roles
            WHERE status = 'active'
            ORDER BY is_system DESC, id ASC
        ")->fetchAll();
    }

    public static function findById(int $id): ?array {
        $db = Database::getConnection();
        $stmt = $db->prepare("
            SELECT r.*,
                   COUNT(u.id) AS user_count
            FROM roles r
            LEFT JOIN users u ON u.role = r.slug
            WHERE r.id = ?
            GROUP BY r.id
        ");
        $stmt->execute([$id]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public static function findBySlug(string $slug): ?array {
        $db = Database::getConnection();
        $stmt = $db->prepare("SELECT * FROM roles WHERE slug = ? LIMIT 1");
        $stmt->execute([strtolower(trim($slug))]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public static function normalizeSlug(string $raw): string {
        $slug = strtolower(trim($raw));
        $slug = preg_replace('/[^a-z0-9_]+/', '_', $slug);
        return trim($slug, '_');
    }

    public static function create(array $data): int {
        $name = trim((string)($data['name'] ?? ''));
        $slug = self::normalizeSlug((string)($data['slug'] ?? $name));
        $basePortal = trim((string)($data['base_portal'] ?? 'campaigner'));
        $description = trim((string)($data['description'] ?? ''));
        $status = ($data['status'] ?? 'active') === 'inactive' ? 'inactive' : 'active';

        if (strlen($name) < 2 || strlen($name) > 60) {
            throw new Exception('Role name must be between 2 and 60 characters.');
        }
        if (!preg_match('/^[a-z0-9_]{2,32}$/', $slug)) {
            throw new Exception('Role slug must be 2–32 lowercase letters, numbers, or underscores.');
        }
        if (!in_array($basePortal, self::VALID_PORTALS, true)) {
            throw new Exception('Invalid portal access tier selected.');
        }
        if (self::findBySlug($slug)) {
            throw new Exception("A role with identifier '$slug' already exists.");
        }

        $db = Database::getConnection();
        return Database::insertAndGetId($db, "
            INSERT INTO roles (slug, name, base_portal, description, is_system, status)
            VALUES (?, ?, ?, ?, 0, ?)
        ", [$slug, $name, $basePortal, $description, $status]);
    }

    public static function update(int $id, array $data): bool {
        $role = self::findById($id);
        if (!$role) {
            throw new Exception('Role not found.');
        }

        $name = trim((string)($data['name'] ?? $role['name']));
        $basePortal = trim((string)($data['base_portal'] ?? $role['base_portal']));
        $description = trim((string)($data['description'] ?? ''));
        $status = ($data['status'] ?? $role['status']) === 'inactive' ? 'inactive' : 'active';

        if (strlen($name) < 2 || strlen($name) > 60) {
            throw new Exception('Role name must be between 2 and 60 characters.');
        }
        if (!in_array($basePortal, self::VALID_PORTALS, true)) {
            throw new Exception('Invalid portal access tier selected.');
        }

        // Core administrator role cannot lose admin tier or be deactivated
        if ($role['slug'] === 'admin') {
            $basePortal = 'admin';
            $status = 'active';
        }

        $db = Database::getConnection();
        $stmt = $db->prepare("
            UPDATE roles
            SET name = ?, base_portal = ?, description = ?, status = ?
            WHERE id = ?
        ");
        return $stmt->execute([$name, $basePortal, $description, $status, $id]);
    }

    public static function toggleStatus(int $id): array {
        $role = self::findById($id);
        if (!$role) {
            throw new Exception('Role not found.');
        }
        if ($role['slug'] === 'admin') {
            throw new Exception('The core Administrator role cannot be deactivated.');
        }

        $newStatus = $role['status'] === 'active' ? 'inactive' : 'active';
        $db = Database::getConnection();
        $stmt = $db->prepare("UPDATE roles SET status = ? WHERE id = ?");
        $stmt->execute([$newStatus, $id]);
        $role['status'] = $newStatus;
        return $role;
    }

    public static function delete(int $id): array {
        $role = self::findById($id);
        if (!$role) {
            throw new Exception('Role not found.');
        }
        if ((int)$role['is_system'] === 1) {
            throw new Exception("Built-in system role '{$role['name']}' cannot be deleted. You can deactivate non-admin system roles instead.");
        }
        if ((int)$role['user_count'] > 0) {
            throw new Exception("Cannot delete role '{$role['name']}' because {$role['user_count']} staff account(s) are still assigned to it. Reassign or remove those accounts first.");
        }

        $db = Database::getConnection();
        $stmt = $db->prepare("DELETE FROM roles WHERE id = ? AND is_system = 0");
        $stmt->execute([$id]);
        return $role;
    }
}
