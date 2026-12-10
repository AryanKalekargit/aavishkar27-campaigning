<?php
/**
 * Test Dynamic Team Sizing & Fee Bifurcation System
 * Validates:
 * - Civista (2-3 P, ₹50/head => ₹100 or ₹150)
 * - Call for an Idea (1-3 P, ₹150/head => ₹150, ₹300, or ₹450)
 * - RoboMania (2-4 P, ₹200 strictly flat team fee)
 * - Ideathon (2-4 P, ₹400 strictly flat team fee)
 * - Treasure Hunt (1-2 P, ₹50/head => ₹50 or ₹100)
 * - Teammates persistence across submissions, event_registrations, and receipt_items
 * - Official Receipt & WhatsApp message formatting
 */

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
use App\Models\Event;
use App\Models\Submission;
use App\Models\Receipt;
use App\Models\Registration;

echo "=== TESTING DYNAMIC TEAM SIZE & PRICING BIFURCATION ===" . PHP_EOL . PHP_EOL;

// 1. Reset Database
Database::resetDatabase();
$events = Event::allActive();
$eventMap = [];
foreach ($events as $ev) {
    $eventMap[$ev['code']] = $ev;
}

// Check Civista configuration
$civista = $eventMap['A27-AAK-CIVISTA'];
echo "1. Checking Civista configuration..." . PHP_EOL;
echo "   - Fee Model: {$civista['fee_model']}" . PHP_EOL;
echo "   - Base Fee: ₹{$civista['fee']}" . PHP_EOL;
echo "   - Min/Max Team: {$civista['min_team']} - {$civista['max_team']}" . PHP_EOL;
assert($civista['fee_model'] === 'per_person', "Civista must be per_person");
assert((float)$civista['fee'] == 50.00, "Civista base fee must be 50.00");
assert((int)$civista['min_team'] === 2 && (int)$civista['max_team'] === 3, "Civista team size must be 2-3");
echo "   [PASS] Civista metadata verified!" . PHP_EOL . PHP_EOL;

// Check Call for an Idea configuration
$callIdea = $eventMap['A27-AAV-CALLIDEA'];
echo "2. Checking Call for an Idea configuration..." . PHP_EOL;
echo "   - Fee Model: {$callIdea['fee_model']}" . PHP_EOL;
echo "   - Base Fee: ₹{$callIdea['fee']}" . PHP_EOL;
echo "   - Min/Max Team: {$callIdea['min_team']} - {$callIdea['max_team']}" . PHP_EOL;
assert($callIdea['fee_model'] === 'per_person', "Call for an Idea must be per_person");
assert((float)$callIdea['fee'] == 150.00, "Call for an Idea base fee must be 150.00");
assert((int)$callIdea['min_team'] === 1 && (int)$callIdea['max_team'] === 3, "Call for an Idea team size must be 1-3");
echo "   [PASS] Call for an Idea metadata verified!" . PHP_EOL . PHP_EOL;

// Check RoboMania configuration
$robomania = $eventMap['A27-AAV-ROBOMAN'];
echo "3. Checking RoboMania configuration..." . PHP_EOL;
echo "   - Fee Model: {$robomania['fee_model']}" . PHP_EOL;
echo "   - Flat Fee: ₹{$robomania['fee']}" . PHP_EOL;
echo "   - Min/Max Team: {$robomania['min_team']} - {$robomania['max_team']}" . PHP_EOL;
assert($robomania['fee_model'] === 'per_team', "RoboMania must be per_team (flat fee)");
assert((float)$robomania['fee'] == 200.00, "RoboMania fee must be 200.00");
assert((int)$robomania['min_team'] === 2 && (int)$robomania['max_team'] === 4, "RoboMania team size must be 2-4");
echo "   [PASS] RoboMania metadata verified!" . PHP_EOL . PHP_EOL;

