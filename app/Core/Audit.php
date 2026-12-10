<?php
namespace App\Core;

use App\Models\Database;
use PDO;

class Audit {
    public static function log(string $action, string $entityType, ?string $entityId, string $details = ''): void {
        try {
            $db = Database::getConnection();
            $userId = Auth::id();
            $ip = Request::ip();

            $now = Database::nowExpr();
            $stmt = $db->prepare("
                INSERT INTO audit_logs (user_id, action, entity_type, entity_id, ip_address, details, created_at)
                VALUES (?, ?, ?, ?, ?, ?, {$now})
            ");
            $stmt->execute([$userId, $action, $entityType, $entityId, $ip, $details]);
        } catch (\Exception $e) {
            // Fail silently so auditing never crashes the primary request, but log error to PHP error log
            error_log("Audit log failed: " . $e->getMessage());
        }
    }
}
