<?php
namespace App\Models;

use PDO;

class Registration {
    public static function getApproved(array $filters = [], int $limit = 50, int $offset = 0): array {
        $db = Database::getConnection();
        
        $sql = "
            SELECT er.id, er.registration_code, er.route, er.status, er.fee_snapshot, er.created_at,
                   er.team_size, er.teammate_names,
                   p.id as participant_id, p.full_name as participant_name, p.institution, p.department, p.year_of_study, p.email, p.mobile,
                   e.id as event_id, e.name as event_name, e.code as event_code, e.category as event_category,
                   e.min_team, e.max_team, e.venue as event_venue, e.fee_model, e.fee as base_fee,
                   r.receipt_number, r.id as receipt_id, r.total_amount as receipt_total,
                   pay.status as payment_status, pay.payment_reference, pay.payment_method,
                   u.full_name as handler_or_campaigner_name, u.role as staff_role
            FROM event_registrations er
            JOIN participants p ON er.participant_id = p.id
            JOIN events e ON er.event_id = e.id
            LEFT JOIN receipts r ON er.receipt_id = r.id
            LEFT JOIN submissions s ON er.submission_id = s.id
            LEFT JOIN payments pay ON r.payment_id = pay.id
            LEFT JOIN users u ON er.issued_by = u.id
            WHERE 1=1
        ";

        $params = [];

        if (!empty($filters['status'])) {
            $sql .= " AND er.status = ?";
            $params[] = $filters['status'];
        } else {
            // Default to approved only for the central participant register
            $sql .= " AND er.status = 'approved'";
        }

        if (!empty($filters['event_id'])) {
            $sql .= " AND er.event_id = ?";
            $params[] = (int)$filters['event_id'];
        }

        if (!empty($filters['route'])) {
            $sql .= " AND er.route = ?";
            $params[] = $filters['route'];
        }

        if (!empty($filters['institution'])) {
            $sql .= " AND " . Database::likeExpr('p.institution');
            $params[] = '%' . trim($filters['institution']) . '%';
        }

        if (!empty($filters['department'])) {
            $sql .= " AND " . Database::likeExpr('p.department');
            $params[] = '%' . trim($filters['department']) . '%';
        }

        if (!empty($filters['search'])) {
            $term = '%' . trim($filters['search']) . '%';
            $sql .= " AND (" . Database::likeExpr('er.registration_code') . " OR " . Database::likeExpr('p.full_name') . " OR " . Database::likeExpr('r.receipt_number') . " OR " . Database::likeExpr('p.email') . " OR " . Database::likeExpr('p.mobile') . ")";
            $params[] = $term;
            $params[] = $term;
            $params[] = $term;
            $params[] = $term;
            $params[] = $term;
        }

        // Sorting
        $allowedSorts = [
            'date_desc' => 'er.id DESC',
            'date_asc' => 'er.id ASC',
            'name_asc' => 'p.full_name ASC',
            'event_asc' => 'e.name ASC'
        ];
        $sortKey = $filters['sort'] ?? 'date_desc';
        $orderBy = $allowedSorts[$sortKey] ?? 'er.id DESC';

        $sql .= " ORDER BY " . $orderBy;
        $sql .= " LIMIT ? OFFSET ?";
        $params[] = $limit;
        $params[] = $offset;

        $stmt = $db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    public static function countApproved(array $filters = []): int {
        $db = Database::getConnection();
        $sql = "
            SELECT COUNT(er.id)
            FROM event_registrations er
            JOIN participants p ON er.participant_id = p.id
            JOIN events e ON er.event_id = e.id
            LEFT JOIN receipts r ON er.receipt_id = r.id
            WHERE 1=1
        ";
        $params = [];

        if (!empty($filters['status'])) {
            $sql .= " AND er.status = ?";
            $params[] = $filters['status'];
        } else {
            $sql .= " AND er.status = 'approved'";
        }

        if (!empty($filters['event_id'])) {
            $sql .= " AND er.event_id = ?";
            $params[] = (int)$filters['event_id'];
        }

        if (!empty($filters['route'])) {
            $sql .= " AND er.route = ?";
            $params[] = $filters['route'];
        }

        if (!empty($filters['institution'])) {
            $sql .= " AND " . Database::likeExpr('p.institution');
            $params[] = '%' . trim($filters['institution']) . '%';
        }

        if (!empty($filters['department'])) {
            $sql .= " AND " . Database::likeExpr('p.department');
            $params[] = '%' . trim($filters['department']) . '%';
        }

        if (!empty($filters['search'])) {
            $term = '%' . trim($filters['search']) . '%';
            $sql .= " AND (" . Database::likeExpr('er.registration_code') . " OR " . Database::likeExpr('p.full_name') . " OR " . Database::likeExpr('r.receipt_number') . " OR " . Database::likeExpr('p.email') . " OR " . Database::likeExpr('p.mobile') . ")";
            $params[] = $term;
            $params[] = $term;
            $params[] = $term;
            $params[] = $term;
            $params[] = $term;
        }

        $stmt = $db->prepare($sql);
        $stmt->execute($params);
        return (int)$stmt->fetchColumn();
    }

    public static function findById(int $id): ?array {
        $db = Database::getConnection();
        $stmt = $db->prepare("
            SELECT er.*,
                   p.full_name as participant_name, p.email, p.mobile, p.institution, p.department, p.year_of_study,
                   e.name as event_name, e.code as event_code, e.category as event_category, e.venue,
                   r.receipt_number, r.created_at as receipt_date, r.total_amount as receipt_total,
                   s.reference_code as submission_ref, s.payment_method, s.payment_reference,
                   u.full_name as issued_by_name, u.role as issued_by_role
            FROM event_registrations er
            JOIN participants p ON er.participant_id = p.id
            JOIN events e ON er.event_id = e.id
            LEFT JOIN receipts r ON er.receipt_id = r.id
            LEFT JOIN submissions s ON er.submission_id = s.id
            LEFT JOIN users u ON er.issued_by = u.id
            WHERE er.id = ?
        ");
        $stmt->execute([$id]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public static function getStats(): array {
        $db = Database::getConnection();
        
        $totalApproved = (int)$db->query("SELECT COUNT(*) FROM event_registrations WHERE status = 'approved'")->fetchColumn();
        $totalRevenue = (float)$db->query("SELECT COALESCE(SUM(fee_snapshot), 0) FROM event_registrations WHERE status = 'approved'")->fetchColumn();
        $uniqueParticipants = (int)$db->query("SELECT COUNT(DISTINCT participant_id) FROM event_registrations WHERE status = 'approved'")->fetchColumn();
        $pendingSubmissions = (int)$db->query("SELECT COUNT(*) FROM submissions WHERE review_status = 'pending'")->fetchColumn();
        $totalReceipts = (int)$db->query("SELECT COUNT(*) FROM receipts WHERE status = 'issued'")->fetchColumn();
        $campaignerApproved = (int)$db->query("SELECT COUNT(*) FROM event_registrations WHERE status = 'approved' AND route = 'campaigner'")->fetchColumn();
        $onlineApproved = (int)$db->query("SELECT COUNT(*) FROM event_registrations WHERE status = 'approved' AND route = 'online'")->fetchColumn();

        // Activity by event
        $byEvent = $db->query("
            SELECT e.id, e.name, e.category, e.fee,
                   COUNT(er.id) as registration_count,
                   COALESCE(SUM(er.fee_snapshot), 0) as total_collected
            FROM events e
            LEFT JOIN event_registrations er ON e.id = er.event_id AND er.status = 'approved'
            GROUP BY e.id
            ORDER BY registration_count DESC
        ")->fetchAll();

        return [
            'total_approved' => $totalApproved,
            'total_revenue' => $totalRevenue,
            'unique_participants' => $uniqueParticipants,
            'pending_submissions' => $pendingSubmissions,
            'total_receipts' => $totalReceipts,
            'campaigner_approved' => $campaignerApproved,
            'online_approved' => $onlineApproved,
            'by_event' => $byEvent
        ];
    }
}
