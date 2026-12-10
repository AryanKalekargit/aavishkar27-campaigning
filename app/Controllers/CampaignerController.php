<?php
namespace App\Controllers;

use App\Core\Auth;
use App\Core\CSRF;
use App\Core\Request;
use App\Core\Response;
use App\Models\Database;
use App\Models\Event;
use App\Models\Participant;
use App\Models\Receipt;
use App\Models\Registration;
use App\Models\Submission;
use Exception;

class CampaignerController {
    public function __construct() {
        Auth::requireRole(['campaigner', 'admin']);
    }

    public function dashboard(): void {
        $campaignerId = Auth::id();
        $db = Database::getConnection();

        // Metric 1: Event registrations created by this campaigner
        $stmt = $db->prepare("SELECT COUNT(*) FROM event_registrations WHERE issued_by = ?");
        $stmt->execute([$campaignerId]);
        $totalCreated = (int)$stmt->fetchColumn();

        // Metric 2: Registrations successfully approved
        $stmt = $db->prepare("SELECT COUNT(*) FROM event_registrations WHERE issued_by = ? AND status = 'approved'");
        $stmt->execute([$campaignerId]);
        $totalApproved = (int)$stmt->fetchColumn();

        // Metric 3: Total amount collected
        $stmt = $db->prepare("SELECT COALESCE(SUM(fee_snapshot), 0) FROM event_registrations WHERE issued_by = ? AND status = 'approved'");
        $stmt->execute([$campaignerId]);
        $totalCollected = (float)$stmt->fetchColumn();

        // Metric 4: Receipts issued
        $stmt = $db->prepare("SELECT COUNT(*) FROM receipts WHERE issued_by = ? AND status = 'issued'");
        $stmt->execute([$campaignerId]);
        $totalReceipts = (int)$stmt->fetchColumn();

        // Recent registrations
        $recentRegs = Registration::getApproved(['issued_by' => $campaignerId], 10, 0);

        // Recent receipts
        $recentReceipts = Receipt::getAll(['issued_by' => $campaignerId]);
        $recentReceipts = array_slice($recentReceipts, 0, 5);

        // Events list for quick selection
        $activeEvents = Event::allActive();

        Response::render('campaigner/dashboard', [
            'title' => 'Campaigner Operations Hub',
            'user' => Auth::user(),
            'metrics' => [
                'total_created' => $totalCreated,
                'total_approved' => $totalApproved,
                'total_collected' => $totalCollected,
                'total_receipts' => $totalReceipts
            ],
            'recentRegs' => $recentRegs,
            'recentReceipts' => $recentReceipts,
            'activeEvents' => $activeEvents
        ], 'layouts/portal');
    }

    public function newRegistration(): void {
        $events = Event::allActive();
        $config = require __DIR__ . '/../../config/app.php';

        Response::render('campaigner/new_registration', [
            'title' => 'Assisted Campaign Registration',
            'events' => $events,
            'config' => $config,
            'user' => Auth::user()
        ], 'layouts/portal');
    }

    public function submitNewRegistration(): void {
        if (!CSRF::validate()) {
            flash('danger', 'Security validation token mismatch.');
            Response::redirect(url('campaigner/registrations/new'));
            return;
        }

        $fullName = Request::post('full_name');
        $email = Request::post('email');
        $mobile = Request::post('mobile');
        $institution = Request::post('institution');
        $department = Request::post('department');
        $yearOfStudy = Request::post('year_of_study');
        $eventIds = Request::postArray('events');
        $paymentMethod = Request::post('payment_method', 'Cash');
        $paymentReference = Request::post('payment_reference');
        $issueInstantReceipt = Request::post('issue_instant_receipt') === '1';

        // Validation (Email is non-compulsory for quick on-spot registration)
        if (empty($fullName) || empty($mobile) || empty($institution) || empty($eventIds)) {
            flash('danger', 'Please complete all required fields (Name, Mobile, College, and at least one Event).');
            Response::redirect(url('campaigner/registrations/new'));
            return;
        }

        if (!empty($email) && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            flash('danger', 'Please enter a valid email address or leave it blank.');
            Response::redirect(url('campaigner/registrations/new'));
            return;
        }

        $cleanMobile = preg_replace('/[^0-9]/', '', (string)$mobile);
        if (strlen($cleanMobile) < 10) {
            flash('danger', 'Please enter a valid 10-digit mobile number.');
            Response::redirect(url('campaigner/registrations/new'));
            return;
        }

        try {
            $campaignerId = Auth::id(); // STRICT: Issuer ID comes strictly from session!

            $participantData = [
                'full_name' => $fullName,
                'email' => !empty($email) ? strtolower(trim($email)) : '',
                'mobile' => $cleanMobile,
                'institution' => $institution,
                'department' => $department,
                'year_of_study' => $yearOfStudy
            ];

            $rawTeamSizes = $_POST['team_sizes'] ?? [];
            $rawTeammates = $_POST['teammates'] ?? [];
            $eventMeta = [];
            foreach ($eventIds as $evId) {
                $evIdInt = (int)$evId;
                $eventMeta[$evIdInt] = [
                    'team_size' => isset($rawTeamSizes[$evIdInt]) ? (int)$rawTeamSizes[$evIdInt] : 1,
                    'teammates' => isset($rawTeammates[$evIdInt]) ? trim((string)$rawTeammates[$evIdInt]) : ''
                ];
            }

            // If cash/UPI verified on spot by campaigner, we issue official receipt directly
            $result = Submission::create(
                $participantData,
                'campaigner',
                $eventIds,
                $paymentMethod,
                $paymentReference ?: 'CAMP-' . strtoupper(substr(bin2hex(random_bytes(3)), 0, 6)),
                null,
                $campaignerId,
                $issueInstantReceipt,
                $eventMeta
            );

            if ($result['has_duplicate']) {
                flash('warning', 'Notice: ' . $result['duplicate_details']);
            }

            $countReceipts = count($result['receipts'] ?? []);
            flash('success', "Registration completed! Generated {$countReceipts} official event receipt(s).");
            Response::redirect(url('campaigner/registrations/success/' . $result['submission_id']));
        } catch (Exception $e) {
            flash('danger', 'Error submitting registration: ' . $e->getMessage());
            Response::redirect(url('campaigner/registrations/new'));
        }
    }