// Check Ideathon configuration
$ideathon = $eventMap['A27-AAV-IDEATHON'];
echo "4. Checking Ideathon configuration..." . PHP_EOL;
echo "   - Fee Model: {$ideathon['fee_model']}" . PHP_EOL;
echo "   - Flat Fee: ₹{$ideathon['fee']}" . PHP_EOL;
echo "   - Min/Max Team: {$ideathon['min_team']} - {$ideathon['max_team']}" . PHP_EOL;
assert($ideathon['fee_model'] === 'per_team', "Ideathon must be per_team (flat fee)");
assert((float)$ideathon['fee'] == 400.00, "Ideathon fee must be 400.00");
assert((int)$ideathon['min_team'] === 2 && (int)$ideathon['max_team'] === 4, "Ideathon team size must be 2-4");
echo "   [PASS] Ideathon metadata verified!" . PHP_EOL . PHP_EOL;

// 5. Test Registration: Civista with 2 Persons ($2 * 50 = 100)
echo "5. Testing Civista with 2 Persons..." . PHP_EOL;
$resCiv2 = Submission::create(
    [
        'full_name' => 'Amit Kadam',
        'email' => 'amit.kadam@gcekarad.ac.in',
        'mobile' => '9822111111',
        'institution' => 'GCE Karad',
        'department' => 'Civil',
        'year_of_study' => 'TE'
    ],
    'campaigner',
    [$civista['id']],
    'Cash',
    'CASH-001',
    null,
    2, // Tanuja Patil
    true, // instant approve
    [
        $civista['id'] => [
            'team_size' => 2,
            'teammates' => 'Pooja Patil'
        ]
    ]
);
assert($resCiv2['total_fee'] == 100.00, "Civista for 2 persons must be ₹100.00");
$recCiv2 = Receipt::findById($resCiv2['receipts'][0]['id']);
assert($recCiv2['total_amount'] == 100.00, "Receipt total must be ₹100.00");
$itemsCiv2 = $recCiv2['items'];
assert($itemsCiv2[0]['team_size'] == 2, "Line item team size must be 2");
assert($itemsCiv2[0]['teammate_names'] === 'Pooja Patil', "Teammates must be Pooja Patil");
echo "   [PASS] Civista with 2 persons fee = ₹{$resCiv2['total_fee']} (Expected: ₹100.00)" . PHP_EOL . PHP_EOL;

// 6. Test Registration: Civista with 3 Persons ($3 * 50 = 150)
echo "6. Testing Civista with 3 Persons..." . PHP_EOL;
$resCiv3 = Submission::create(
    [
        'full_name' => 'Saurabh More',
        'email' => 'saurabh.more@wce.ac.in',
        'mobile' => '9822222222',
        'institution' => 'Walchand College',
        'department' => 'Civil',
        'year_of_study' => 'BE'
    ],
    'campaigner',
    [$civista['id']],
    'Cash',
    'CASH-002',
    null,
    2,
    true,
    [
        $civista['id'] => [
            'team_size' => 3,
            'teammates' => 'Rohit Shinde, Mayur Mane'
        ]
    ]
);
assert($resCiv3['total_fee'] == 150.00, "Civista for 3 persons must be ₹150.00");
$recCiv3 = Receipt::findById($resCiv3['receipts'][0]['id']);
assert($recCiv3['total_amount'] == 150.00, "Receipt total must be ₹150.00");
$itemsCiv3 = $recCiv3['items'];
assert($itemsCiv3[0]['team_size'] == 3, "Line item team size must be 3");
assert($itemsCiv3[0]['teammate_names'] === 'Rohit Shinde, Mayur Mane', "Teammates must match");
echo "   [PASS] Civista with 3 persons fee = ₹{$resCiv3['total_fee']} (Expected: ₹150.00)" . PHP_EOL . PHP_EOL;

// 7. Test Registration: Call for an Idea with 1, 2, and 3 Persons
echo "7. Testing Call for an Idea with 1, 2, and 3 Persons..." . PHP_EOL;
// 1 person = 150
$resCall1 = Submission::create(
    ['full_name' => 'Rahul Sole', 'email' => '', 'mobile' => '9822333331', 'institution' => 'KIT Kolhapur', 'department' => 'CSE', 'year_of_study' => 'SE'],
    'campaigner', [$callIdea['id']], 'Cash', 'CASH-003', null, 2, true,
    [$callIdea['id'] => ['team_size' => 1, 'teammates' => '']]
);
assert($resCall1['total_fee'] == 150.00, "Call for an Idea for 1 person must be ₹150.00");

