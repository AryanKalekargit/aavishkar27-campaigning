<?php
namespace App\Models;

use Exception;
use PDO;

class User {
    public static function findById(int $id): ?array {
        $db = Database::getConnection();
        $stmt = $db->prepare("SELECT id, username, full_name, email, role, phone, status, created_at FROM users WHERE id = ?");
        $stmt->execute([$id]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public static function getAll(?string $role = null): array {
        $db = Database::getConnection();
        if ($role) {
            $stmt = $db->prepare("SELECT id, username, full_name, email, role, phone, status, created_at FROM users WHERE role = ? ORDER BY full_name ASC");
            $stmt->execute([$role]);
        } else {
            $stmt = $db->query("SELECT id, username, full_name, email, role, phone, status, created_at FROM users ORDER BY role ASC, full_name ASC");
        }
        return $stmt->fetchAll();
    }

    public static function getAllWithDetails(): array {
        $db = Database::getConnection();
        $sql = "
            SELECT u.id, u.username, u.full_name, u.email, u.role, u.phone, u.status, u.created_at,
                   COALESCE(r.name, u.role) AS role_name,
                   COALESCE(r.base_portal, u.role) AS base_portal,
                   COALESCE(r.status, 'active') AS role_status,
                   (SELECT COUNT(*) FROM receipts rc WHERE rc.issued_by = u.id) AS receipt_count
            FROM users u
            LEFT JOIN roles r ON r.slug = u.role
            ORDER BY CASE WHEN COALESCE(r.base_portal, u.role) = 'admin' THEN 0 ELSE 1 END, u.role ASC, u.full_name ASC
        ";
        return $db->query($sql)->fetchAll();
    }

    public static function countActiveAdmins(): int {
        $db = Database::getConnection();
        $sql = "
            SELECT COUNT(*)
            FROM users u
            LEFT JOIN roles r ON r.slug = u.role
            WHERE u.status = 'active'
              AND (u.role = 'admin' OR r.base_portal = 'admin')
              AND COALESCE(r.status, 'active') = 'active'
        ";
        return (int)$db->query($sql)->fetchColumn();
    }

    public static function getReceiptCount(int $id): int {
        $db = Database::getConnection();
        $stmt = $db->prepare("SELECT COUNT(*) FROM receipts WHERE issued_by = ?");
        $stmt->execute([$id]);
        return (int)$stmt->fetchColumn();
    }

    public static function create(array $data): int {
        $username = strtolower(trim((string)($data['username'] ?? '')));
        $password = (string)($data['password'] ?? '');
        $fullName = trim((string)($data['full_name'] ?? ''));
        $email = strtolower(trim((string)($data['email'] ?? '')));
        $roleSlug = strtolower(trim((string)($data['role'] ?? '')));
        $phone = trim((string)($data['phone'] ?? '')) ?: null;
        $status = ($data['status'] ?? 'active') === 'inactive' ? 'inactive' : 'active';

        if (!preg_match('/^[a-z0-9_.\-]{3,32}$/', $username)) {
            throw new Exception('Username must be 3–32 characters (letters, numbers, underscore, dot, or hyphen).');
        }
        if (strlen($password) < 6) {
            throw new Exception('Password must be at least 6 characters long.');
        }
        if (strlen($fullName) < 2) {
            throw new Exception('Full name is required.');
        }
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            throw new Exception('Please provide a valid institutional email address.');
        }

        $roleRow = Role::findBySlug($roleSlug);
        if (!$roleRow) {
            throw new Exception("Assigned role '$roleSlug' does not exist.");
        }
        if ($roleRow['status'] !== 'active') {
            throw new Exception("Cannot assign new account to inactive role '{$roleRow['name']}'.");
        }

        $db = Database::getConnection();
        $hash = password_hash($password, PASSWORD_DEFAULT);
        return Database::insertAndGetId($db, "
            INSERT INTO users (username, password_hash, full_name, email, role, phone, status)
            VALUES (?, ?, ?, ?, ?, ?, ?)
        ", [
            $username,
            $hash,
            $fullName,
            $email,
            $roleSlug,
            $phone,
            $status
        ]);
    }

