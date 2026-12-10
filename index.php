<?php
/**
 * Aavishkar'27 Campaigning Portal
 * Government College of Engineering, Karad
 * 
 * Main Entry Point and Front Controller
 */

// If running in PHP's built-in web server, serve static files directly!
if (php_sapi_name() === 'cli-server') {
    $urlPath = parse_url($_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH);
    $filePath = __DIR__ . $urlPath;
    if ($urlPath !== '/' && $urlPath !== '' && file_exists($filePath) && is_file($filePath)) {
        return false;
    }
}

// Error reporting in development only
if (getenv('VERCEL') || getenv('APP_ENV') === 'production') {
    error_reporting(E_ALL & ~E_DEPRECATED);
    ini_set('display_errors', '0');
} else {
    error_reporting(E_ALL);
    ini_set('display_errors', '1');
}

// Autoloader
spl_autoload_register(function ($class) {
    $prefix = 'App\\';
    $baseDir = __DIR__ . '/app/';

    $len = strlen($prefix);
    if (strncmp($prefix, $class, $len) !== 0) {
        return;
    }

    $relativeClass = substr($class, $len);
    $file = $baseDir . str_replace('\\', '/', $relativeClass) . '.php';

    if (file_exists($file)) {
        require $file;
    }
});

// Require helper functions
require_once __DIR__ . '/app/helpers.php';

use App\Core\Auth;
use App\Core\CSRF;
use App\Core\Router;
use App\Core\Response;
use App\Controllers\PublicController;
use App\Controllers\CampaignerController;
use App\Controllers\HandlerController;
use App\Controllers\AdminController;
use App\Controllers\ExportController;

// Initialize Session and CSRF
Auth::startSession();
CSRF::init();

// Initialize Router
$router = new Router();

// ==========================================
// PUBLIC ROUTES
// ==========================================
$router->get('/', [PublicController::class, 'showRegister']);
$router->get('/register', [PublicController::class, 'showRegister']);
$router->post('/register', [PublicController::class, 'submitRegister']);
$router->get('/verify-receipt', [PublicController::class, 'verifyReceipt']);
$router->post('/verify-receipt', [PublicController::class, 'lookupReceipt']);
$router->get('/status', [PublicController::class, 'showStatus']);
$router->post('/status', [PublicController::class, 'lookupStatus']);
$router->get('/status/{reference}', [PublicController::class, 'showStatus']);
$router->get('/register/status', [PublicController::class, 'showStatus']);
$router->post('/register/status', [PublicController::class, 'lookupStatus']);
$router->get('/register/status/{reference}', [PublicController::class, 'showStatus']);
$router->get('/receipt/{id}', [PublicController::class, 'printReceipt']);
$router->get('/receipt/{id}/print', [PublicController::class, 'printReceipt']);
$router->get('/login', [PublicController::class, 'showLogin']);
$router->post('/login', [PublicController::class, 'processLogin']);
$router->get('/logout', [PublicController::class, 'logout']);
$router->post('/logout', [PublicController::class, 'logout']);
$router->get('/unauthorized', [PublicController::class, 'unauthorized']);

// ==========================================
// CAMPAIGNER ROUTES
// ==========================================
$router->get('/campaigner/dashboard', [CampaignerController::class, 'dashboard']);
$router->get('/campaigner/registrations', [CampaignerController::class, 'registrations']);
$router->get('/campaigner/registrations/new', [CampaignerController::class, 'newRegistration']);
$router->post('/campaigner/registrations/new', [CampaignerController::class, 'submitNewRegistration']);
$router->get('/campaigner/registrations/success/{id}', [CampaignerController::class, 'registrationSuccess']);
$router->get('/campaigner/receipts', [CampaignerController::class, 'receipts']);
$router->get('/campaigner/receipts/{id}', [CampaignerController::class, 'viewReceipt']);
$router->get('/campaigner/participants', [CampaignerController::class, 'participants']);
$router->get('/campaigner/participants/search', [CampaignerController::class, 'searchParticipantAjax']);
$router->get('/campaigner/profile', [CampaignerController::class, 'profile']);