    public function registrations(): void {
        $campaignerId = Auth::id();
        $search = Request::get('search');
        $eventId = Request::get('event_id');
        
        $filters = [
            'search' => $search,
            'event_id' => $eventId,
            'route' => 'campaigner'
        ];

        // If not admin, show only own created registrations
        if (Auth::role() !== 'admin') {
            $filters['issued_by'] = $campaignerId;
        }

        $registrations = Registration::getApproved($filters, 100, 0);
        $events = Event::allActive();

        Response::render('campaigner/registrations', [
            'title' => 'Campaign Registrations Log',
            'registrations' => $registrations,
            'events' => $events,
            'filters' => $filters
        ], 'layouts/portal');
    }

    public function receipts(): void {
        $campaignerId = Auth::id();
        $search = Request::get('search');
        
        $filters = ['search' => $search];
        if (Auth::role() !== 'admin') {
            $filters['issued_by'] = $campaignerId;
        }

        $receipts = Receipt::getAll($filters);

        Response::render('campaigner/receipts', [
            'title' => 'Issued Receipts',
            'receipts' => $receipts,
            'search' => $search
        ], 'layouts/portal');
    }

    public function viewReceipt(int $id): void {
        $receipt = Receipt::findById($id);
        if (!$receipt) {
            flash('danger', 'Receipt not found.');
            Response::redirect(url('campaigner/receipts'));
            return;
        }

        // Check if print view requested
        if (Request::get('print') === '1') {
            Response::render('receipts/print', [
                'receipt' => $receipt
            ], 'layouts/receipt_print');
            return;
        }

        Response::render('campaigner/receipt_detail', [
            'title' => 'Official Receipt — ' . $receipt['receipt_number'],
            'receipt' => $receipt
        ], 'layouts/portal');
    }

    public function participants(): void {
        $search = Request::get('search', '');
        $participants = [];
        if (!empty($search)) {
            $participants = Participant::search($search);
        }

        Response::render('campaigner/participants', [
            'title' => 'Participant Directory Search',
            'participants' => $participants,
            'search' => $search
        ], 'layouts/portal');
    }

    public function searchParticipantAjax(): void {
        $q = Request::get('q', '');
        if (strlen($q) < 2) {
            Response::json(['results' => []]);
            return;
        }

        $results = Participant::search($q);
        Response::json(['results' => $results]);
    }

    public function profile(): void {
        $campaignerId = Auth::id();
        $db = Database::getConnection();

        $stmt = $db->prepare("SELECT COUNT(*) FROM receipts WHERE issued_by = ?");
        $stmt->execute([$campaignerId]);
        $receiptCount = (int)$stmt->fetchColumn();

        $stmt = $db->prepare("SELECT COALESCE(SUM(total_amount), 0) FROM receipts WHERE issued_by = ? AND status = 'issued'");
        $stmt->execute([$campaignerId]);
        $totalCollected = (float)$stmt->fetchColumn();

        Response::render('campaigner/profile', [
            'title' => 'Campaigner Profile',
            'user' => Auth::user(),
            'stats' => [
                'receipts_issued' => $receiptCount,
                'total_amount' => $totalCollected
            ]
        ], 'layouts/portal');
    }

    public function registrationSuccess(string $submissionId): void {
        $db = Database::getConnection();
        $sub = Submission::findById((int)$submissionId);
        if (!$sub) {
            flash('danger', 'Registration submission not found.');
            Response::redirect(url('campaigner/dashboard'));
            return;
        }

        // Fetch all receipts issued for this submission
        $stmt = $db->prepare("
            SELECT r.*, u.full_name as issuer_name
            FROM receipts r
            JOIN users u ON r.issued_by = u.id
            WHERE r.submission_id = ?
            ORDER BY r.id ASC
        ");
        $stmt->execute([(int)$submissionId]);
        $receipts = $stmt->fetchAll();

        foreach ($receipts as &$rec) {
            $rec['items'] = \App\Models\Receipt::getItems((int)$rec['id']);
        }
        unset($rec);

        Response::render('campaigner/registration_success', [
            'title' => 'Registration Completed — Send Receipts',
            'submission' => $sub,
            'receipts' => $receipts,
            'user' => Auth::user()
        ], 'layouts/portal');
    }
}