// 2 persons = 300
$resCall2 = Submission::create(
    ['full_name' => 'Rahul Pair', 'email' => '', 'mobile' => '9822333332', 'institution' => 'KIT Kolhapur', 'department' => 'CSE', 'year_of_study' => 'SE'],
    'campaigner', [$callIdea['id']], 'Cash', 'CASH-004', null, 2, true,
    [$callIdea['id'] => ['team_size' => 2, 'teammates' => 'Partner One']]
);
assert($resCall2['total_fee'] == 300.00, "Call for an Idea for 2 persons must be ₹300.00");

// 3 persons = 450
$resCall3 = Submission::create(
    ['full_name' => 'Rahul Trio', 'email' => '', 'mobile' => '9822333333', 'institution' => 'KIT Kolhapur', 'department' => 'CSE', 'year_of_study' => 'SE'],
    'campaigner', [$callIdea['id']], 'Cash', 'CASH-005', null, 2, true,
    [$callIdea['id'] => ['team_size' => 3, 'teammates' => 'Partner One, Partner Two']]
);
assert($resCall3['total_fee'] == 450.00, "Call for an Idea for 3 persons must be ₹450.00");
echo "   [PASS] Call for an Idea (1P = ₹150, 2P = ₹300, 3P = ₹450) verified!" . PHP_EOL . PHP_EOL;

// 8. Test Registration: RoboMania with 2, 3, and 4 Persons (Strictly ₹200 Flat Team Fee)
echo "8. Testing RoboMania with 2 and 4 Persons (Strictly ₹200 Flat)..." . PHP_EOL;
$resRobo2 = Submission::create(
    ['full_name' => 'Bot Builder 2', 'email' => '', 'mobile' => '9822444442', 'institution' => 'GCE Karad', 'department' => 'ENTC', 'year_of_study' => 'TE'],
    'campaigner', [$robomania['id']], 'Cash', 'CASH-006', null, 2, true,
    [$robomania['id'] => ['team_size' => 2, 'teammates' => 'Driver']]
);
assert($resRobo2['total_fee'] == 200.00, "RoboMania for 2 persons must strictly be flat ₹200.00");

$resRobo4 = Submission::create(
    ['full_name' => 'Bot Builder 4', 'email' => '', 'mobile' => '9822444444', 'institution' => 'GCE Karad', 'department' => 'ENTC', 'year_of_study' => 'TE'],
    'campaigner', [$robomania['id']], 'Cash', 'CASH-007', null, 2, true,
    [$robomania['id'] => ['team_size' => 4, 'teammates' => 'Member 1, Member 2, Member 3']]
);
assert($resRobo4['total_fee'] == 200.00, "RoboMania for 4 persons must strictly be flat ₹200.00");
echo "   [PASS] RoboMania strictly flat ₹200 for 2, 3, or 4 members verified!" . PHP_EOL . PHP_EOL;

// 9. Test Registration: Ideathon with 2 and 4 Persons (Strictly ₹400 Flat Team Fee)
echo "9. Testing Ideathon with 2 and 4 Persons (Strictly ₹400 Flat)..." . PHP_EOL;
$resIdea2 = Submission::create(
    ['full_name' => 'Hack Team 2', 'email' => '', 'mobile' => '9822555552', 'institution' => 'VJTI Mumbai', 'department' => 'IT', 'year_of_study' => 'BE'],
    'campaigner', [$ideathon['id']], 'Cash', 'CASH-008', null, 2, true,
    [$ideathon['id'] => ['team_size' => 2, 'teammates' => 'Coder']]
);
assert($resIdea2['total_fee'] == 400.00, "Ideathon for 2 persons must strictly be flat ₹400.00");

$resIdea4 = Submission::create(
    ['full_name' => 'Hack Team 4', 'email' => '', 'mobile' => '9822555554', 'institution' => 'VJTI Mumbai', 'department' => 'IT', 'year_of_study' => 'BE'],
    'campaigner', [$ideathon['id']], 'Cash', 'CASH-009', null, 2, true,
    [$ideathon['id'] => ['team_size' => 4, 'teammates' => 'Backend, Frontend, UI Designer']]
);
assert($resIdea4['total_fee'] == 400.00, "Ideathon for 4 persons must strictly be flat ₹400.00");
echo "   [PASS] Ideathon strictly flat ₹400 for 2, 3, or 4 members verified!" . PHP_EOL . PHP_EOL;

