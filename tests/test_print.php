<?php
require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../app/helpers.php';

spl_autoload_register(function ($class) {
    $prefix = 'App\\';
    $baseDir = __DIR__ . '/../app/';
    $len = strlen($prefix);
    if (strncmp($prefix, $class, $len) !== 0) return;
    $relativeClass = substr($class, $len);
    $file = $baseDir . str_replace('\\', '/', $relativeClass) . '.php';
    if (file_exists($file)) require $file;
});

use App\Models\Database;
use App\Models\Receipt;
use App\Models\Submission;
use App\Models\Event;
use App\Models\User;

Database::getConnection();

// Let's create a registration with TechTrail (Event ID 6) to test TechTrail venue and single-page receipt
$user = Database::getConnection()->query("SELECT id FROM users WHERE username = 'campaigning_01'")->fetch();
$event = Database::getConnection()->query("SELECT id, name, category, venue FROM events WHERE name = 'TechTrail'")->fetch();

echo "Event found: {$event['name']} | Category: {$event['category']} | Venue: {$event['venue']}\n";

$sub = Submission::create(
    [
        'full_name' => 'Aryan Kalekar',
        'email' => 'aryan.kalekar@gcek.ac.in',
        'mobile' => '9860171767',
        'institution' => 'Government College of Engineering, Karad',
        'department' => 'Master of Computer Applications',
        'year_of_study' => 'Second Year (SY)'
    ],
    'campaigner',
    [$event['id']],
    'UPI',
    'UPI-TEST-123456',
    null,
    $user['id'],
    true
);

$receipt = $sub['receipts'][0];
echo "Receipt generated: {$receipt['receipt_number']} | Reg ID: {$receipt['registration_code']}\n";

// Now test rendering the receipt print view
$fullReceipt = Receipt::findById($receipt['id']);
assert(!empty($fullReceipt), "Full receipt must exist");

ob_start();
$receipt = $fullReceipt;
require __DIR__ . '/../views/receipts/print.php';
$html = ob_get_clean();

echo "Rendered HTML length: " . strlen($html) . " bytes\n";

if (strpos($html, 'Warning') !== false) {
    echo "[FAIL] Warnings found in rendered HTML!\n";
    echo substr($html, 0, 1000) . "\n";
    exit(1);
} else {
    echo "[PASS] ZERO PHP Warnings in rendered HTML!\n";
}

if (strpos($html, 'MCA Dept Lab') !== false || strpos($html, 'MCA DEPT LAB') !== false) {
    echo "[PASS] Venue correctly displays 'MCA DEPT LAB'!\n";
} else {
    echo "[FAIL] Venue did not display 'MCA DEPT LAB'!\n";
    exit(1);
}

if (strpos($html, 'rc-header-watermark-img') !== false) {
    echo "[PASS] Top-right Aavishkar logo watermark present!\n";
} else {
    echo "[FAIL] Top-right watermark missing!\n";
    exit(1);
}

if (strpos($html, 'aavishkar27.vercel.png') !== false) {
    echo "[PASS] Authentic Vercel QR code present!\n";
} else {
    echo "[FAIL] QR code image missing!\n";
    exit(1);
}

echo "\nALL RECEIPT PRINT CHECKS PASSED PERFECTLY!\n";
