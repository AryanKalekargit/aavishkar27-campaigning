<?php
namespace App\Models;

use PDO;

class Participant {
    public static function findById(int $id): ?array {
        $db = Database::getConnection();
        $stmt = $db->prepare("SELECT * FROM participants WHERE id = ?");
        $stmt->execute([$id]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public static function findByHash(string $hash): ?array {
        $db = Database::getConnection();
        $stmt = $db->prepare("SELECT * FROM participants WHERE canonical_hash = ?");
        $stmt->execute([$hash]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public static function findOrCreate(array $data): array {
        $db = Database::getConnection();
        $email = !empty($data['email']) ? strtolower(trim($data['email'])) : '';
        $cleanMobile = preg_replace('/[^0-9]/', '', (string)($data['mobile'] ?? ''));
        if (strlen($cleanMobile) > 10) {
            $cleanMobile = substr($cleanMobile, -10);
        }

        $hash = canonicalHash($email, $cleanMobile);

        $existing = self::findByHash($hash);
        if (!$existing && empty($email) && !empty($cleanMobile)) {
            // Check by 10-digit mobile if email was omitted
            $likeMobile = Database::likeExpr('mobile');
            $stmtM = $db->prepare("SELECT * FROM participants WHERE {$likeMobile} OR mobile = ? LIMIT 1");
            $stmtM->execute(['%' . $cleanMobile, $cleanMobile]);
            $existing = $stmtM->fetch() ?: null;
        }

        $now = Database::nowExpr();

        if ($existing) {
            // Update latest institution/department/email if changed
            $updatedEmail = !empty($email) ? $email : ($existing['email'] ?? '');
            $update = $db->prepare("
                UPDATE participants 
                SET full_name = ?, email = ?, institution = ?, department = ?, year_of_study = ?, updated_at = {$now}
                WHERE id = ?
            ");
            $update->execute([
                $data['full_name'],
                $updatedEmail,
                $data['institution'],
                $data['department'],
                $data['year_of_study'],
                $existing['id']
            ]);
            $existing['full_name'] = $data['full_name'];
            $existing['email'] = $updatedEmail;
            $existing['institution'] = $data['institution'];
            $existing['department'] = $data['department'];
            $existing['year_of_study'] = $data['year_of_study'];
            return $existing;
        }

        $id = Database::insertAndGetId($db, "
            INSERT INTO participants (full_name, email, mobile, institution, department, year_of_study, canonical_hash, created_at, updated_at)
            VALUES (?, ?, ?, ?, ?, ?, ?, {$now}, {$now})
        ", [
            $data['full_name'],
            $email,
            $cleanMobile,
            trim($data['institution']),
            trim($data['department']),
            trim($data['year_of_study']),
            $hash
        ]);
        return self::findById($id);
    }

    public static function search(string $term): array {
        $db = Database::getConnection();
        $termLike = '%' . trim($term) . '%';
        $likeName = Database::likeExpr('p.full_name');
        $likeEmail = Database::likeExpr('p.email');
        $likeMobile = Database::likeExpr('p.mobile');
        $likeInst = Database::likeExpr('p.institution');
        $stmt = $db->prepare("
            SELECT p.*,
                (SELECT COUNT(*) FROM event_registrations er WHERE er.participant_id = p.id AND er.status = 'approved') as approved_events_count
            FROM participants p
            WHERE {$likeName} OR {$likeEmail} OR {$likeMobile} OR {$likeInst}
            ORDER BY p.id DESC
            LIMIT 25
        ");
        $stmt->execute([$termLike, $termLike, $termLike, $termLike]);
        return $stmt->fetchAll();
    }
}
