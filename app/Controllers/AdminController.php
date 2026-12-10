<?php
namespace App\Controllers;

use App\Core\Auth;
use App\Core\Audit;
use App\Core\CSRF;
use App\Core\Request;
use App\Core\Response;
use App\Models\Database;
use App\Models\Event;
use App\Models\Payment;
use App\Models\Receipt;
use App\Models\Registration;
use App\Models\Role;
use App\Models\User;
use Exception;

class AdminController {
    public function __construct() {
        Auth::requireRole('admin');
    }

    private function guardAdminPost(string $redirectPath): bool {
        if (Auth::role() !== 'admin') {
            Response::redirect(url('unauthorized'));
            return false;
        }
        if (!CSRF::validate()) {
            flash('danger', 'Security validation failed (invalid CSRF token). Please refresh and try again.');
            Response::redirect(url($redirectPath));
            return false;
        }
        return true;
    }

    public function dashboard(): void {
        $stats = Registration::getStats();
        $db = Database::getConnection();

        // Recent audit events
        $recentAudits = $db->query("
            SELECT a.*, u.full_name as user_name, u.role as user_role
            FROM audit_logs a
            LEFT JOIN users u ON a.user_id = u.id
            ORDER BY a.id DESC LIMIT 8
        ")->fetchAll();

        // Recent payments
        $recentPayments = Payment::getAll([]);
        $recentPayments = array_slice($recentPayments, 0, 8);

        Response::render('admin/dashboard', [
            'title' => 'Administrative Command Centre',
            'stats' => $stats,
            'recentAudits' => $recentAudits,
            'recentPayments' => $recentPayments
        ], 'layouts/portal');
    }

    public function events(): void {
        $events = Event::allWithStats();

        Response::render('admin/events', [
            'title' => 'Symposium Events Management',
            'events' => $events
        ], 'layouts/portal');
    }

    public function createEvent(): void {
        if (!$this->guardAdminPost('admin/events')) {
            return;
        }

        $code = strtoupper(trim((string)Request::post('code')));
        $name = trim((string)Request::post('name'));
        $category = trim((string)Request::post('category'));
        if ($category === '__custom__') {
            $category = trim((string)Request::post('custom_category'));
        }
        $fee = (float)Request::post('fee', 0);
        $feeModel = Request::post('fee_model', 'per_team');
        $description = trim((string)Request::post('description'));
        $rules = trim((string)Request::post('rules'));
        $minTeam = max(1, (int)Request::post('min_team', 1));
        $maxTeam = max($minTeam, (int)Request::post('max_team', $minTeam));
        $venue = trim((string)Request::post('venue'));
        $status = Request::post('status', 'active') === 'inactive' ? 'inactive' : 'active';

        if (empty($code) || empty($name) || empty($category) || empty($description) || $fee < 0) {
            flash('danger', 'Please provide valid event code, title, category, description, and non-negative fee.');
            Response::redirect(url('admin/events'));
            return;
        }

        try {
            $eventId = Event::create([
                'code' => $code,
                'name' => $name,
                'category' => $category,
                'fee' => $fee,
                'fee_model' => $feeModel,
                'description' => $description,
                'rules' => $rules,
                'min_team' => $minTeam,
                'max_team' => $maxTeam,
                'venue' => $venue,
                'status' => $status
            ]);

            Audit::log('EVENT_CREATED', 'events', (string)$eventId, "Created event $name ($code) | Fee: ₹$fee ($feeModel) | Status: $status");
            flash('success', "Event '$name' ($code) created successfully.");
            Response::redirect(url('admin/events'));
        } catch (Exception $e) {
            flash('danger', 'Failed to create event: ' . $e->getMessage());
            Response::redirect(url('admin/events'));
        }
    }

    public function eventDetail(int $id): void {
        $event = Event::findById($id);
        if (!$event) {
            flash('danger', 'Event not found.');
            Response::redirect(url('admin/events'));
            return;
        }

        $db = Database::getConnection();
        $stmt = $db->prepare("
            SELECT COUNT(*) as total_registrations,
                   COALESCE(SUM(fee_snapshot), 0) as total_revenue
            FROM event_registrations
            WHERE event_id = ? AND status = 'approved'
        ");
        $stmt->execute([$id]);
        $eventStats = $stmt->fetch();
        $dependencyCount = Event::getDependencyCount($id);

        Response::render('admin/event_edit', [
            'title' => 'Configure Event — ' . $event['name'],
            'event' => $event,
            'stats' => $eventStats,
            'dependencyCount' => $dependencyCount
        ], 'layouts/portal');
    }

    public function updateEvent(int $id): void {
        if (!$this->guardAdminPost('admin/events/' . $id)) {
            return;
        }

        $name = trim((string)Request::post('name'));
        $category = trim((string)Request::post('category'));
        if ($category === '__custom__') {
            $category = trim((string)Request::post('custom_category'));
        }
        $fee = (float)Request::post('fee', 0);
        $feeModel = Request::post('fee_model', 'per_team');
        $description = trim((string)Request::post('description'));
        $rules = trim((string)Request::post('rules'));
        $minTeam = max(1, (int)Request::post('min_team', 1));
        $maxTeam = max($minTeam, (int)Request::post('max_team', $minTeam));
        $venue = trim((string)Request::post('venue'));
        $status = Request::post('status', 'active') === 'inactive' ? 'inactive' : 'active';

        try {
            Event::update($id, [
                'name' => $name,
                'category' => $category,
                'fee' => $fee,
                'fee_model' => $feeModel,
                'description' => $description,
                'rules' => $rules,
                'min_team' => $minTeam,
                'max_team' => $maxTeam,
                'venue' => $venue,
                'status' => $status
            ]);

            Audit::log('EVENT_UPDATED', 'events', (string)$id, "Updated event $name (Fee: ₹$fee [$feeModel], Status: $status)");
            flash('success', "Event configuration updated successfully.");
            Response::redirect(url('admin/events/' . $id));
        } catch (Exception $e) {
            flash('danger', 'Failed to update event: ' . $e->getMessage());
            Response::redirect(url('admin/events/' . $id));
        }
    }

    public function toggleEventStatus(int $id): void {
        $redirectTarget = Request::post('redirect_to') === 'detail' ? ('admin/events/' . $id) : 'admin/events';
        if (!$this->guardAdminPost($redirectTarget)) {
            return;
        }

        $updated = Event::toggleStatus($id);
        if (!$updated) {
            flash('danger', 'Event not found.');
            Response::redirect(url('admin/events'));
            return;
        }

        Audit::log('EVENT_STATUS_TOGGLED', 'events', (string)$id, "Changed event '{$updated['name']}' status to {$updated['status']}");
        $label = $updated['status'] === 'active' ? 'activated (live for registration)' : 'deactivated (hidden from new registrations)';
        flash('success', "Event '{$updated['name']}' has been $label.");
        Response::redirect(url($redirectTarget));
    }

    public function deleteEvent(int $id): void {
        if (!$this->guardAdminPost('admin/events')) {
            return;
        }

        try {
            $deleted = Event::delete($id);
            Audit::log('EVENT_DELETED', 'events', (string)$id, "Permanently deleted event '{$deleted['name']}' ({$deleted['code']})");
            flash('success', "Event '{$deleted['name']}' ({$deleted['code']}) permanently deleted.");
        } catch (Exception $e) {
            flash('danger', $e->getMessage());
        }
        Response::redirect(url('admin/events'));
    }

    public function fees(): void {
        $events = Event::all();

        Response::render('admin/fees', [
            'title' => 'Fee Configuration & Policy',
            'events' => $events
        ], 'layouts/portal');
    }

    public function roles(): void {
        $this->renderUsersAndRoles('roles');
    }

    public function users(): void {
        $tab = Request::get('tab', 'roles') === 'staff' ? 'staff' : 'roles';
        $this->renderUsersAndRoles($tab);
    }

    private function renderUsersAndRoles(string $activeTab = 'roles'): void {
        $roles = Role::all();
        $activeRoles = Role::allActive();
        $users = User::getAllWithDetails();

        Response::render('admin/users', [
            'title' => 'Roles & Staff Access Governance',
            'roles' => $roles,
            'activeRoles' => $activeRoles,
            'users' => $users,
            'activeTab' => $activeTab
        ], 'layouts/portal');
    }

    public function createRole(): void {
        if (!$this->guardAdminPost('admin/users?tab=roles')) {
            return;
        }

        try {
            $roleId = Role::create([
                'name' => Request::post('name'),
                'slug' => Request::post('slug'),
                'base_portal' => Request::post('base_portal', 'campaigner'),
                'description' => Request::post('description', ''),
                'status' => Request::post('status', 'active')
            ]);
            $role = Role::findById($roleId);
            Audit::log('ROLE_CREATED', 'roles', (string)$roleId, "Created role '{$role['name']}' ({$role['slug']}) on {$role['base_portal']} tier [{$role['status']}]");
            flash('success', "Role '{$role['name']}' ({$role['slug']}) created successfully.");
        } catch (Exception $e) {
            flash('danger', 'Failed to create role: ' . $e->getMessage());
        }
        Response::redirect(url('admin/users?tab=roles'));
    }

    public function updateRole(int $id): void {
        if (!$this->guardAdminPost('admin/users?tab=roles')) {
            return;
        }

        try {
            Role::update($id, [
                'name' => Request::post('name'),
                'base_portal' => Request::post('base_portal', 'campaigner'),
                'description' => Request::post('description', ''),
                'status' => Request::post('status', 'active')
            ]);
            $role = Role::findById($id);
            Audit::log('ROLE_UPDATED', 'roles', (string)$id, "Updated role '{$role['name']}' ({$role['slug']}) -> tier: {$role['base_portal']}, status: {$role['status']}");
            flash('success', "Role '{$role['name']}' updated successfully.");
        } catch (Exception $e) {
            flash('danger', 'Failed to update role: ' . $e->getMessage());
        }
        Response::redirect(url('admin/users?tab=roles'));
    }

    public function toggleRoleStatus(int $id): void {
        if (!$this->guardAdminPost('admin/users?tab=roles')) {
            return;
        }

        try {
            $role = Role::toggleStatus($id);
            Audit::log('ROLE_STATUS_TOGGLED', 'roles', (string)$id, "Changed role '{$role['name']}' ({$role['slug']}) status to {$role['status']}");
            $stateText = $role['status'] === 'active'
                ? 'activated (staff on this role can sign in)'
                : 'deactivated (staff on this role are blocked from signing in)';
            flash('success', "Role '{$role['name']}' $stateText.");
        } catch (Exception $e) {
            flash('danger', $e->getMessage());
        }
        Response::redirect(url('admin/users?tab=roles'));
    }

    public function deleteRole(int $id): void {
        if (!$this->guardAdminPost('admin/users?tab=roles')) {
            return;
        }

        try {
            $deleted = Role::delete($id);
            Audit::log('ROLE_DELETED', 'roles', (string)$id, "Deleted role '{$deleted['name']}' ({$deleted['slug']})");
            flash('success', "Role '{$deleted['name']}' ({$deleted['slug']}) permanently deleted.");
        } catch (Exception $e) {
            flash('danger', $e->getMessage());
        }
        Response::redirect(url('admin/users?tab=roles'));
    }

    public function createUser(): void {
        if (!$this->guardAdminPost('admin/users?tab=staff')) {
            return;
        }

        try {
            $userId = User::create([
                'username' => Request::post('username'),
                'password' => Request::post('password'),
                'full_name' => Request::post('full_name'),
                'email' => Request::post('email'),
                'role' => Request::post('role'),
                'phone' => Request::post('phone'),
                'status' => Request::post('status', 'active')
            ]);

            $created = User::findById($userId);
            Audit::log('USER_CREATED', 'users', (string)$userId, "Created user @{$created['username']} with role {$created['role']} ({$created['status']})");
            flash('success', "Staff account '@{$created['username']}' ({$created['role']}) created successfully.");
        } catch (Exception $e) {
            flash('danger', 'Failed to create staff account: ' . $e->getMessage());
        }
        Response::redirect(url('admin/users?tab=staff'));
    }

    public function updateUser(int $id): void {
        if (!$this->guardAdminPost('admin/users?tab=staff')) {
            return;
        }

        try {
            $status = Request::post('status', 'active');
            if ($id === Auth::id() && $status !== 'active') {
                throw new Exception('You cannot deactivate your own active administrator session.');
            }
            User::update($id, [
                'full_name' => Request::post('full_name'),
                'email' => Request::post('email'),
                'phone' => Request::post('phone'),
                'role' => Request::post('role'),
                'status' => $status,
                'password' => Request::post('password', '')
            ]);
            $updated = User::findById($id);
            Audit::log('USER_UPDATED', 'users', (string)$id, "Updated @{$updated['username']} -> role: {$updated['role']}, status: {$updated['status']}");
            flash('success', "Staff account '@{$updated['username']}' updated successfully.");
        } catch (Exception $e) {
            flash('danger', 'Failed to update staff account: ' . $e->getMessage());
        }
        Response::redirect(url('admin/users?tab=staff'));
    }

    public function toggleUserStatus(int $id): void {
        if (!$this->guardAdminPost('admin/users?tab=staff')) {
            return;
        }

        if ($id === Auth::id()) {
            flash('danger', 'You cannot deactivate your own administrator account.');
            Response::redirect(url('admin/users?tab=staff'));
            return;
        }

        try {
            $user = User::toggleStatus($id);
            Audit::log('USER_STATUS_TOGGLED', 'users', (string)$id, "Changed user @{$user['username']} status to {$user['status']}");
            flash('success', "Account '@{$user['username']}' is now {$user['status']}.");
        } catch (Exception $e) {
            flash('danger', $e->getMessage());
        }
        Response::redirect(url('admin/users?tab=staff'));
    }

    public function deleteUser(int $id): void {
        if (!$this->guardAdminPost('admin/users?tab=staff')) {
            return;
        }

        try {
            $deleted = User::delete($id, (int)Auth::id());
            Audit::log('USER_DELETED', 'users', (string)$id, "Deleted staff account '@{$deleted['username']}' ({$deleted['role']})");
            flash('success', "Staff account '@{$deleted['username']}' permanently deleted.");
        } catch (Exception $e) {
            flash('danger', $e->getMessage());
        }
        Response::redirect(url('admin/users?tab=staff'));
    }

    public function registrations(): void {
        $filters = [
            'search' => Request::get('search'),
            'event_id' => Request::get('event_id'),
            'route' => Request::get('route'),
            'institution' => Request::get('institution'),
            'department' => Request::get('department'),
            'status' => Request::get('status', 'approved'),
            'sort' => Request::get('sort', 'date_desc')
        ];

        $page = max(1, (int)Request::get('p', 1));
        $limit = 50;
        $offset = ($page - 1) * $limit;

        $registrations = Registration::getApproved($filters, $limit, $offset);
        $totalCount = Registration::countApproved($filters);
        $totalPages = ceil($totalCount / $limit);
        $events = Event::all();

        Response::render('admin/registrations', [
            'title' => 'Central Participant Register — Master Admin View',
            'registrations' => $registrations,
            'events' => $events,
            'filters' => $filters,
            'page' => $page,
            'totalPages' => $totalPages,
            'totalCount' => $totalCount
        ], 'layouts/portal');
    }

    public function payments(): void {
        $filters = [
            'status' => Request::get('status'),
            'payment_method' => Request::get('payment_method'),
            'search' => Request::get('search')
        ];

        $payments = Payment::getAll($filters);

        Response::render('admin/payments', [
            'title' => 'Payment Reconciliation Ledger',
            'payments' => $payments,
            'filters' => $filters
        ], 'layouts/portal');
    }

    public function receipts(): void {
        $filters = [
            'search' => Request::get('search'),
            'status' => Request::get('status')
        ];

        $receipts = Receipt::getAll($filters);

        Response::render('admin/receipts', [
            'title' => 'All Issued Receipts Master Ledger',
            'receipts' => $receipts,
            'filters' => $filters
        ], 'layouts/portal');
    }

    public function voidReceipt(int $id): void {
        if (!CSRF::validate()) {
            flash('danger', 'Security validation failed.');
            Response::redirect(url('admin/receipts'));
            return;
        }

        $reason = Request::post('void_reason');
        if (empty($reason)) {
            flash('danger', 'A reason is strictly required to void an official receipt.');
            Response::redirect(url('admin/receipts'));
            return;
        }

        try {
            Receipt::voidReceipt($id, Auth::id(), $reason);
            flash('warning', "Receipt #$id has been voided and associated event registrations marked as cancelled.");
            Response::redirect(url('admin/receipts'));
        } catch (Exception $e) {
            flash('danger', 'Failed to void receipt: ' . $e->getMessage());
            Response::redirect(url('admin/receipts'));
        }
    }

    public function audit(): void {
        $db = Database::getConnection();
        $search = Request::get('search');
        
        $sql = "
            SELECT a.*, u.full_name as user_name, u.role as user_role, u.username
            FROM audit_logs a
            LEFT JOIN users u ON a.user_id = u.id
            WHERE 1=1
        ";
        $params = [];
        if (!empty($search)) {
            $sql .= " AND (" . Database::likeExpr('a.action') . " OR " . Database::likeExpr('a.entity_type') . " OR " . Database::likeExpr('a.details') . " OR " . Database::likeExpr('u.full_name') . ")";
            $term = '%' . trim($search) . '%';
            $params = [$term, $term, $term, $term];
        }
        $sql .= " ORDER BY a.id DESC LIMIT 200";

        $stmt = $db->prepare($sql);
        $stmt->execute($params);
        $logs = $stmt->fetchAll();

        Response::render('admin/audit', [
            'title' => 'Institutional Audit Trail',
            'logs' => $logs,
            'search' => $search
        ], 'layouts/portal');
    }

    public function settings(): void {
        $db = Database::getConnection();
        $rows = $db->query("SELECT * FROM system_settings")->fetchAll();
        $settings = [];
        foreach ($rows as $r) {
            $settings[$r['key_name']] = $r['value_text'];
        }

        Response::render('admin/settings', [
            'title' => 'Portal Settings & Institutional Config',
            'settings' => $settings
        ], 'layouts/portal');
    }

    public function updateSettings(): void {
        if (!CSRF::validate()) {
            flash('danger', 'Security validation failed.');
            Response::redirect(url('admin/settings'));
            return;
        }

        $db = Database::getConnection();
        $postKeys = [
            'registration_open', 'upi_id', 'bank_account_name', 
            'bank_account_no', 'bank_ifsc', 'bank_name', 
            'symposium_dates', 'contact_email', 'contact_phone'
        ];

        foreach ($postKeys as $key) {
            $val = Request::post($key, '');
            Database::upsertSetting($db, $key, (string)$val);
        }

        Audit::log('SETTINGS_UPDATED', 'system_settings', 'all', "Institutional portal settings updated");
        flash('success', 'Portal settings updated successfully.');
        Response::redirect(url('admin/settings'));
    }
}