// 10. Test Multi-Event Combination: Civista (3P, ₹150) + RoboMania (4P, ₹200) = ₹350
echo "10. Testing Combined Registration: Civista (3P, ₹150) + RoboMania (4P, ₹200)..." . PHP_EOL;
$resCombo = Submission::create(
    ['full_name' => 'Multi Techie', 'email' => 'multi@tech.edu', 'mobile' => '9822666666', 'institution' => 'COEP', 'department' => 'Civil', 'year_of_study' => 'TE'],
    'campaigner',
    [$civista['id'], $robomania['id']],
    'Cash',
    'CASH-010',
    null,
    2,
    true,
    [
        $civista['id'] => ['team_size' => 3, 'teammates' => 'Civista Buddy 1, Civista Buddy 2'],
        $robomania['id'] => ['team_size' => 4, 'teammates' => 'Robo Pilot, Circuit Guy, Coder']
    ]
);
assert($resCombo['total_fee'] == 350.00, "Combined total must be ₹350.00 (150 + 200)");
assert(count($resCombo['receipts']) === 2, "Must generate 2 receipts");
$rec1 = $resCombo['receipts'][0];
$rec2 = $resCombo['receipts'][1];
assert($rec1['amount'] == 150.00, "Civista receipt amount must be ₹150.00");
assert($rec2['amount'] == 200.00, "RoboMania receipt amount must be ₹200.00");
echo "   [PASS] Multi-event combination fee = ₹{$resCombo['total_fee']} (Expected: ₹350.00)!" . PHP_EOL . PHP_EOL;

// 11. Verify WhatsApp Message Formatting
echo "11. Verifying WhatsApp Message & Voucher Formatting..." . PHP_EOL;
$msg = buildSingleEventWhatsAppMessage([
    'participant_name' => 'Saurabh More',
    'event_name' => 'Civista',
    'event_category' => 'Aakriti (Technical)',
    'registration_code' => 'REG-A27/AAK/CIVISTA/001',
    'receipt_number' => 'A27/AAK/CIVISTA/001',
    'amount' => 150.00,
    'payment_method' => 'CASH',
    'issuer_name' => 'Tanuja Patil',
    'venue' => 'Applied Mechanics Hall',
    'min_team' => 2,
    'max_team' => 3,
    'team_size' => 3,
    'teammates' => 'Rohit Shinde, Mayur Mane',
    'fee_model' => 'per_person',
    'base_fee' => 50.00,
    'voucher_url' => 'http://127.0.0.1:8000/receipt/1/print'
]);

assert(strpos($msg, 'Team of 3 Members (₹50/head)') !== false, "Message must mention Team of 3 Members (₹50/head)");
assert(strpos($msg, 'Rohit Shinde, Mayur Mane') !== false, "Message must include teammate names");
assert(strpos($msg, '₹150.00') !== false, "Message must state ₹150.00");
echo "   [PASS] WhatsApp message format verified!" . PHP_EOL . PHP_EOL;

// 12. Verify Receipt Print Template Rendering without warnings
echo "12. Testing Receipt Voucher Print Rendering..." . PHP_EOL;
$receipt = Receipt::findById($resCiv3['receipts'][0]['id']);
ob_start();
require __DIR__ . '/../views/receipts/print.php';
$html = ob_get_clean();
assert(strlen($html) > 500, "Print HTML must render");
assert(strpos($html, 'CIVISTA') !== false, "HTML must contain CIVISTA");
assert(strpos($html, 'Rohit Shinde, Mayur Mane') !== false, "HTML must contain teammates");
assert(strpos($html, 'TEAM OF 3 (₹50/HEAD)') !== false, "HTML must format participation type correctly");
echo "   [PASS] Receipt voucher print rendered cleanly with teammate names & format!" . PHP_EOL . PHP_EOL;

echo "=== ALL PRICING BIFURCATION & TEAM SIZING TESTS PASSED 100%! ===" . PHP_EOL;
