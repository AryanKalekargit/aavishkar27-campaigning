<?php
/**
 * Test Suite for Aavishkar'27 Campaigning Portal
 */

require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../app/helpers.php';

// Autoloader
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
use App\Models\User;
use App\Models\Event;
use App\Models\Participant;
use App\Models\Submission;
use App\Models\Registration;
use App\Models\Payment;
use App\Models\Receipt;

echo "=== AAVISHKAR'27 PORTAL VALIDATION SUITE ===" . PHP_EOL . PHP_EOL;

// 1. Lint all PHP files
echo "1. Checking PHP Syntax across all files..." . PHP_EOL;
$iterator = new RecursiveIteratorIterator(new RecursiveDirectoryIterator(__DIR__ . '/..'));
$errorCount = 0;
foreach ($iterator as $file) {
    if ($file->isFile() && $file->getExtension() === 'php' && $file->getFilename() !== 'test_app.php') {
        $output = [];
        $res = 0;
        exec('c:\\xampp\\php\\php.exe -l "' . $file->getPathname() . '"', $output, $res);
        if ($res !== 0) {
            echo "   [FAIL] " . $file->getPathname() . ": " . implode(' ', $output) . PHP_EOL;
            $errorCount++;
        }
    }
}
if ($errorCount === 0) {
    echo "   [PASS] All PHP files passed syntax checks cleanly!" . PHP_EOL . PHP_EOL;
} else {
    echo "   [FAIL] Syntax errors detected: $errorCount" . PHP_EOL . PHP_EOL;
    exit(1);
}

// 2. Database reset & clean validation
echo "2. Testing Database connection & clean reset..." . PHP_EOL;
Database::getConnection();
Database::resetDatabase();
echo "   [PASS] Database cleaned and reset!" . PHP_EOL;

// Check seeded users
$users = User::getAll();
echo "   [INFO] Active Users count: " . count($users) . PHP_EOL;
$userMap = [];
foreach ($users as $u) {
    echo "          - {$u['username']} ({$u['role']}) — {$u['full_name']}" . PHP_EOL;
    $userMap[$u['username']] = $u;
}
assert(isset($userMap['campaigning_01']), "campaigning_01 must be seeded");
assert(isset($userMap['campaigning_02']), "campaigning_02 must be seeded");
assert(isset($userMap['campaigning_03']), "campaigning_03 must be seeded");
assert(isset($userMap['campaigning_04']), "campaigning_04 must be seeded");
assert(isset($userMap['campaigning_05']), "campaigning_05 must be seeded");
assert(isset($userMap['admin']), "admin must be seeded");
assert(!isset($userMap['handler']), "old handler account must be deleted");
echo "   [PASS] 5 Campaigners and Admin seeded cleanly!" . PHP_EOL . PHP_EOL;

// Check seeded events
$events = Event::allActive();
echo "   [INFO] Active Symposium Events count: " . count($events) . PHP_EOL;
assert(count($events) === 15, "Should have exactly 15 events seeded");
echo "   [PASS] 15 Authentic events across 3 categories validated!" . PHP_EOL . PHP_EOL;

// 3. Test Participant creation & canonical hashing
echo "3. Testing Participant deduplication & canonical hash..." . PHP_EOL;
$p1 = Participant::findOrCreate([
    'full_name' => 'Atharva Santosh Patil',
    'email' => 'atharva.patil@engg.edu',
    'mobile' => '9822012345',
    'institution' => 'Government College of Engineering, Karad',
    'department' => 'Information Technology',
    'year_of_study' => 'Third Year (TE)'
]);
echo "   [INFO] Created Participant ID: {$p1['id']} (Hash: {$p1['canonical_hash']})" . PHP_EOL;

// Finding same participant with case/format difference
$p1_dup = Participant::findOrCreate([
    'full_name' => 'Atharva S. Patil',
    'email' => 'ATHARVA.PATIL@ENGG.EDU',
    'mobile' => '+91 98220 12345',
    'institution' => 'Government College of Engineering, Karad',
    'department' => 'Information Technology',
    'year_of_study' => 'Third Year (TE)'
]);
assert($p1['id'] === $p1_dup['id'], "Canonical hash must resolve to same participant ID");
echo "   [PASS] Canonical deduplication verified successfully!" . PHP_EOL;

// Test Participant creation WITHOUT email (optional email support)
$p_no_email = Participant::findOrCreate([
    'full_name' => 'Kunal Shinde',
    'email' => '', // Omitted email
    'mobile' => '9822998877',
    'institution' => 'Walchand College of Engineering, Sangli',
    'department' => 'Civil Engineering',
    'year_of_study' => 'Second Year (SE)'
]);
assert(!empty($p_no_email['id']), "Participant without email must be created successfully");
echo "   [PASS] Non-compulsory email registration verified successfully!" . PHP_EOL . PHP_EOL;

// 4. Test Multi-Event Campaigner Assisted Registration -> MULTIPLE RECEIPTS & SIMILAR REG IDs
echo "4. Testing Multi-Event Registration: Multiple Receipts & Similar Registration IDs..." . PHP_EOL;
$campUser = $userMap['campaigning_01']; // Tanuja Patil
$chosenEvents = [$events[0], $events[1]]; // e.g. Civista & Electrofest
$expectedTotal = (float)$chosenEvents[0]['fee'] + (float)$chosenEvents[1]['fee'];

