<?php
namespace App\Controllers;

use App\Core\Auth;
use App\Core\CSRF;
use App\Core\Request;
use App\Core\Response;
use App\Models\Database;
use App\Models\Event;
use App\Models\Receipt;
use App\Models\Registration;
use App\Models\Submission;
use Exception;

class HandlerController {
    public function __construct() {
        Auth::requireRole(['handler', 'admin']);
    }

    public function dashboard(): void {
        $db = Database::getConnection();

        // 1. Pending online submissions
        $pendingCount = (int)$db->query("SELECT COUNT(*) FROM submissions WHERE review_status = 'pending'")->fetchColumn();

        // 2. Payments awaiting review
        $unverifiedPayments = (int)$db->query("SELECT COUNT(*) FROM payments WHERE status = 'pending'")->fetchColumn();

        // 3. Duplicate warnings requiring attention
        $duplicateWarnings = (int)$db->query("SELECT COUNT(*) FROM submissions WHERE duplicate_flag = 1 AND review_status = 'pending'")->fetchColumn();

        // 4. Recently approved
        $approvedCount = (int)$db->query("SELECT COUNT(*) FROM submissions WHERE review_status = 'approved'")->fetchColumn();

        // 5. Rejected count
        $rejectedCount = (int)$db->query("SELECT COUNT(*) FROM submissions WHERE review_status = 'rejected'")->fetchColumn();

        // 6. Total Receipts Issued
        $receiptCount = (int)$db->query("SELECT COUNT(*) FROM receipts WHERE status = 'issued'")->fetchColumn();

        // Recent pending submissions
        $pendingList = Submission::getPending([]);
        $pendingListSlice = array_slice($pendingList, 0, 8);

        // Recent audit events
        $auditLogs = $db->query("
            SELECT a.*, u.full_name as user_name, u.role as user_role
            FROM audit_logs a
            LEFT JOIN users u ON a.user_id = u.id
            ORDER BY a.id DESC LIMIT 6
        ")->fetchAll();

        Response::render('handler/dashboard', [
            'title' => 'Event Handler Operations Centre',
            'metrics' => [
                'pending' => $pendingCount,
                'unverified_payments' => $unverifiedPayments,
                'duplicates' => $duplicateWarnings,
                'approved' => $approvedCount,
                'rejected' => $rejectedCount,
                'receipts' => $receiptCount
            ],
            'pendingSubmissions' => $pendingListSlice,
            'auditLogs' => $auditLogs
        ], 'layouts/portal');
    }

    public function pending(): void {
        $filters = [
            'event_id' => Request::get('event_id'),
            'payment_status' => Request::get('payment_status'),
            'duplicate_flag' => Request::get('duplicate_flag'),
            'institution' => Request::get('institution'),
            'search' => Request::get('search')
        ];

        $submissions = Submission::getPending($filters);
        $events = Event::allActive();

        Response::render('handler/pending', [
            'title' => 'Pending Review Queue',
            'submissions' => $submissions,
            'events' => $events,
            'filters' => $filters
        ], 'layouts/portal');
    }

    public function reviewDetail(int $id): void {
        $submission = Submission::findById($id);
        if (!$submission) {
            flash('danger', 'Submission not found or has been removed.');
            Response::redirect(url('handler/pending'));
            return;
        }

        // Check for potential existing registrations of this participant
        $db = Database::getConnection();
        $dupRegistrations = $db->prepare("
            SELECT er.*, e.name as event_name, r.receipt_number
            FROM event_registrations er
            JOIN events e ON er.event_id = e.id
            LEFT JOIN receipts r ON er.receipt_id = r.id
            WHERE er.participant_id = ? AND er.status != 'cancelled'
        ");
        $dupRegistrations->execute([$submission['participant_id']]);
        $existingRegistrations = $dupRegistrations->fetchAll();

        Response::render('handler/review_detail', [
            'title' => 'Review Submission — ' . $submission['reference_code'],
            'sub' => $submission,
            'existingRegistrations' => $existingRegistrations
        ], 'layouts/portal');
    }

    public function approve(int $id): void {
        if (!CSRF::validate()) {
            flash('danger', 'Security token mismatch. Please try again.');
            Response::redirect(url('handler/pending/' . $id));
            return;
        }

        try {
            $handlerId = Auth::id();
            $result = Submission::approve($id, $handlerId);

            if (!empty($result['already_approved'])) {
                flash('warning', 'This submission was already approved previously.');
            } else {
                flash('success', "Submission successfully approved! Receipt #{$result['receipt_number']} generated and event registrations activated.");
            }

            Response::redirect(url('handler/receipts/' . $result['receipt_id']));
        } catch (Exception $e) {
            flash('danger', 'Approval failed: ' . $e->getMessage());
            Response::redirect(url('handler/pending/' . $id));
        }
    }

    public function reject(int $id): void {
        if (!CSRF::validate()) {
            flash('danger', 'Security token mismatch. Please try again.');
            Response::redirect(url('handler/pending/' . $id));
            return;
        }

        $reason = Request::post('rejection_reason');
        if (empty($reason)) {
            flash('danger', 'Rejection reason is strictly mandatory.');
            Response::redirect(url('handler/pending/' . $id));
            return;
        }

        try {
            $handlerId = Auth::id();
            Submission::reject($id, $handlerId, $reason);
            flash('warning', "Submission has been marked as Rejected. Reason recorded.");
            Response::redirect(url('handler/pending'));
        } catch (Exception $e) {
            flash('danger', 'Rejection operation failed: ' . $e->getMessage());
            Response::redirect(url('handler/pending/' . $id));
        }
    }

    public function flagDuplicate(int $id): void {
        if (!CSRF::validate()) {
            flash('danger', 'Security token mismatch.');
            Response::redirect(url('handler/pending/' . $id));
            return;
        }

        $notes = Request::post('duplicate_notes', 'Flagged for duplicate identity review by Handler');
        $handlerId = Auth::id();

        Submission::flagDuplicate($id, $handlerId, $notes);
        flash('info', 'Duplicate warning flag recorded for this submission.');
        Response::redirect(url('handler/pending/' . $id));
    }

    public function participants(): void {
        $filters = [
            'search' => Request::get('search'),
            'event_id' => Request::get('event_id'),
            'route' => Request::get('route'),
            'institution' => Request::get('institution'),
            'department' => Request::get('department'),
            'sort' => Request::get('sort', 'date_desc')
        ];

        $page = max(1, (int)Request::get('p', 1));
        $limit = 25;
        $offset = ($page - 1) * $limit;

        $registrations = Registration::getApproved($filters, $limit, $offset);
        $totalCount = Registration::countApproved($filters);
        $totalPages = ceil($totalCount / $limit);
        $events = Event::allActive();

        Response::render('handler/participants', [
            'title' => 'Central Approved Participant Register',
            'registrations' => $registrations,
            'events' => $events,
            'filters' => $filters,
            'page' => $page,
            'totalPages' => $totalPages,
            'totalCount' => $totalCount
        ], 'layouts/portal');
    }

    public function receipts(): void {
        $search = Request::get('search');
        $receipts = Receipt::getAll(['search' => $search]);

        Response::render('handler/receipts', [
            'title' => 'Receipts Registry',
            'receipts' => $receipts,
            'search' => $search
        ], 'layouts/portal');
    }

    public function viewReceipt(int $id): void {
        $receipt = Receipt::findById($id);
        if (!$receipt) {
            flash('danger', 'Receipt not found.');
            Response::redirect(url('handler/receipts'));
            return;
        }

        if (Request::get('print') === '1') {
            Response::render('receipts/print', [
                'receipt' => $receipt
            ], 'layouts/receipt_print');
            return;
        }

        Response::render('handler/receipt_detail', [
            'title' => 'Official Receipt — ' . $receipt['receipt_number'],
            'receipt' => $receipt
        ], 'layouts/portal');
    }

    public function audit(): void {
        $db = Database::getConnection();
        $logs = $db->query("
            SELECT a.*, u.full_name as user_name, u.role as user_role, u.username
            FROM audit_logs a
            LEFT JOIN users u ON a.user_id = u.id
            ORDER BY a.id DESC LIMIT 100
        ")->fetchAll();

        Response::render('handler/audit', [
            'title' => 'Operational Audit Log',
            'logs' => $logs
        ], 'layouts/portal');
    }
}
