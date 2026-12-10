<?php
namespace App\Controllers;

use App\Core\Auth;
use App\Core\CSRF;
use App\Core\Request;
use App\Core\Response;
use App\Models\Event;
use App\Models\Submission;
use Exception;

class PublicController {
    public function showRegister(): void {
        $events = Event::allActive();
        $config = require __DIR__ . '/../../config/app.php';
        
        Response::render('public/register', [
            'title' => 'Register for Aavishkar\'27',
            'events' => $events,
            'config' => $config
        ], 'layouts/public');
    }

    public function submitRegister(): void {
        if (!CSRF::validate()) {
            flash('danger', 'Invalid or expired session security token. Please try again.');
            Response::redirect(url('register'));
            return;
        }

        $fullName = Request::post('full_name');
        $email = Request::post('email');
        $mobile = Request::post('mobile');
        $institution = Request::post('institution');
        $department = Request::post('department');
        $yearOfStudy = Request::post('year_of_study');
        $eventIds = Request::postArray('events');
        $paymentMethod = Request::post('payment_method', 'UPI');
        $paymentReference = Request::post('payment_reference');

        // Server-side validation
        $errors = [];
        if (empty($fullName) || strlen($fullName) < 3) {
            $errors[] = 'Please enter a valid full name (at least 3 characters).';
        }
        if (!empty($email) && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors[] = 'Please enter a valid email address or leave it blank.';
        }
        $cleanMobile = preg_replace('/[^0-9]/', '', (string)$mobile);
        if (strlen($cleanMobile) < 10) {
            $errors[] = 'Please enter a valid 10-digit mobile number.';
        }
        if (empty($institution)) {
            $errors[] = 'Please enter your college or institution name.';
        }
        if (empty($department)) {
            $errors[] = 'Please enter your academic department.';
        }
        if (empty($yearOfStudy)) {
            $errors[] = 'Please select your current year of study.';
        }
        if (empty($eventIds)) {
            $errors[] = 'Please select at least one symposium event.';
        }
        if (empty($paymentReference) || strlen($paymentReference) < 4) {
            $errors[] = 'Please provide your payment transaction reference / UTR number.';
        }

        if (!empty($errors)) {
            flash('danger', implode('<br>', $errors));
            Response::redirect(url('register'));
            return;
        }

        // Handle proof file upload if provided
        $proofFileName = null;
        if (!empty($_FILES['payment_proof']) && $_FILES['payment_proof']['error'] === UPLOAD_ERR_OK) {
            $file = $_FILES['payment_proof'];
            $allowedTypes = ['image/jpeg', 'image/png', 'image/webp', 'application/pdf'];
            $fileType = mime_content_type($file['tmp_name']);
            
            if (in_array($fileType, $allowedTypes) && $file['size'] <= 5 * 1024 * 1024) {
                $ext = strtolower(preg_replace('/[^a-zA-Z0-9]/', '', pathinfo($file['name'], PATHINFO_EXTENSION)) ?: 'png');
                $proofFileName = 'proof_' . date('Ymd_His') . '_' . bin2hex(random_bytes(4)) . '.' . $ext;
                $rawBytes = @file_get_contents($file['tmp_name']);
                if ($rawBytes !== false && Database::driver() === 'pgsql') {
                    try {
                        $db = Database::getConnection();
                        $upStmt = $db->prepare("
                            INSERT INTO uploaded_files (filename, mime_type, content_base64, size_bytes)
                            VALUES (?, ?, ?, ?)
                            ON CONFLICT (filename) DO UPDATE SET mime_type = EXCLUDED.mime_type, content_base64 = EXCLUDED.content_base64, size_bytes = EXCLUDED.size_bytes
                        ");
                        $upStmt->execute([$proofFileName, $fileType, base64_encode($rawBytes), strlen($rawBytes)]);
                    } catch (\Throwable $e) {
                        error_log('Proof DB save failed: ' . $e->getMessage());
                    }
                }
                $uploadDir = __DIR__ . '/../../uploads/payment_proofs/';
                if (!is_dir($uploadDir)) {
                    @mkdir($uploadDir, 0777, true);
                }
                if (is_dir($uploadDir) && is_writable($uploadDir)) {
                    @move_uploaded_file($file['tmp_name'], $uploadDir . $proofFileName);
                }
            }
        }

        try {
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

            $participantData = [
                'full_name' => $fullName,
                'email' => $email,
                'mobile' => $cleanMobile,
                'institution' => $institution,
                'department' => $department,
                'year_of_study' => $yearOfStudy
            ];

            $result = Submission::create(
                $participantData,
                'online',
                $eventIds,
                $paymentMethod,
                $paymentReference,
                $proofFileName,
                null,
                false, // requires handler approval
                $eventMeta
            );

            Response::redirect(url('register/status/' . $result['reference_code']));
        } catch (Exception $e) {
            flash('danger', 'Registration error: ' . $e->getMessage());
            Response::redirect(url('register'));
        }
    }

    public function verifyReceipt(): void {
        $query = trim((string)Request::get('receipt', Request::get('ref', '')));
        $receipt = null;
        $searched = ($query !== '');

        if ($searched) {
            $receipt = \App\Models\Receipt::findByNumber($query);
            if (!$receipt) {
                // If user entered a submission reference code (AV27-SUB-...), check submission
                $sub = Submission::findByReference($query);
                if ($sub && !empty($sub['receipt']['id'])) {
                    $receipt = \App\Models\Receipt::findById((int)$sub['receipt']['id']);
                } elseif ($sub) {
                    Response::redirect(url('status') . '?ref=' . urlencode($query));
                    return;
                }
            }
        }

        Response::render('public/verify_receipt', [
            'title' => 'Verify Receipt — Aavishkar\'27',
            'receiptNumber' => $query,
            'receipt' => $receipt,
            'searched' => $searched
        ], 'layouts/public');
    }

    public function lookupReceipt(): void {
        if (!CSRF::validate()) {
            flash('danger', 'Session security token expired. Please try again.');
            Response::redirect(url('verify-receipt'));
            return;
        }

        $receiptNo = trim((string)Request::post('receipt_number', ''));
        if ($receiptNo === '') {
            flash('warning', 'Please enter your generated receipt number (e.g. A27/AAK/TECHTRAIL/001).');
            Response::redirect(url('verify-receipt'));
            return;
        }

        Response::redirect(url('verify-receipt') . '?receipt=' . urlencode($receiptNo));
    }

    public function showStatus(?string $reference = null): void {
        if (empty($reference)) {
            $reference = Request::get('ref');
        }

        $submission = null;
        $receipt = null;
        if (!empty($reference)) {
            $submission = Submission::findByReference($reference);
            if (!$submission) {
                // Try looking up by receipt number e.g. A27/AAK/TECHTRAIL/001
                $receipt = \App\Models\Receipt::findByNumber($reference);
                if ($receipt && !empty($receipt['submission_id'])) {
                    $submission = Submission::findById((int)$receipt['submission_id']);
                }
            } elseif (!empty($submission['receipt']['id'])) {
                $receipt = \App\Models\Receipt::findById((int)$submission['receipt']['id']);
            }
        }

        Response::render('public/status', [
            'title' => 'Registration & Voucher Verification',
            'reference' => $reference,
            'submission' => $submission,
            'receipt' => $receipt
        ], 'layouts/public');
    }

    public function lookupStatus(): void {
        $reference = trim((string)Request::post('reference'));
        if (empty($reference)) {
            flash('warning', 'Please enter a submission reference code or receipt number.');
            Response::redirect(url('status'));
            return;
        }

        Response::redirect(url('status') . '?ref=' . urlencode($reference));
    }

    public function showLogin(): void {
        if (Auth::check()) {
            $role = Auth::role();
            if ($role === 'admin') Response::redirect(url('admin/dashboard'));
            if ($role === 'handler') Response::redirect(url('handler/dashboard'));
            if ($role === 'campaigner') Response::redirect(url('campaigner/dashboard'));
        }

        // Fetch active operator directory (usernames & roles ONLY — never passwords)
        $operators = [];
        try {
            $db = \App\Models\Database::getConnection();
            $operators = $db->query("
                SELECT u.username, u.full_name, u.role,
                       COALESCE(r.base_portal, u.role) AS base_portal,
                       COALESCE(r.name, u.role) AS role_name
                FROM users u
                LEFT JOIN roles r ON r.slug = u.role
                WHERE u.status = 'active'
                  AND COALESCE(r.status, 'active') = 'active'
                ORDER BY CASE WHEN u.role = 'admin' THEN 1 ELSE 0 END, u.id ASC
            ")->fetchAll();
        } catch (\Throwable $e) {
            $operators = [];
        }

        Response::render('public/login', [
            'title' => 'Staff Login — Aavishkar\'27',
            'operators' => $operators
        ], 'layouts/public');
    }

    public function processLogin(): void {
        if (!CSRF::validate()) {
            flash('danger', 'Session security token expired. Please try again.');
            Response::redirect(url('login'));
            return;
        }

        $username = Request::post('username');
        $password = Request::post('password');

        if (empty($username) || empty($password)) {
            flash('danger', 'Please enter both username and password.');
            Response::redirect(url('login'));
            return;
        }

        if (Auth::login($username, $password)) {
            $role = Auth::role();
            flash('success', 'Authenticated successfully as ' . htmlspecialchars(Auth::user()['full_name']));

            if ($role === 'admin') Response::redirect(url('admin/dashboard'));
            if ($role === 'handler') Response::redirect(url('handler/dashboard'));
            if ($role === 'campaigner') Response::redirect(url('campaigner/dashboard'));
            Response::redirect(url('login'));
        } else {
            flash('danger', 'Invalid credentials or inactive account.');
            Response::redirect(url('login'));
        }
    }

    public function logout(): void {
        Auth::logout();
        flash('info', 'You have been safely signed out.');
        Response::redirect(url('login'));
    }

    public function printReceipt(string $idOrNumber): void {
        if (is_numeric($idOrNumber)) {
            $receipt = \App\Models\Receipt::findById((int)$idOrNumber);
        } else {
            $receipt = \App\Models\Receipt::findByNumber($idOrNumber);
        }

        if (!$receipt) {
            http_response_code(404);
            die("Receipt voucher not found.");
        }

        Response::render('receipts/print', [
            'receipt' => $receipt
        ], 'layouts/receipt_print');
    }

    public function unauthorized(): void {
        Response::render('public/unauthorized', [
            'title' => 'Access Denied — 403'
        ], 'layouts/public');
    }
}
