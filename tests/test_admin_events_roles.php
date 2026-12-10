<?php
/**
 * Verification Suite: Admin-Only Event & Role/Staff Governance
 * Validates add, edit, activate/deactivate, delete, and security constraints.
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

use App\Core\Auth;
use App\Models\Database;
use App\Models\Event;
use App\Models\Role;
use App\Models\User;

echo "=== ADMIN EVENTS, ROLES & STAFF GOVERNANCE TEST SUITE ===" . PHP_EOL . PHP_EOL;

$db = Database::getConnection();

// Clean up any leftover artifacts from partial runs
$db->exec("DELETE FROM users WHERE username = 'coord_test_user'");
$db->exec("DELETE FROM roles WHERE slug = 'desk_coordinator'");
$db->exec("DELETE FROM events WHERE code = 'A27-TMP-TEST99'");

// 1. Test Custom Role Creation, Status Toggle, Auth Blocking & Deletion
echo "1. Testing Role CRUD, Active/Inactive enforcement & Delete protection..." . PHP_EOL;
$roleId = Role::create([
    'name' => 'Desk Coordinator',
    'slug' => 'desk_coordinator',
    'base_portal' => 'campaigner',
    'description' => 'Handles registration desk operations.',
    'status' => 'active'
]);
$role = Role::findById($roleId);
assert($role && $role['slug'] === 'desk_coordinator' && $role['status'] === 'active', 'Custom role must be created active');

// Provision user with this custom role
$uid = User::create([
    'username' => 'coord_test_user',
    'password' => 'Pass@1234',
    'full_name' => 'Coordinator Tester',
    'email' => 'coord_test@gcekarad.ac.in',
    'role' => 'desk_coordinator',
    'phone' => '9822111222',
    'status' => 'active'
]);
assert($uid > 0, 'User with custom role must be created without SQLite CHECK failure');

// Cannot delete role while user is assigned
$blockedRoleDelete = false;
try {
    Role::delete($roleId);
} catch (Exception $e) {
    $blockedRoleDelete = true;
}
assert($blockedRoleDelete, 'Role with assigned user must be protected from deletion');

// Verify login works while role & user are active, mapping to base_portal = campaigner
@session_start();
assert(Auth::login('coord_test_user', 'Pass@1234') === true, 'Active custom role user must log in');
assert(Auth::role() === 'campaigner', 'Custom role user must resolve to base_portal campaigner');
Auth::logout();

// Deactivate role -> login must fail immediately!
Role::toggleStatus($roleId);
$toggledRole = Role::findById($roleId);
assert($toggledRole['status'] === 'inactive', 'Role status must toggle to inactive');
assert(Auth::login('coord_test_user', 'Pass@1234') === false, 'User on inactive role must be blocked from login');

// Reactivate role -> deactivate user -> login must fail!
Role::toggleStatus($roleId);
User::toggleStatus($uid);
assert(Auth::login('coord_test_user', 'Pass@1234') === false, 'Inactive user must be blocked from login');

// Edit user & reactivate -> login succeeds
User::update($uid, [
    'full_name' => 'Coordinator Updated',
    'email' => 'coord_test@gcekarad.ac.in',
    'role' => 'desk_coordinator',
    'status' => 'active',
    'password' => 'NewPass@123'
]);
assert(Auth::login('coord_test_user', 'NewPass@123') === true, 'Updated active user with new password must log in');
Auth::logout();

// Self-delete / last admin safeguards
$adminRow = $db->query("SELECT id FROM users WHERE username = 'admin'")->fetch();
$selfDeleteBlocked = false;
try {
    User::delete((int)$adminRow['id'], (int)$adminRow['id']);
} catch (Exception $e) {
    $selfDeleteBlocked = true;
}
assert($selfDeleteBlocked, 'Admin must not delete self');

// Delete unused custom user, then delete custom role
User::delete($uid, (int)$adminRow['id']);
assert(User::findById($uid) === null, 'Unused staff user must delete cleanly');
Role::delete($roleId);
assert(Role::findById($roleId) === null, 'Unassigned custom role must delete cleanly');
echo "   [PASS] Role & Staff CRUD, active/inactive auth guards, and delete safeguards passed!" . PHP_EOL . PHP_EOL;

// 2. Test Event Creation, Active/Inactive Toggle, Dependency Protection & Deletion
echo "2. Testing Event CRUD, Active/Inactive visibility & Delete protection..." . PHP_EOL;
$evId = Event::create([
    'code' => 'A27-TMP-TEST99',
    'name' => 'Quantum Hack Test',
    'category' => 'Aakriti (Technical)',
    'fee' => 120,
    'fee_model' => 'per_person',
    'min_team' => 1,
    'max_team' => 3,
    'venue' => 'CS Seminar Hall',
    'description' => 'Temporary admin verification event.',
    'rules' => 'Rules check.',
    'status' => 'active'
]);
$activeIds = array_column(Event::allActive(), 'id');
assert(in_array($evId, $activeIds, false), 'Active new event must appear in Event::allActive()');

// Toggle inactive -> must disappear from allActive()
Event::toggleStatus($evId);
$activeIdsAfter = array_column(Event::allActive(), 'id');
assert(!in_array($evId, $activeIdsAfter, false), 'Inactive event must be excluded from Event::allActive()');

// Toggle back active & edit
Event::toggleStatus($evId);
Event::update($evId, [
    'name' => 'Quantum Hack v2',
    'category' => 'Aakriti (Technical)',
    'fee' => 150,
    'fee_model' => 'per_team',
    'min_team' => 2,
    'max_team' => 4,
    'venue' => 'IT Auditorium',
    'description' => 'Updated event description.',
    'status' => 'active'
]);
$evUpdated = Event::findById($evId);
assert($evUpdated['name'] === 'Quantum Hack v2' && $evUpdated['fee_model'] === 'per_team', 'Event update must persist');

// Delete unused event cleanly
Event::delete($evId);
assert(Event::findById($evId) === null, 'Unused event must be permanently deleted');

// Verify an event with existing registrations cannot be deleted
$usedEv = $db->query("SELECT event_id FROM event_registrations LIMIT 1")->fetch();
if ($usedEv) {
    $blockedEvDelete = false;
    try {
        Event::delete((int)$usedEv['event_id']);
    } catch (Exception $e) {
        $blockedEvDelete = true;
    }
    assert($blockedEvDelete, 'Event with existing registrations must be protected from deletion');
}
echo "   [PASS] Event CRUD, active/inactive visibility, and delete protection passed!" . PHP_EOL . PHP_EOL;

echo "=== ALL ADMIN EVENTS, ROLES & STAFF GOVERNANCE TESTS PASSED 100%! ===" . PHP_EOL;
