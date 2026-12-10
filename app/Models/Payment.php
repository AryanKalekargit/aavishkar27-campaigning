<?php
namespace App\Models;

use PDO;

class Payment {
    public static function getAll(array $filters = []): array {
        $db = Database::getConnection();
        $sql = "
            SELECT pay.*, 
                   p.full_name as participant_name, p.institution, p.email, p.mobile,
                   s.reference_code as submission_ref, s.route,
                   r.receipt_number, r.id as receipt_id,
                   u.full_name as verified_by_name
            FROM payments pay
            JOIN participants p ON pay.participant_id = p.id
            LEFT JOIN submissions s ON pay.submission_id = s.id
            LEFT JOIN receipts r ON r.payment_id = pay.id
            LEFT JOIN users u ON pay.verified_by = u.id
            WHERE 1=1
        ";
        $params = [];

        if (!empty($filters['status'])) {
            $sql .= " AND pay.status = ?";
            $params[] = $filters['status'];
        }

        if (!empty($filters['payment_method'])) {
            $sql .= " AND pay.payment_method = ?";
            $params[] = $filters['payment_method'];
        }

        if (!empty($filters['search'])) {
            $term = '%' . trim($filters['search']) . '%';
            $sql .= " AND (" . Database::likeExpr('pay.transaction_code') . " OR " . Database::likeExpr('pay.payment_reference') . " OR " . Database::likeExpr('p.full_name') . " OR " . Database::likeExpr('r.receipt_number') . ")";
            $params[] = $term;
            $params[] = $term;
            $params[] = $term;
            $params[] = $term;
        }

        $sql .= " ORDER BY pay.id DESC";
        $stmt = $db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    public static function findById(int $id): ?array {
        $db = Database::getConnection();
        $stmt = $db->prepare("
            SELECT pay.*, 
                   p.full_name as participant_name, p.institution, p.email, p.mobile,
                   s.reference_code as submission_ref, s.route,
                   r.receipt_number, r.id as receipt_id,
                   u.full_name as verified_by_name
            FROM payments pay
            JOIN participants p ON pay.participant_id = p.id
            LEFT JOIN submissions s ON pay.submission_id = s.id
            LEFT JOIN receipts r ON r.payment_id = pay.id
            LEFT JOIN users u ON pay.verified_by = u.id
            WHERE pay.id = ?
        ");
        $stmt->execute([$id]);
        $row = $stmt->fetch();
        return $row ?: null;
    }
}
