<?php
namespace App\Models;

use App\Core\Audit;
use PDO;
use Exception;

class Receipt {
    public static function findById(int $id): ?array {
        $db = Database::getConnection();
        $stmt = $db->prepare("
            SELECT r.*,
                   p.full_name as participant_name, p.email as participant_email, p.mobile as participant_mobile,
                   p.institution as participant_institution, p.department as participant_department, p.year_of_study,
                   u.full_name as issuer_name, u.role as issuer_role, u.username as issuer_username,
                   pay.transaction_code, pay.payment_method, pay.payment_reference, pay.status as payment_status, pay.created_at as payment_date,
                   s.reference_code as submission_reference, s.route as registration_route
            FROM receipts r
            JOIN participants p ON r.participant_id = p.id
            JOIN users u ON r.issued_by = u.id
            JOIN payments pay ON r.payment_id = pay.id
            JOIN submissions s ON r.submission_id = s.id
            WHERE r.id = ?
        ");
        $stmt->execute([$id]);
        $receipt = $stmt->fetch();
        if (!$receipt) return null;

        $receipt['items'] = self::getItems($id);
        return $receipt;
    }

    public static function findByNumber(string $number): ?array {
        $db = Database::getConnection();
        $clean = trim($number);
        if ($clean === '') {
            return null;
        }

        $stmt = $db->prepare("SELECT id FROM receipts WHERE UPPER(receipt_number) = UPPER(?) LIMIT 1");
        $stmt->execute([$clean]);
        $id = $stmt->fetchColumn();

        if (!$id) {
            // Also support lookup via Registration Code (e.g. REG-A27/AAK/...)
            $regStmt = $db->prepare("SELECT receipt_id FROM event_registrations WHERE UPPER(registration_code) = UPPER(?) AND receipt_id IS NOT NULL LIMIT 1");
            $regStmt->execute([$clean]);
            $id = $regStmt->fetchColumn();
        }

        return $id ? self::findById((int)$id) : null;
    }

    public static function getItems(int $receiptId): array {
        $db = Database::getConnection();
        $stmt = $db->prepare("
            SELECT ri.*, e.name as event_name, e.code as event_code, e.category as event_category,
                   e.min_team, e.max_team, e.venue, e.fee_model, e.fee as base_fee,
                   er.registration_code
            FROM receipt_items ri
            JOIN events e ON ri.event_id = e.id
            LEFT JOIN event_registrations er ON ri.event_registration_id = er.id
            WHERE ri.receipt_id = ?
            ORDER BY ri.id ASC
        ");
        $stmt->execute([$receiptId]);
        return $stmt->fetchAll();
    }

    public static function getAll(array $filters = []): array {
        $db = Database::getConnection();
        $sql = "
            SELECT r.*, 
                   p.full_name as participant_name, p.institution as participant_institution, p.email as participant_email, p.mobile as participant_mobile,
                   u.full_name as issuer_name, u.role as issuer_role,
                   pay.payment_method, pay.payment_reference,
                   (SELECT COUNT(*) FROM receipt_items WHERE receipt_id = r.id) as item_count,
                   (SELECT e.name FROM receipt_items ri JOIN events e ON ri.event_id = e.id WHERE ri.receipt_id = r.id LIMIT 1) as event_name,
                   (SELECT e.venue FROM receipt_items ri JOIN events e ON ri.event_id = e.id WHERE ri.receipt_id = r.id LIMIT 1) as event_venue,
                   (SELECT e.min_team FROM receipt_items ri JOIN events e ON ri.event_id = e.id WHERE ri.receipt_id = r.id LIMIT 1) as min_team,
                   (SELECT e.max_team FROM receipt_items ri JOIN events e ON ri.event_id = e.id WHERE ri.receipt_id = r.id LIMIT 1) as max_team,
                   (SELECT e.category FROM receipt_items ri JOIN events e ON ri.event_id = e.id WHERE ri.receipt_id = r.id LIMIT 1) as event_category,
                   (SELECT e.fee_model FROM receipt_items ri JOIN events e ON ri.event_id = e.id WHERE ri.receipt_id = r.id LIMIT 1) as fee_model,
                   (SELECT e.fee FROM receipt_items ri JOIN events e ON ri.event_id = e.id WHERE ri.receipt_id = r.id LIMIT 1) as base_fee,
                   (SELECT ri.team_size FROM receipt_items ri WHERE ri.receipt_id = r.id LIMIT 1) as team_size,
                   (SELECT ri.teammate_names FROM receipt_items ri WHERE ri.receipt_id = r.id LIMIT 1) as teammate_names,
                   (SELECT er.registration_code FROM receipt_items ri LEFT JOIN event_registrations er ON ri.event_registration_id = er.id WHERE ri.receipt_id = r.id LIMIT 1) as registration_code
            FROM receipts r
            JOIN participants p ON r.participant_id = p.id
            JOIN users u ON r.issued_by = u.id
            JOIN payments pay ON r.payment_id = pay.id
            WHERE 1=1
        ";
        $params = [];

        if (!empty($filters['issued_by'])) {
            $sql .= " AND r.issued_by = ?";
            $params[] = (int)$filters['issued_by'];
        }

        if (!empty($filters['status'])) {
            $sql .= " AND r.status = ?";
            $params[] = $filters['status'];
        }

        if (!empty($filters['search'])) {
            $term = '%' . trim($filters['search']) . '%';
            $sql .= " AND (" . Database::likeExpr('r.receipt_number') . " OR " . Database::likeExpr('p.full_name') . " OR " . Database::likeExpr('pay.payment_reference') . " OR " . Database::likeExpr('p.email') . ")";
            $params[] = $term;
            $params[] = $term;
            $params[] = $term;
            $params[] = $term;
        }

        $sql .= " ORDER BY r.id DESC";
        $stmt = $db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    public static function voidReceipt(int $receiptId, int $adminUserId, string $reason): bool {
        $db = Database::getConnection();
        $receipt = self::findById($receiptId);
        if (!$receipt) {
            throw new Exception("Receipt not found.");
        }
        if ($receipt['status'] === 'voided') {
            throw new Exception("Receipt is already voided.");
        }

        $db->beginTransaction();
        try {
            $stmt = $db->prepare("UPDATE receipts SET status = 'voided', notes = COALESCE(notes, '') || ? WHERE id = ?");
            $voidNote = "\n[VOIDED on " . date('Y-m-d H:i') . " by Admin #$adminUserId: " . $reason . "]";
            $stmt->execute([$voidNote, $receiptId]);

            // Cancel registrations linked to this receipt
            $regStmt = $db->prepare("UPDATE event_registrations SET status = 'cancelled' WHERE receipt_id = ?");
            $regStmt->execute([$receiptId]);

            // Void payment
            $payStmt = $db->prepare("UPDATE payments SET status = 'failed' WHERE id = ?");
            $payStmt->execute([$receipt['payment_id']]);

            $db->commit();

            Audit::log('RECEIPT_VOIDED', 'receipts', (string)$receiptId, "Voided receipt {$receipt['receipt_number']}, reason: $reason");
            return true;
        } catch (Exception $e) {
            $db->rollBack();
            throw $e;
        }
    }
}