// ==========================================
// EVENT HANDLER ROUTES
// ==========================================
$router->get('/handler/dashboard', [HandlerController::class, 'dashboard']);
$router->get('/handler/pending', [HandlerController::class, 'pending']);
$router->get('/handler/pending/{id}', [HandlerController::class, 'reviewDetail']);
$router->post('/handler/pending/{id}/approve', [HandlerController::class, 'approve']);
$router->post('/handler/pending/{id}/reject', [HandlerController::class, 'reject']);
$router->post('/handler/pending/{id}/duplicate', [HandlerController::class, 'flagDuplicate']);
$router->get('/handler/participants', [HandlerController::class, 'participants']);
$router->get('/handler/receipts', [HandlerController::class, 'receipts']);
$router->get('/handler/receipts/{id}', [HandlerController::class, 'viewReceipt']);
$router->get('/handler/audit', [HandlerController::class, 'audit']);

// ==========================================
// ADMINISTRATOR ROUTES
// ==========================================
$router->get('/admin/dashboard', [AdminController::class, 'dashboard']);
$router->get('/admin/events', [AdminController::class, 'events']);
$router->post('/admin/events', [AdminController::class, 'createEvent']);
$router->get('/admin/events/{id}', [AdminController::class, 'eventDetail']);
$router->post('/admin/events/{id}', [AdminController::class, 'updateEvent']);
$router->post('/admin/events/{id}/toggle', [AdminController::class, 'toggleEventStatus']);
$router->post('/admin/events/{id}/delete', [AdminController::class, 'deleteEvent']);
$router->get('/admin/fees', [AdminController::class, 'fees']);
$router->get('/admin/roles', [AdminController::class, 'roles']);
$router->post('/admin/roles', [AdminController::class, 'createRole']);
$router->post('/admin/roles/{id}', [AdminController::class, 'updateRole']);
$router->post('/admin/roles/{id}/toggle', [AdminController::class, 'toggleRoleStatus']);
$router->post('/admin/roles/{id}/delete', [AdminController::class, 'deleteRole']);
$router->get('/admin/users', [AdminController::class, 'users']);
$router->post('/admin/users', [AdminController::class, 'createUser']);
$router->post('/admin/users/{id}', [AdminController::class, 'updateUser']);
$router->post('/admin/users/{id}/toggle', [AdminController::class, 'toggleUserStatus']);
$router->post('/admin/users/{id}/delete', [AdminController::class, 'deleteUser']);
$router->get('/admin/registrations', [AdminController::class, 'registrations']);
$router->get('/admin/payments', [AdminController::class, 'payments']);
$router->get('/admin/receipts', [AdminController::class, 'receipts']);
$router->post('/admin/receipts/{id}/void', [AdminController::class, 'voidReceipt']);
$router->get('/admin/audit', [AdminController::class, 'audit']);
$router->get('/admin/settings', [AdminController::class, 'settings']);
$router->post('/admin/settings', [AdminController::class, 'updateSettings']);

// Export Route
$router->get('/export/participants', [ExportController::class, 'exportParticipants']);

// Uploaded Payment Proofs (disk first, Postgres fallback for serverless Vercel)
$router->get('/uploads/payment_proofs/{filename}', function (string $filename) {
    $safeName = basename($filename);
    if ($safeName === '' || strpos($safeName, '..') !== false) {
        http_response_code(400);
        echo 'Invalid file name.';
        return;
    }

    $diskPath = __DIR__ . '/uploads/payment_proofs/' . $safeName;
    if (is_file($diskPath)) {
        $mime = @mime_content_type($diskPath) ?: 'application/octet-stream';
        header('Content-Type: ' . $mime);
        header('Cache-Control: private, max-age=86400');
        readfile($diskPath);
        return;
    }

    if (\App\Models\Database::driver() === 'pgsql') {
        try {
            $db = \App\Models\Database::getConnection();
            $stmt = $db->prepare("SELECT mime_type, content_base64 FROM uploaded_files WHERE filename = ?");
            $stmt->execute([$safeName]);
            $row = $stmt->fetch(PDO::FETCH_ASSOC);
            if ($row && !empty($row['content_base64'])) {
                header('Content-Type: ' . ($row['mime_type'] ?: 'application/octet-stream'));
                header('Cache-Control: private, max-age=86400');
                echo base64_decode($row['content_base64']);
                return;
            }
        } catch (\Throwable $e) {
            error_log('Proof stream failed: ' . $e->getMessage());
        }
    }

    http_response_code(404);
    echo 'Payment proof not found.';
});

// Dispatch request
$router->dispatch();