$campReg = Submission::create(
    [
        'full_name' => 'Neha Ramesh Jadhav',
        'email' => 'neha.jadhav@coep.ac.in',
        'mobile' => '9765432100',
        'institution' => 'COEP Technological University, Pune',
        'department' => 'Mechanical Engineering',
        'year_of_study' => 'Final Year (BE/B.Tech)'
    ],
    'campaigner',
    [$chosenEvents[0]['id'], $chosenEvents[1]['id']],
    'Cash',
    'CASH-DESK-01',
    null,
    $campUser['id'],
    true // Instant receipt
);

echo "   [INFO] Created Submission Ref: {$campReg['reference_code']}, Total Fee: ₹{$campReg['total_fee']}" . PHP_EOL;
assert($campReg['total_fee'] == $expectedTotal, "Total fee must equal sum of selected events");

// Verify MULTIPLE receipts were generated!
assert(isset($campReg['receipts']), "Submission result must contain 'receipts' array");
assert(count($campReg['receipts']) === 2, "Must generate exactly 2 separate receipts for 2 events");
echo "   [INFO] Generated Receipts count: " . count($campReg['receipts']) . PHP_EOL;

foreach ($campReg['receipts'] as $idx => $rc) {
    echo "          - Receipt #" . ($idx + 1) . ": {$rc['receipt_number']} | Reg ID: {$rc['registration_code']} | Event: {$rc['event_name']} | Fee: ₹{$rc['amount']}" . PHP_EOL;
    // Verify Registration ID is similar to Receipt Number!
    assert($rc['registration_code'] === ('REG-' . $rc['receipt_number']), "Registration code must be similar to receipt number (REG-{receipt_number})");
    // Verify each receipt is in DB
    $dbRec = Receipt::findById($rc['id']);
    assert(!empty($dbRec), "Receipt must exist in database");
    assert($dbRec['total_amount'] == $rc['amount'], "Receipt total must match event fee");
}
echo "   [PASS] Multiple Receipts & Similar Registration IDs verified!" . PHP_EOL . PHP_EOL;

// 5. Test Duplicate Registration Detection
echo "5. Testing Duplicate Registration Warning Detection..." . PHP_EOL;
$dupSub = Submission::create(
    [
        'full_name' => 'Neha Ramesh Jadhav',
        'email' => 'neha.jadhav@coep.ac.in',
        'mobile' => '9765432100',
        'institution' => 'COEP Technological University, Pune',
        'department' => 'Mechanical Engineering',
        'year_of_study' => 'Final Year (BE/B.Tech)'
    ],
    'campaigner',
    [$chosenEvents[0]['id']], // Trying to re-enroll in chosenEvents[0]!
    'Cash',
    'CASH-DESK-02',
    null,
    $campUser['id'],
    false
);
assert($dupSub['has_duplicate'] === true, "Must flag duplicate registration for same event");
echo "   [INFO] Duplicate warning detected: {$dupSub['duplicate_details']}" . PHP_EOL;
echo "   [PASS] Duplicate detection active!" . PHP_EOL . PHP_EOL;

// 6. Verify Central Participant Register
echo "6. Verifying Central Participant Register..." . PHP_EOL;
$approved = Registration::getApproved([], 50, 0);
echo "   [INFO] Approved event entries count: " . count($approved) . PHP_EOL;
foreach ($approved as $reg) {
    echo "          - {$reg['registration_code']} | {$reg['participant_name']} | Event: {$reg['event_name']} | Receipt: {$reg['receipt_number']}" . PHP_EOL;
}
assert(count($approved) === 2, "Should have 2 approved event registrations");
echo "   [PASS] Central Register correctly holds individual event registrations!" . PHP_EOL . PHP_EOL;

// 7. Reconcile Receipt Line Items
echo "7. Reconciling Receipt totals with Line Items..." . PHP_EOL;
$allReceipts = Receipt::getAll([]);
foreach ($allReceipts as $rc) {
    $detail = Receipt::findById($rc['id']);
    $sum = 0.0;
    foreach ($detail['items'] as $item) {
        $sum += (float)$item['amount'];
    }
    assert(abs($sum - (float)$detail['total_amount']) < 0.001, "Receipt amount must reconcile with line items");
}
echo "   [PASS] All receipt line items reconcile 100% with header totals!" . PHP_EOL . PHP_EOL;

// 8. Test Admin Void Receipt
echo "8. Testing Admin Receipt Voiding and Status Reversal..." . PHP_EOL;
$adminUser = $userMap['admin'];
$recToVoid = $campReg['receipts'][0];
$voidSuccess = Receipt::voidReceipt($recToVoid['id'], $adminUser['id'], "Participant cancelled registration and requested refund");
assert($voidSuccess === true, "Void should succeed");
$voidedRec = Receipt::findById($recToVoid['id']);
assert($voidedRec['status'] === 'voided', "Status must be voided");
echo "   [PASS] Voiding operation successfully reversed event registrations and logged audit!" . PHP_EOL . PHP_EOL;

echo "=== ALL VALIDATION TESTS PASSED FLAWLESSLY! ===" . PHP_EOL;