    public static function update(int $id, array $data): bool {
        $existing = self::findById($id);
        if (!$existing) {
            throw new Exception('Staff account not found.');
        }

        $fullName = trim((string)($data['full_name'] ?? $existing['full_name']));
        $email = strtolower(trim((string)($data['email'] ?? $existing['email'])));
        $phone = trim((string)($data['phone'] ?? '')) ?: null;
        $roleSlug = strtolower(trim((string)($data['role'] ?? $existing['role'])));
        $status = ($data['status'] ?? $existing['status']) === 'inactive' ? 'inactive' : 'active';
        $password = (string)($data['password'] ?? '');

        if (strlen($fullName) < 2 || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            throw new Exception('Valid full name and email address are required.');
        }

        $roleRow = Role::findBySlug($roleSlug);
        if (!$roleRow) {
            throw new Exception("Assigned role '$roleSlug' does not exist.");
        }

        // Prevent demoting or deactivating the last active admin
        $wasAdmin = ($existing['role'] === 'admin');
        $willBeAdmin = ($roleRow['base_portal'] === 'admin' && $status === 'active');
        if ($wasAdmin && !$willBeAdmin && self::countActiveAdmins() <= 1) {
            throw new Exception('Cannot remove or deactivate the last active Administrator account.');
        }

        $db = Database::getConnection();
        if ($password !== '') {
            if (strlen($password) < 6) {
                throw new Exception('New password must be at least 6 characters.');
            }
            $stmt = $db->prepare("
                UPDATE users SET full_name = ?, email = ?, phone = ?, role = ?, status = ?, password_hash = ?
                WHERE id = ?
            ");
            $hash = password_hash($password, PASSWORD_DEFAULT);
            return $stmt->execute([$fullName, $email, $phone, $roleSlug, $status, $hash, $id]);
        }

        $stmt = $db->prepare("
            UPDATE users SET full_name = ?, email = ?, phone = ?, role = ?, status = ?
            WHERE id = ?
        ");
        return $stmt->execute([$fullName, $email, $phone, $roleSlug, $status, $id]);
    }

    public static function toggleStatus(int $id): array {
        $user = self::findById($id);
        if (!$user) {
            throw new Exception('User account not found.');
        }

        $newStatus = $user['status'] === 'active' ? 'inactive' : 'active';
        if ($newStatus === 'inactive' && $user['role'] === 'admin' && self::countActiveAdmins() <= 1) {
            throw new Exception('Cannot deactivate the last remaining active Administrator.');
        }

        $db = Database::getConnection();
        $stmt = $db->prepare("UPDATE users SET status = ? WHERE id = ?");
        $stmt->execute([$newStatus, $id]);
        $user['status'] = $newStatus;
        return $user;
    }

    public static function delete(int $id, int $actorId): array {
        if ($id === $actorId) {
            throw new Exception('You cannot delete your own active administrator account.');
        }
        $user = self::findById($id);
        if (!$user) {
            throw new Exception('Staff account not found.');
        }
        if ($user['role'] === 'admin' && $user['status'] === 'active' && self::countActiveAdmins() <= 1) {
            throw new Exception('Cannot delete the last remaining active Administrator.');
        }

        $receiptCount = self::getReceiptCount($id);
        if ($receiptCount > 0) {
            throw new Exception("Cannot permanently delete '@{$user['username']}' because they have issued {$receiptCount} official receipt(s). Please Deactivate their account instead to revoke access while preserving receipt audit history.");
        }

        $db = Database::getConnection();
        $stmt = $db->prepare("DELETE FROM users WHERE id = ?");
        $stmt->execute([$id]);
        return $user;
    }
}
