<?php
namespace App\Models;

use Exception;
use PDO;

class Event {
    public static function allActive(): array {
        $db = Database::getConnection();
        $stmt = $db->query("SELECT * FROM events WHERE status = 'active' ORDER BY id ASC");
        return $stmt->fetchAll();
    }

    public static function all(): array {
        $db = Database::getConnection();
        $stmt = $db->query("SELECT * FROM events ORDER BY id ASC");
        return $stmt->fetchAll();
    }

    public static function allWithStats(): array {
        $db = Database::getConnection();
        $sql = "
            SELECT e.*,
                   (SELECT COUNT(*) FROM event_registrations er WHERE er.event_id = e.id) AS registration_count,
                   (SELECT COUNT(*) FROM submission_events se WHERE se.event_id = e.id) AS submission_count,
                   (SELECT COUNT(*) FROM receipt_items ri WHERE ri.event_id = e.id) AS receipt_item_count,
                   (SELECT COALESCE(SUM(er.fee_snapshot), 0) FROM event_registrations er WHERE er.event_id = e.id AND er.status = 'approved') AS total_collected
            FROM events e
            ORDER BY e.id ASC
        ";
        return $db->query($sql)->fetchAll();
    }

    public static function getDependencyCount(int $id): int {
        $db = Database::getConnection();
        $stmt = $db->prepare("
            SELECT
                (SELECT COUNT(*) FROM event_registrations WHERE event_id = ?) +
                (SELECT COUNT(*) FROM submission_events WHERE event_id = ?) +
                (SELECT COUNT(*) FROM receipt_items WHERE event_id = ?) AS total_deps
        ");
        $stmt->execute([$id, $id, $id]);
        return (int)$stmt->fetchColumn();
    }

    public static function findById(int $id): ?array {
        $db = Database::getConnection();
        $stmt = $db->prepare("SELECT * FROM events WHERE id = ?");
        $stmt->execute([$id]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public static function findByCode(string $code): ?array {
        $db = Database::getConnection();
        $stmt = $db->prepare("SELECT * FROM events WHERE UPPER(code) = UPPER(?) LIMIT 1");
        $stmt->execute([trim($code)]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public static function findByIds(array $ids): array {
        if (empty($ids)) return [];
        $db = Database::getConnection();
        $placeholders = implode(',', array_fill(0, count($ids), '?'));
        $stmt = $db->prepare("SELECT * FROM events WHERE id IN ($placeholders) AND status = 'active'");
        $stmt->execute(array_values($ids));
        return $stmt->fetchAll();
    }

    public static function create(array $data): int {
        $code = strtoupper(trim((string)($data['code'] ?? '')));
        $name = trim((string)($data['name'] ?? ''));
        $category = trim((string)($data['category'] ?? ''));
        $description = trim((string)($data['description'] ?? ''));
        $fee = (float)($data['fee'] ?? 0);
        $minTeam = max(1, (int)($data['min_team'] ?? 1));
        $maxTeam = max($minTeam, (int)($data['max_team'] ?? $minTeam));
        $feeModel = ($data['fee_model'] ?? 'per_team') === 'per_person' ? 'per_person' : 'per_team';
        $status = ($data['status'] ?? 'active') === 'inactive' ? 'inactive' : 'active';

        if (!preg_match('/^[A-Z0-9\-_]{3,30}$/', $code)) {
            throw new Exception('Event code must be 3–30 uppercase alphanumeric characters or hyphens (e.g. A27-AAK-NEW).');
        }
        if (self::findByCode($code)) {
            throw new Exception("An event with code '$code' already exists.");
        }
        if (strlen($name) < 2 || empty($category) || empty($description)) {
            throw new Exception('Event name, category, and description are required.');
        }
        if ($fee < 0) {
            throw new Exception('Event fee cannot be negative.');
        }

        $db = Database::getConnection();
        return Database::insertAndGetId($db, "
            INSERT INTO events (code, name, category, description, rules, fee, min_team, max_team, venue, fee_model, status)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
        ", [
            $code,
            $name,
            $category,
            $description,
            trim((string)($data['rules'] ?? '')) ?: null,
            $fee,
            $minTeam,
            $maxTeam,
            trim((string)($data['venue'] ?? '')) ?: null,
            $feeModel,
            $status
        ]);
    }

    public static function update(int $id, array $data): bool {
        $event = self::findById($id);
        if (!$event) {
            throw new Exception('Event record not found.');
        }

        $name = trim((string)($data['name'] ?? $event['name']));
        $category = trim((string)($data['category'] ?? $event['category']));
        $description = trim((string)($data['description'] ?? $event['description']));
        $fee = (float)($data['fee'] ?? $event['fee']);
        $minTeam = max(1, (int)($data['min_team'] ?? $event['min_team']));
        $maxTeam = max($minTeam, (int)($data['max_team'] ?? $event['max_team']));
        $feeModel = ($data['fee_model'] ?? $event['fee_model']) === 'per_person' ? 'per_person' : 'per_team';
        $status = ($data['status'] ?? $event['status']) === 'inactive' ? 'inactive' : 'active';

        if (strlen($name) < 2 || empty($category) || empty($description)) {
            throw new Exception('Event name, category, and description are required.');
        }
        if ($fee < 0) {
            throw new Exception('Event fee cannot be negative.');
        }

        $db = Database::getConnection();
        $stmt = $db->prepare("
            UPDATE events 
            SET name = ?, category = ?, description = ?, rules = ?, fee = ?, min_team = ?, max_team = ?, venue = ?, fee_model = ?, status = ?
            WHERE id = ?
        ");
        return $stmt->execute([
            $name,
            $category,
            $description,
            trim((string)($data['rules'] ?? '')) ?: null,
            $fee,
            $minTeam,
            $maxTeam,
            trim((string)($data['venue'] ?? '')) ?: null,
            $feeModel,
            $status,
            $id
        ]);
    }

    public static function toggleStatus(int $id): ?array {
        $event = self::findById($id);
        if (!$event) {
            return null;
        }
        $newStatus = $event['status'] === 'active' ? 'inactive' : 'active';
        $db = Database::getConnection();
        $stmt = $db->prepare("UPDATE events SET status = ? WHERE id = ?");
        $stmt->execute([$newStatus, $id]);
        $event['status'] = $newStatus;
        return $event;
    }

    public static function delete(int $id): array {
        $event = self::findById($id);
        if (!$event) {
            throw new Exception('Event not found.');
        }
        $deps = self::getDependencyCount($id);
        if ($deps > 0) {
            throw new Exception("Cannot permanently delete '{$event['name']}' because it has {$deps} linked registration/receipt record(s). Please set it to Inactive instead to archive it safely without corrupting official receipts.");
        }

        $db = Database::getConnection();
        $stmt = $db->prepare("DELETE FROM events WHERE id = ?");
        $stmt->execute([$id]);
        return $event;
    }
}
