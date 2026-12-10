<?php
namespace App\Models;

use App\Core\Audit;
use PDO;
use Exception;

class Submission {
    public static function create(
        array $participantData,
        string $route,
        array $eventIds,
        string $paymentMethod,
        ?string $paymentReference = null,
        ?string $paymentProofFile = null,
        ?int $createdBy = null,
        bool $instantApprove = false,
        array $eventMeta = []
    ): array {
        $db = Database::getConnection();

        if (empty($eventIds)) {
            throw new Exception("At least one event must be selected.");
        }

        // 1. Find or create participant
        $participant = Participant::findOrCreate($participantData);
        $participantId = $participant['id'];

        // 2. Fetch events and calculate fee from authoritative database values & dynamic team size
        $events = Event::findByIds($eventIds);
        if (count($events) !== count($eventIds)) {
            throw new Exception("One or more selected events are inactive or invalid.");
        }

        $totalFee = 0.0;
        $calculatedFees = [];
        foreach ($events as $ev) {
            $evId = (int)$ev['id'];
            $minT = (int)($ev['min_team'] ?? 1);
            $maxT = (int)($ev['max_team'] ?? 1);
            $meta = $eventMeta[$evId] ?? [];

            // Determine chosen team size, clamped within valid event bounds
            $chosenSize = isset($meta['team_size']) ? (int)$meta['team_size'] : $minT;
            if ($chosenSize < $minT) $chosenSize = $minT;
            if ($chosenSize > $maxT) $chosenSize = $maxT;

            $teammates = trim((string)($meta['teammates'] ?? ''));

            $feeModel = $ev['fee_model'] ?? 'per_team';
            $baseFee = (float)$ev['fee'];

            // Bifurcation: per_person multiplies base fee by selected team size; per_team is strictly flat fee
            if ($feeModel === 'per_person') {
                $evCalculatedFee = $baseFee * $chosenSize;
            } else {
                $evCalculatedFee = $baseFee;
            }

            $totalFee += $evCalculatedFee;
            $calculatedFees[$evId] = [
                'fee' => $evCalculatedFee,
                'team_size' => $chosenSize,
                'teammates' => $teammates
            ];
        }

        // 3. Duplicate check: check if participant already has approved or pending registration in these events
        $placeholders = implode(',', array_fill(0, count($eventIds), '?'));
        $dupStmt = $db->prepare("
            SELECT er.id, e.name as event_name, er.status, er.registration_code
            FROM event_registrations er
            JOIN events e ON er.event_id = e.id
            WHERE er.participant_id = ? AND er.event_id IN ($placeholders) AND er.status != 'cancelled'
        ");
        $dupParams = array_merge([$participantId], array_values($eventIds));
        $dupStmt->execute($dupParams);
        $duplicates = $dupStmt->fetchAll();

        $hasDuplicate = !empty($duplicates);
        $duplicateDetails = null;
        if ($hasDuplicate) {
            $dupNames = array_map(fn($d) => "{$d['event_name']} ({$d['status']} [{$d['registration_code']}])", $duplicates);
            $duplicateDetails = "Potential duplicate registration detected: " . implode(', ', $dupNames);
        }

        // 4. Generate unique reference code: AV27-SUB-YYYYMM-XXXX
        $refCode = 'AV27-SUB-' . strtoupper(substr(bin2hex(random_bytes(4)), 0, 8));

        $now = Database::nowExpr();

        // Start transaction
        $db->beginTransaction();

        try {
            $initialPaymentStatus = $instantApprove ? 'verified' : 'pending';
            $initialReviewStatus = $instantApprove ? 'approved' : 'pending';

            $submissionId = Database::insertAndGetId($db, "
                INSERT INTO submissions (
                    reference_code, participant_id, route, total_fee, 
                    payment_method, payment_reference, payment_proof_file, 
                    payment_status, review_status, duplicate_flag, duplicate_details, 
                    created_by, created_at
                ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, {$now})
            ", [
                $refCode,
                $participantId,
                $route,
                $totalFee,
                $paymentMethod,
                $paymentReference ?: 'N/A',
                $paymentProofFile,
                $initialPaymentStatus,
                $initialReviewStatus,
                $hasDuplicate ? 1 : 0,
                $duplicateDetails,
                $createdBy
            ]);

            // Insert submission_events with fee snapshot, team size, and teammates
            $evStmt = $db->prepare("
                INSERT INTO submission_events (submission_id, event_id, fee_snapshot, team_size, teammate_names)
                VALUES (?, ?, ?, ?, ?)
            ");
            foreach ($events as $ev) {
                $calc = $calculatedFees[$ev['id']];
                $evStmt->execute([$submissionId, $ev['id'], $calc['fee'], $calc['team_size'], $calc['teammates']]);
            }

            // Create initial payment record
            $payCode = 'AV27-PAY-' . strtoupper(substr(bin2hex(random_bytes(4)), 0, 8));
            $paymentId = Database::insertAndGetId($db, "
                INSERT INTO payments (
                    transaction_code, submission_id, participant_id, amount,
                    payment_method, payment_reference, status, verified_by, verified_at, notes, created_at
                ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, {$now})
            ", [
                $payCode,
                $submissionId,
                $participantId,
                $totalFee,
                $paymentMethod,
                $paymentReference ?: 'PENDING-VERIFY',
                $instantApprove ? 'verified' : 'pending',
                $instantApprove ? $createdBy : null,
                $instantApprove ? date('Y-m-d H:i:s') : null,
                $route === 'campaigner' ? 'On-spot campaign registration' : 'Self-service online submission'
            ]);

            $receipts = [];
            $eventRegistrations = [];

            // If instantApprove (e.g. Campaigner issuing receipt directly on-spot)
            // Each event gets its OWN distinct Receipt and its OWN distinct Registration ID similar to Receipt Number!
            if ($instantApprove) {
                $recSql = "
                    INSERT INTO receipts (
                        receipt_number, payment_id, submission_id, participant_id, 
                        issued_by, total_amount, status, notes, created_at
                    ) VALUES (?, ?, ?, ?, ?, ?, 'issued', ?, {$now})
                ";

                $regSql = "
                    INSERT INTO event_registrations (
                        registration_code, participant_id, event_id, submission_id, 
                        receipt_id, route, status, fee_snapshot, issued_by, team_size, teammate_names, created_at
                    ) VALUES (?, ?, ?, ?, ?, ?, 'approved', ?, ?, ?, ?, {$now})
                ";

                $itemStmt = $db->prepare("
                    INSERT INTO receipt_items (receipt_id, event_registration_id, event_id, amount, team_size, teammate_names, created_at)
                    VALUES (?, ?, ?, ?, ?, ?, {$now})
                ");

                foreach ($events as $index => $ev) {
                    $calc = $calculatedFees[$ev['id']];
                    $recNumber = self::generateEventReceiptNumber($ev);
                    $regCode = self::generateEventRegistrationCode($recNumber);

                    $teamNote = ($calc['team_size'] > 1) 
                        ? " [Team of {$calc['team_size']}" . (!empty($calc['teammates']) ? " - Teammates: {$calc['teammates']}" : "") . "]"
                        : "";

                    $receiptId = Database::insertAndGetId($db, $recSql, [
                        $recNumber,
                        $paymentId,
                        $submissionId,
                        $participantId,
                        $createdBy,
                        $calc['fee'],
                        'Issued on-spot by campaigner: ' . ($ev['name'] ?? 'Event') . $teamNote
                    ]);

                    $regId = Database::insertAndGetId($db, $regSql, [
                        $regCode,
                        $participantId,
                        $ev['id'],
                        $submissionId,
                        $receiptId,
                        $route,
                        $calc['fee'],
                        $createdBy,
                        $calc['team_size'],
                        $calc['teammates']
                    ]);

                    $itemStmt->execute([
                        $receiptId,
                        $regId,
                        $ev['id'],
                        $calc['fee'],
                        $calc['team_size'],
                        $calc['teammates']
                    ]);

                    $recItem = [
                        'id' => $receiptId,
                        'receipt_number' => $recNumber,
                        'registration_code' => $regCode,
                        'event_id' => $ev['id'],
                        'event_name' => $ev['name'],
                        'event_category' => $ev['category'] ?? '',
                        'amount' => $calc['fee'],
                        'team_size' => $calc['team_size'],
                        'teammates' => $calc['teammates'],
                        'fee_model' => $ev['fee_model'] ?? 'per_team',
                        'base_fee' => (float)$ev['fee'],
                        'venue' => $ev['venue'] ?? '',
                        'min_team' => $ev['min_team'] ?? 1,
                        'max_team' => $ev['max_team'] ?? 1
                    ];
                    $receipts[] = $recItem;

                    $eventRegistrations[] = [
                        'id' => $regId,
                        'registration_code' => $regCode,
                        'event_name' => $ev['name'],
                        'fee' => $calc['fee'],
                        'team_size' => $calc['team_size'],
                        'teammates' => $calc['teammates'],
                        'receipt_id' => $receiptId,
                        'receipt_number' => $recNumber
                    ];
                }
            }

            $db->commit();

            Audit::log(
                $instantApprove ? 'CAMPAIGN_REGISTRATION_CREATED' : 'ONLINE_SUBMISSION_CREATED',
                'submissions',
                (string)$submissionId,
                "Reference: $refCode, Total Fee: $totalFee, Participant: {$participant['full_name']}, Receipts: " . count($receipts)
            );

            return [
                'submission_id' => $submissionId,
                'reference_code' => $refCode,
                'participant' => $participant,
                'total_fee' => $totalFee,
                'receipts' => $receipts,
                'receipt' => $receipts[0] ?? null,
                'event_registrations' => $eventRegistrations,
                'has_duplicate' => $hasDuplicate,
                'duplicate_details' => $duplicateDetails
            ];
        } catch (Exception $e) {
            $db->rollBack();
            throw $e;
        }
    }

    public static function findById(int $id): ?array {
        $db = Database::getConnection();
        $stmt = $db->prepare("
            SELECT s.*, 
                   p.full_name, p.email, p.mobile, p.institution, p.department, p.year_of_study,
                   u_rev.full_name as reviewer_name,
                   u_cre.full_name as creator_name
            FROM submissions s
            JOIN participants p ON s.participant_id = p.id
            LEFT JOIN users u_rev ON s.reviewed_by = u_rev.id
            LEFT JOIN users u_cre ON s.created_by = u_cre.id
            WHERE s.id = ?
        ");
        $stmt->execute([$id]);
        $row = $stmt->fetch();
        if (!$row) return null;

        // Fetch events
        $evStmt = $db->prepare("
            SELECT se.*, e.name as event_name, e.category, e.code as event_code, e.venue, e.fee_model, e.fee as base_fee, e.min_team, e.max_team
            FROM submission_events se
            JOIN events e ON se.event_id = e.id
            WHERE se.submission_id = ?
        ");
        $evStmt->execute([$id]);
        $row['events'] = $evStmt->fetchAll();

        // Fetch payment
        $payStmt = $db->prepare("SELECT * FROM payments WHERE submission_id = ? ORDER BY id DESC LIMIT 1");
        $payStmt->execute([$id]);
        $row['payment'] = $payStmt->fetch() ?: null;

        // Fetch receipt if approved
        $recStmt = $db->prepare("SELECT * FROM receipts WHERE submission_id = ? ORDER BY id DESC LIMIT 1");
        $recStmt->execute([$id]);
        $row['receipt'] = $recStmt->fetch() ?: null;

        return $row;
    }

    public static function findByReference(string $reference): ?array {
        $db = Database::getConnection();
        $stmt = $db->prepare("SELECT id FROM submissions WHERE reference_code = ?");
        $stmt->execute([trim($reference)]);
        $id = $stmt->fetchColumn();
        return $id ? self::findById((int)$id) : null;
    }

    public static function getPending(array $filters = []): array {
        $db = Database::getConnection();
        $groupEventsExpr = Database::groupConcatExpr('e.name', ', ');
        $sql = "
            SELECT s.*, 
                   p.full_name, p.institution, p.department, p.email, p.mobile,
                   pay.transaction_code, pay.payment_reference as pay_ref,
                   (SELECT COUNT(*) FROM submission_events WHERE submission_id = s.id) as event_count,
                   (SELECT {$groupEventsExpr} FROM submission_events se JOIN events e ON se.event_id = e.id WHERE se.submission_id = s.id) as event_names
            FROM submissions s
            JOIN participants p ON s.participant_id = p.id
            LEFT JOIN payments pay ON pay.submission_id = s.id
            WHERE s.review_status = 'pending'
        ";
        $params = [];

        if (!empty($filters['event_id'])) {
            $sql .= " AND s.id IN (SELECT submission_id FROM submission_events WHERE event_id = ?)";
            $params[] = (int)$filters['event_id'];
        }

        if (!empty($filters['payment_status'])) {
            $sql .= " AND s.payment_status = ?";
            $params[] = $filters['payment_status'];
        }

        if (isset($filters['duplicate_flag']) && $filters['duplicate_flag'] !== '') {
            $sql .= " AND s.duplicate_flag = ?";
            $params[] = (int)$filters['duplicate_flag'];
        }

        if (!empty($filters['institution'])) {
            $sql .= " AND " . Database::likeExpr('p.institution');
            $params[] = '%' . trim($filters['institution']) . '%';
        }

        if (!empty($filters['search'])) {
            $sql .= " AND (" . Database::likeExpr('s.reference_code') . " OR " . Database::likeExpr('p.full_name') . " OR " . Database::likeExpr('p.email') . " OR " . Database::likeExpr('p.mobile') . " OR " . Database::likeExpr('s.payment_reference') . ")";
            $term = '%' . trim($filters['search']) . '%';
            $params[] = $term;
            $params[] = $term;
            $params[] = $term;
            $params[] = $term;
            $params[] = $term;
        }

        $sql .= " ORDER BY s.id DESC";
        $stmt = $db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    public static function approve(int $submissionId, int $handlerUserId): array {
        $db = Database::getConnection();
        $db->beginTransaction();

        try {
            // Lock and fetch submission
            $sub = self::findById($submissionId);
            if (!$sub) {
                throw new Exception("Submission record not found.");
            }

            if ($sub['review_status'] === 'approved') {
                $db->rollBack();
                return ['success' => true, 'message' => 'Submission already approved.', 'already_approved' => true];
            }

            if ($sub['review_status'] === 'rejected') {
                throw new Exception("Cannot approve a rejected submission without resubmission.");
            }

            $now = Database::nowExpr();

            // 1. Update submission state
            $upSub = $db->prepare("
                UPDATE submissions 
                SET review_status = 'approved', payment_status = 'verified', reviewed_by = ?, reviewed_at = {$now}
                WHERE id = ?
            ");
            $upSub->execute([$handlerUserId, $submissionId]);

            // 2. Update payment state
            $upPay = $db->prepare("
                UPDATE payments 
                SET status = 'verified', verified_by = ?, verified_at = {$now}
                WHERE submission_id = ?
            ");
            $upPay->execute([$handlerUserId, $submissionId]);

            // Fetch payment ID
            $payStmt = $db->prepare("SELECT id FROM payments WHERE submission_id = ? LIMIT 1");
            $payStmt->execute([$submissionId]);
            $paymentId = (int)$payStmt->fetchColumn();

            // 3. Issue individual receipts per event in exact Aavishkar'27 format
            $recSql = "
                INSERT INTO receipts (
                    receipt_number, payment_id, submission_id, participant_id, 
                    issued_by, total_amount, status, notes, created_at
                ) VALUES (?, ?, ?, ?, ?, ?, 'issued', ?, {$now})
            ";

            $regSql = "
                INSERT INTO event_registrations (
                    registration_code, participant_id, event_id, submission_id, 
                    receipt_id, route, status, fee_snapshot, issued_by, team_size, teammate_names, created_at
                ) VALUES (?, ?, ?, ?, ?, ?, 'approved', ?, ?, ?, ?, {$now})
            ";

            $itemStmt = $db->prepare("
                INSERT INTO receipt_items (receipt_id, event_registration_id, event_id, amount, team_size, teammate_names, created_at)
                VALUES (?, ?, ?, ?, ?, ?, {$now})
            ");

            $createdReceipts = [];
            $createdRegistrations = [];
            foreach ($sub['events'] as $ev) {
                $evDetail = [
                    'category' => $ev['category'] ?? '',
                    'name' => $ev['event_name'] ?? 'EVENT'
                ];
                $recNumber = self::generateEventReceiptNumber($evDetail);
                $regCode = self::generateEventRegistrationCode($recNumber);

                $teamSize = (int)($ev['team_size'] ?? 1);
                $teammates = trim((string)($ev['teammate_names'] ?? ''));
                $teamNote = ($teamSize > 1) 
                    ? " [Team of {$teamSize}" . (!empty($teammates) ? " - Teammates: {$teammates}" : "") . "]"
                    : "";

                $receiptId = Database::insertAndGetId($db, $recSql, [
                    $recNumber,
                    $paymentId,
                    $submissionId,
                    $sub['participant_id'],
                    $handlerUserId,
                    $ev['fee_snapshot'],
                    'Approved and issued by event desk' . $teamNote
                ]);

                $regId = Database::insertAndGetId($db, $regSql, [
                    $regCode,
                    $sub['participant_id'],
                    $ev['event_id'],
                    $submissionId,
                    $receiptId,
                    $sub['route'],
                    $ev['fee_snapshot'],
                    $handlerUserId,
                    $teamSize,
                    $teammates
                ]);

                $itemStmt->execute([
                    $receiptId,
                    $regId,
                    $ev['event_id'],
                    $ev['fee_snapshot'],
                    $teamSize,
                    $teammates
                ]);

                $createdReceipts[] = [
                    'id' => $receiptId,
                    'receipt_number' => $recNumber,
                    'registration_code' => $regCode
                ];
                $createdRegistrations[] = $regCode;
            }

            $db->commit();

            Audit::log(
                'SUBMISSION_APPROVED',
                'submissions',
                (string)$submissionId,
                "Approved submission {$sub['reference_code']}, issued receipts: " . count($createdReceipts) . ", registrations: " . implode(', ', $createdRegistrations)
            );

            return [
                'success' => true,
                'receipt_number' => $createdReceipts[0]['receipt_number'] ?? '',
                'receipts' => $createdReceipts,
                'receipt_id' => $createdReceipts[0]['id'] ?? 0,
                'registrations' => $createdRegistrations
            ];
        } catch (Exception $e) {
            $db->rollBack();
            throw $e;
        }
    }

    public static function reject(int $submissionId, int $handlerUserId, string $reason): bool {
        if (empty(trim($reason))) {
            throw new Exception("A mandatory rejection reason is required.");
        }

        $db = Database::getConnection();
        $sub = self::findById($submissionId);
        if (!$sub) {
            throw new Exception("Submission record not found.");
        }

        $now = Database::nowExpr();
        $stmt = $db->prepare("
            UPDATE submissions 
            SET review_status = 'rejected', rejection_reason = ?, reviewed_by = ?, reviewed_at = {$now}
            WHERE id = ?
        ");
        $res = $stmt->execute([trim($reason), $handlerUserId, $submissionId]);

        // Also update payment record to failed
        $payStmt = $db->prepare("UPDATE payments SET status = 'failed' WHERE submission_id = ?");
        $payStmt->execute([$submissionId]);

        Audit::log(
            'SUBMISSION_REJECTED',
            'submissions',
            (string)$submissionId,
            "Rejected submission {$sub['reference_code']} with reason: $reason"
        );

        return $res;
    }

    public static function formatReceiptNumber(int $submissionId, array $events): string {
        $firstEvent = $events[0] ?? null;
        $track = 'GEN';
        $slug = 'EVENT';
        if ($firstEvent) {
            $cat = strtolower($firstEvent['category'] ?? '');
            if (strpos($cat, 'aakriti') !== false) {
                $track = 'AAK';
            } elseif (strpos($cat, 'aarohan') !== false) {
                $track = 'AAR';
            } elseif (strpos($cat, 'aavinya') !== false) {
                $track = 'AAV';
            } elseif (strpos($cat, 'dhishan') !== false) {
                $track = 'DHI';
            } elseif (strpos($cat, 'airawat') !== false) {
                $track = 'AIR';
            }

            // Slug from event code or name
            $name = $firstEvent['name'] ?? 'EVENT';
            if (stripos($name, 'techtrail') !== false) $slug = 'TECHTRAIL';
            elseif (stripos($name, 'cine') !== false) $slug = 'CINEVIS';
            elseif (stripos($name, 'call for') !== false) $slug = 'CALLIDEA';
            elseif (stripos($name, 'electro') !== false) $slug = 'ELECTRO';
            elseif (stripos($name, 'technova') !== false) $slug = 'TECHNOVA';
            elseif (stripos($name, 'urja') !== false) $slug = 'URJASETU';
            elseif (stripos($name, 'mechamer') !== false) $slug = 'MECHAMER';
            elseif (stripos($name, 'civista') !== false) $slug = 'CIVISTA';
            elseif (stripos($name, 'murder') !== false) $slug = 'MURDER';
            elseif (stripos($name, 'box cricket') !== false) $slug = 'BOXCRIC';
            elseif (stripos($name, 'ipl') !== false) $slug = 'IPLAUCT';
            elseif (stripos($name, 'treasure') !== false) $slug = 'TREASURE';
            elseif (stripos($name, 'hire') !== false) $slug = 'HIREME';
            elseif (stripos($name, 'robomania') !== false) $slug = 'ROBOMAN';
            elseif (stripos($name, 'ideathon') !== false) $slug = 'IDEATHON';
            else {
                $cleaned = preg_replace('/[^a-zA-Z]/', '', $name);
                $slug = strtoupper(substr($cleaned, 0, 8));
            }
        }
        $serial = str_pad((string)$submissionId, 3, '0', STR_PAD_LEFT);
        return "A27/{$track}/{$slug}/{$serial}";
    }

    /**
     * Generate an individual receipt number for a specific event
     * Format: A27/{TRACK}/{SLUG}/{SERIAL}
     */
    public static function generateEventReceiptNumber(array $event): string {
        $db = Database::getConnection();

        $cat = strtolower($event['category'] ?? '');
        $track = 'GEN';
        if (strpos($cat, 'aakriti') !== false) {
            $track = 'AAK';
        } elseif (strpos($cat, 'aarohan') !== false) {
            $track = 'AAR';
        } elseif (strpos($cat, 'aavinya') !== false) {
            $track = 'AAV';
        } elseif (strpos($cat, 'dhishan') !== false) {
            $track = 'DHI';
        } elseif (strpos($cat, 'airawat') !== false) {
            $track = 'AIR';
        }

        $name = $event['name'] ?? $event['event_name'] ?? 'EVENT';
        if (stripos($name, 'techtrail') !== false) $slug = 'TECHTRAIL';
        elseif (stripos($name, 'cine') !== false) $slug = 'CINEVIS';
        elseif (stripos($name, 'call for') !== false) $slug = 'CALLIDEA';
        elseif (stripos($name, 'electro') !== false) $slug = 'ELECTRO';
        elseif (stripos($name, 'technova') !== false) $slug = 'TECHNOVA';
        elseif (stripos($name, 'urja') !== false) $slug = 'URJASETU';
        elseif (stripos($name, 'mechamer') !== false) $slug = 'MECHAMER';
        elseif (stripos($name, 'civista') !== false) $slug = 'CIVISTA';
        elseif (stripos($name, 'murder') !== false) $slug = 'MURDER';
        elseif (stripos($name, 'box cricket') !== false) $slug = 'BOXCRIC';
        elseif (stripos($name, 'ipl') !== false) $slug = 'IPLAUCT';
        elseif (stripos($name, 'treasure') !== false) $slug = 'TREASURE';
        elseif (stripos($name, 'hire') !== false) $slug = 'HIREME';
        elseif (stripos($name, 'robomania') !== false) $slug = 'ROBOMAN';
        elseif (stripos($name, 'ideathon') !== false) $slug = 'IDEATHON';
        elseif (stripos($name, 'conclave') !== false) $slug = 'CONCLAV';
        elseif (stripos($name, 'expo') !== false) $slug = 'EXPO';
        else {
            $cleaned = preg_replace('/[^a-zA-Z]/', '', $name);
            $slug = strtoupper(substr($cleaned, 0, 8));
        }

        // Count receipts matching this track and slug to assign sequential 001, 002...
        $pattern = "A27/{$track}/{$slug}/%";
        $countStmt = $db->prepare("SELECT COUNT(*) FROM receipts WHERE receipt_number LIKE ?");
        $countStmt->execute([$pattern]);
        $nextNum = (int)$countStmt->fetchColumn() + 1;
        $serial = str_pad((string)$nextNum, 3, '0', STR_PAD_LEFT);

        return "A27/{$track}/{$slug}/{$serial}";
    }

    /**
     * Generate a registration code similar to the receipt number
     * Format: REG-A27/{TRACK}/{SLUG}/{SERIAL}
     */
    public static function generateEventRegistrationCode(string $receiptNumber): string {
        return 'REG-' . $receiptNumber;
    }
}
