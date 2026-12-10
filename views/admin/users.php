<?php
$totalRoles = count($roles);
$activeRolesCount = count(array_filter($roles, fn($r) => ($r['status'] ?? '') === 'active'));
$totalUsers = count($users);
$activeUsersCount = count(array_filter($users, fn($u) => ($u['status'] ?? '') === 'active'));
$currentTab = ($activeTab ?? 'roles') === 'staff' ? 'staff' : 'roles';
?>
<div>
  <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 1rem; margin-bottom: 1.5rem;">
    <div>
      <div class="label-tracking" style="color: var(--gold-primary); margin-bottom: 0.25rem;">ADMINISTRATION • ACCESS &amp; PRIVILEGES</div>
      <h1>Roles &amp; Staff Governance</h1>
      <p>Create, edit, activate/deactivate, and safely delete custom portal roles and staff operator accounts.</p>
    </div>

    <!-- Section Switcher Tabs -->
    <div style="display: inline-flex; background: var(--surface-secondary); border: 1px solid var(--border-structural); border-radius: 6px; padding: 0.25rem; gap: 0.25rem;">
      <button type="button" id="tabBtnRoles" onclick="switchGovernanceTab('roles')" class="btn btn-sm" style="<?= $currentTab === 'roles' ? 'background: var(--gold-primary); color: #08090C; font-weight: 800;' : 'background: transparent; color: var(--text-secondary);' ?>">
        Role Definitions (<?= $totalRoles ?>)
      </button>
      <button type="button" id="tabBtnStaff" onclick="switchGovernanceTab('staff')" class="btn btn-sm" style="<?= $currentTab === 'staff' ? 'background: var(--gold-primary); color: #08090C; font-weight: 800;' : 'background: transparent; color: var(--text-secondary);' ?>">
        Staff Accounts (<?= $totalUsers ?>)
      </button>
    </div>
  </div>

  <!-- Summary Metrics Strip -->
  <div class="metric-grid" style="margin-bottom: 1.5rem;">
    <div class="metric-card gold">
      <div class="metric-label">Configured Roles</div>
      <div class="metric-value"><?= $totalRoles ?></div>
      <div class="metric-sub"><?= $activeRolesCount ?> active • <?= $totalRoles - $activeRolesCount ?> inactive</div>
    </div>
    <div class="metric-card success">
      <div class="metric-label">Active Staff</div>
      <div class="metric-value"><?= $activeUsersCount ?></div>
      <div class="metric-sub">Authorized for login</div>
    </div>
    <div class="metric-card warning">
      <div class="metric-label">Inactive Staff</div>
      <div class="metric-value"><?= $totalUsers - $activeUsersCount ?></div>
      <div class="metric-sub">Access suspended</div>
    </div>
    <div class="metric-card">
      <div class="metric-label">Admin Security</div>
      <div class="metric-value" style="font-size: 1.1rem;">CSRF + Audit</div>
      <div class="metric-sub">Live DB session enforcement</div>
    </div>
  </div>

  <!-- ======================================================================= -->
  <!-- TAB 1: ROLE DEFINITIONS MANAGER                                         -->
  <!-- ======================================================================= -->
  <div id="tabPanelRoles" class="grid grid-cols-1 lg:grid-cols-3 gap-6 items-start" style="<?= $currentTab === 'roles' ? '' : 'display: none;' ?>">

    <!-- Left: Roles Directory -->
    <div class="lg:col-span-2 panel">
      <div class="panel-header">
        <div class="panel-title">System &amp; Custom Role Definitions</div>
        <span class="badge-tag gold"><?= $totalRoles ?> Roles</span>
      </div>
      <div class="panel-body" style="padding: 0;">
        <div class="table-responsive">
          <table class="table-custom">
            <thead>
              <tr>
                <th>Role &amp; Identifier</th>
                <th>Portal Access Tier</th>
                <th>Assigned Staff</th>
                <th>Status</th>
                <th style="text-align: right;">Controls</th>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($roles as $r): ?>
                <?php
                  $isRoleActive = ($r['status'] ?? 'active') === 'active';
                  $isSystem = (int)($r['is_system'] ?? 0) === 1;
                  $isCoreAdmin = ($r['slug'] === 'admin');
                  $assignedCount = (int)($r['user_count'] ?? 0);
                  $tierLabel = $r['base_portal'] === 'admin' ? 'Administrator Desk' : ($r['base_portal'] === 'handler' ? 'Event Handler Desk' : 'Campaigner Desk');
                ?>
                <tr>
                  <td>
                    <div style="display: flex; align-items: center; gap: 0.4rem;">
                      <span style="font-weight: 700; color: #FFF;"><?= e($r['name']) ?></span>
                      <?php if ($isSystem): ?>
                        <span style="font-size: 0.65rem; padding: 0.08rem 0.38rem; border-radius: 3px; background: rgba(198,164,91,0.16); color: var(--gold-primary); border: 1px solid rgba(198,164,91,0.35); text-transform: uppercase; font-weight: 700;">System</span>
                      <?php else: ?>
                        <span style="font-size: 0.65rem; padding: 0.08rem 0.38rem; border-radius: 3px; background: rgba(59,130,246,0.16); color: #93C5FD; border: 1px solid rgba(59,130,246,0.35); text-transform: uppercase; font-weight: 700;">Custom</span>
                      <?php endif; ?>
                    </div>
                    <div style="font-family: monospace; font-size: 0.75rem; color: var(--gold-primary);"><?= e($r['slug']) ?></div>
                    <?php if (!empty($r['description'])): ?>
                      <div style="font-size: 0.74rem; color: var(--text-muted); margin-top: 0.15rem; max-width: 310px;"><?= e($r['description']) ?></div>
                    <?php endif; ?>
                  </td>
                  <td>
                    <span class="user-role-tag"><?= e($tierLabel) ?></span>
                  </td>
                  <td style="font-weight: 700; color: #FFF;">
                    <?= $assignedCount ?> account<?= $assignedCount === 1 ? '' : 's' ?>
                  </td>
                  <td>
                    <span class="badge-tag <?= $isRoleActive ? 'approved' : 'rejected' ?>">
                      <?= $isRoleActive ? 'Active' : 'Inactive' ?>
                    </span>
                  </td>
                  <td style="text-align: right; white-space: nowrap;">
                    <div style="display: inline-flex; align-items: center; gap: 0.35rem;">
                      <button type="button"
                              onclick='openEditRoleModal(<?= json_encode([
                                "id" => (int)$r["id"],
                                "slug" => $r["slug"],
                                "name" => $r["name"],
                                "base_portal" => $r["base_portal"],
                                "description" => $r["description"] ?? "",
                                "status" => $r["status"],
                                "is_core_admin" => $isCoreAdmin
                              ]) ?>)'
                              class="btn btn-surface btn-sm"
                              style="padding: 0.25rem 0.55rem; font-size: 0.74rem;">
                        Edit
                      </button>

                      <?php if (!$isCoreAdmin): ?>
                        <form action="<?= url('admin/roles/' . (int)$r['id'] . '/toggle') ?>" method="POST" style="display: inline;">
                          <?= csrf_field() ?>
                          <button type="submit" class="btn btn-sm" style="padding: 0.25rem 0.55rem; font-size: 0.74rem; <?= $isRoleActive ? 'background: rgba(217,119,6,0.18); color: #FBBF24; border: 1px solid rgba(217,119,6,0.4);' : 'background: rgba(56,161,105,0.2); color: #68D391; border: 1px solid rgba(56,161,105,0.45);' ?>">
                            <?= $isRoleActive ? 'Deactivate' : 'Activate' ?>
                          </button>
                        </form>
                      <?php endif; ?>

                      <?php if (!$isSystem && $assignedCount === 0): ?>
                        <button type="button"
                                onclick="openDeleteRoleModal(<?= (int)$r['id'] ?>, <?= htmlspecialchars(json_encode($r['name']), ENT_QUOTES) ?>, <?= htmlspecialchars(json_encode($r['slug']), ENT_QUOTES) ?>)"
                                class="btn btn-sm"
                                style="padding: 0.25rem 0.55rem; font-size: 0.74rem; background: rgba(224,82,82,0.16); color: #FCA5A5; border: 1px solid rgba(224,82,82,0.4);">
                          Delete
                        </button>
                      <?php elseif (!$isCoreAdmin): ?>
                        <span title="<?= $isSystem ? 'Built-in system role cannot be deleted' : 'Reassign or delete its ' . $assignedCount . ' staff account(s) first' ?>"
                              style="padding: 0.24rem 0.5rem; font-size: 0.7rem; border-radius: 4px; background: rgba(142,149,165,0.12); color: var(--text-muted); border: 1px solid var(--border-subtle); cursor: not-allowed;">
                          Protected
                        </span>
                      <?php endif; ?>
                    </div>
                  </td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      </div>
    </div>

    <!-- Right: Create New Role -->
    <div class="lg:col-span-1 panel">
      <div class="panel-header">
        <div class="panel-title">+ Add New Role</div>
      </div>
      <div class="panel-body">
        <form action="<?= url('admin/roles') ?>" method="POST">
          <?= csrf_field() ?>

          <div class="form-group">
            <label class="form-label" for="role_name">Role Display Name <span class="req">*</span></label>
            <input type="text" id="role_name" name="name" class="form-control" placeholder="e.g. Finance Coordinator" required oninput="syncRoleSlug(this.value)">
          </div>

          <div class="form-group">
            <label class="form-label" for="role_slug">Role Identifier (Slug) <span class="req">*</span></label>
            <input type="text" id="role_slug" name="slug" class="form-control" placeholder="e.g. finance_coordinator" pattern="[a-z0-9_]{2,32}" required style="font-family: monospace;">
            <small style="color: var(--text-muted); font-size: 0.72rem;">Lowercase letters, numbers, and underscores only.</small>
          </div>

          <div class="form-group">
            <label class="form-label" for="base_portal">Portal Access Tier <span class="req">*</span></label>
            <select id="base_portal" name="base_portal" class="form-control" required>
              <option value="campaigner">Campaigner Desk (Registrations &amp; Receipts)</option>
              <option value="handler">Event Handler Desk (Review Queue &amp; Audit)</option>
              <option value="admin">Administrator Desk (Full System Control)</option>
            </select>
          </div>

          <div class="form-group">
            <label class="form-label" for="role_status">Initial Status</label>
            <select id="role_status" name="status" class="form-control">
              <option value="active">Active (Allow Logins &amp; Assignment)</option>
              <option value="inactive">Inactive (Disabled)</option>
            </select>
          </div>

          <div class="form-group">
            <label class="form-label" for="role_description">Responsibilities / Description</label>
            <textarea id="role_description" name="description" class="form-control" placeholder="Describe access scope and operational duties..." style="min-height: 70px;"></textarea>
          </div>

          <button type="submit" class="btn btn-gold btn-block">
            Create Role Definition
          </button>
        </form>
      </div>
    </div>

  </div>

  <!-- ======================================================================= -->
  <!-- TAB 2: STAFF ACCOUNTS & ROLE ASSIGNMENTS                                -->
  <!-- ======================================================================= -->
  <div id="tabPanelStaff" class="grid grid-cols-1 lg:grid-cols-3 gap-6 items-start" style="<?= $currentTab === 'staff' ? '' : 'display: none;' ?>">

    <!-- Left Column: Staff Users Table -->
    <div class="lg:col-span-2 panel">
      <div class="panel-header" style="flex-wrap: wrap; gap: 0.75rem;">
        <div class="panel-title">Authorized Staff Accounts</div>
        <div style="display: flex; flex-wrap: wrap; gap: 0.5rem; align-items: center;">
          <input type="text" id="staffSearchInput" class="form-control" placeholder="Search name, @user, email..." style="width: 185px; padding: 0.35rem 0.65rem !important; font-size: 0.8rem !important;" oninput="filterStaffTable()">
          <select id="staffRoleFilter" class="form-control" style="width: 145px; padding: 0.35rem 1.8rem 0.35rem 0.6rem !important; font-size: 0.8rem !important;" onchange="filterStaffTable()">
            <option value="all">All Roles</option>
            <?php foreach ($roles as $ro): ?>
              <option value="<?= e($ro['slug']) ?>"><?= e($ro['name']) ?></option>
            <?php endforeach; ?>
          </select>
          <select id="staffStatusFilter" class="form-control" style="width: 125px; padding: 0.35rem 1.8rem 0.35rem 0.6rem !important; font-size: 0.8rem !important;" onchange="filterStaffTable()">
            <option value="all">All Status</option>
            <option value="active">Active</option>
            <option value="inactive">Inactive</option>
          </select>
        </div>
      </div>

      <div class="panel-body" style="padding: 0;">
        <div class="table-responsive">
          <table class="table-custom" id="staffAdminTable">
            <thead>
              <tr>
                <th>Operator</th>
                <th>Assigned Role</th>
                <th>Contact</th>
                <th>Status</th>
                <th style="text-align: right;">Access Controls</th>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($users as $u): ?>
                <?php
                  $isUserActive = ($u['status'] ?? 'active') === 'active';
                  $isSelf = ((int)$u['id'] === (int)(current_user()['id'] ?? 0));
                  $issuedReceipts = (int)($u['receipt_count'] ?? 0);
                  $roleInactive = (($u['role_status'] ?? 'active') !== 'active');
                ?>
                <tr class="staff-row"
                    data-search="<?= e(strtolower($u['full_name'] . ' ' . $u['username'] . ' ' . $u['email'])) ?>"
                    data-role="<?= e($u['role']) ?>"
                    data-status="<?= e($u['status']) ?>">
                  <td>
                    <div style="font-weight: 700; color: #FFF;"><?= e($u['full_name']) ?></div>
                    <div style="font-family: monospace; font-size: 0.78rem; color: var(--gold-primary);">
                      @<?= e($u['username']) ?>
                      <?php if ($issuedReceipts > 0): ?>
                        <span style="color: var(--text-muted);">• <?= $issuedReceipts ?> receipt(s)</span>
                      <?php endif; ?>
                    </div>
                  </td>
                  <td>
                    <span class="user-role-tag"><?= strtoupper(e($u['role_name'] ?? $u['role'])) ?></span>
                    <?php if ($roleInactive): ?>
                      <div style="font-size: 0.68rem; color: #F87171; margin-top: 0.2rem; font-weight: 600;">Role Paused (Login Blocked)</div>
                    <?php endif; ?>
                  </td>
                  <td style="font-size: 0.8rem; color: var(--text-supporting);">
                    <div><?= e($u['email']) ?></div>
                    <div style="font-family: monospace; color: var(--text-muted);"><?= e($u['phone'] ?? '—') ?></div>
                  </td>
                  <td>
                    <span class="badge-tag <?= $isUserActive ? 'approved' : 'rejected' ?>">
                      <?= ucfirst(e($u['status'])) ?>
                    </span>
                  </td>
                  <td style="text-align: right; white-space: nowrap;">
                    <div style="display: inline-flex; align-items: center; gap: 0.35rem;">
                      <button type="button"
                              onclick='openEditUserModal(<?= json_encode([
                                "id" => (int)$u["id"],
                                "username" => $u["username"],
                                "full_name" => $u["full_name"],
                                "email" => $u["email"],
                                "phone" => $u["phone"] ?? "",
                                "role" => $u["role"],
                                "status" => $u["status"],
                                "is_self" => $isSelf
                              ]) ?>)'
                              class="btn btn-surface btn-sm"
                              style="padding: 0.25rem 0.55rem; font-size: 0.74rem;">
                        Edit
                      </button>

                      <?php if (!$isSelf): ?>
                        <form action="<?= url('admin/users/' . (int)$u['id'] . '/toggle') ?>" method="POST" style="display: inline;">
                          <?= csrf_field() ?>
                          <button type="submit" class="btn btn-sm" style="padding: 0.25rem 0.55rem; font-size: 0.74rem; <?= $isUserActive ? 'background: rgba(217,119,6,0.18); color: #FBBF24; border: 1px solid rgba(217,119,6,0.4);' : 'background: rgba(56,161,105,0.2); color: #68D391; border: 1px solid rgba(56,161,105,0.45);' ?>">
                            <?= $isUserActive ? 'Deactivate' : 'Activate' ?>
                          </button>
                        </form>

                        <?php if ($issuedReceipts === 0): ?>
                          <button type="button"
                                  onclick="openDeleteUserModal(<?= (int)$u['id'] ?>, <?= htmlspecialchars(json_encode($u['full_name']), ENT_QUOTES) ?>, <?= htmlspecialchars(json_encode($u['username']), ENT_QUOTES) ?>)"
                                  class="btn btn-sm"
                                  style="padding: 0.25rem 0.55rem; font-size: 0.74rem; background: rgba(224,82,82,0.16); color: #FCA5A5; border: 1px solid rgba(224,82,82,0.4);">
                            Delete
                          </button>
                        <?php else: ?>
                          <span title="Protected: <?= $issuedReceipts ?> receipt(s) issued by this staff member. Use Deactivate instead."
                                style="padding: 0.24rem 0.5rem; font-size: 0.7rem; border-radius: 4px; background: rgba(142,149,165,0.12); color: var(--text-muted); border: 1px solid var(--border-subtle); cursor: not-allowed;">
                            Locked
                          </span>
                        <?php endif; ?>
                      <?php else: ?>
                        <span style="font-size: 0.72rem; color: var(--text-muted); font-style: italic; padding-left: 0.2rem;">Current Session</span>
                      <?php endif; ?>
                    </div>
                  </td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      </div>
    </div>

    <!-- Right Column: Provision New Staff Account Form -->
    <div class="lg:col-span-1 panel">
      <div class="panel-header">
        <div class="panel-title">+ Authorize New Staff</div>
      </div>
      <div class="panel-body">
        <form action="<?= url('admin/users') ?>" method="POST">
          <?= csrf_field() ?>

          <div class="form-group">
            <label class="form-label" for="username">Username <span class="req">*</span></label>
            <input type="text" id="username" name="username" class="form-control" placeholder="e.g. rahul_patil" pattern="[a-zA-Z0-9_.\-]{3,32}" required>
          </div>

          <div class="form-group">
            <label class="form-label" for="password">Password (min 6 chars) <span class="req">*</span></label>
            <input type="password" id="password" name="password" class="form-control" minlength="6" placeholder="••••••••••••" required>
          </div>

          <div class="form-group">
            <label class="form-label" for="full_name">Full Name with Title <span class="req">*</span></label>
            <input type="text" id="full_name" name="full_name" class="form-control" placeholder="e.g. Er. Rahul V. Patil" required>
          </div>

          <div class="form-group">
            <label class="form-label" for="email">Institutional Email <span class="req">*</span></label>
            <input type="email" id="email" name="email" class="form-control" placeholder="rahul@gcekarad.ac.in" required>
          </div>

          <div class="form-group">
            <label class="form-label" for="phone">Mobile Phone</label>
            <input type="tel" id="phone" name="phone" class="form-control" placeholder="+91 98765 43210">
          </div>

          <div class="form-group">
            <label class="form-label" for="role">Role Assignment <span class="req">*</span></label>
            <select id="role" name="role" class="form-control" required>
              <?php foreach ($activeRoles as $ar): ?>
                <option value="<?= e($ar['slug']) ?>">
                  <?= e($ar['name']) ?> (<?= ucfirst(e($ar['base_portal'])) ?> Tier)
                </option>
              <?php endforeach; ?>
            </select>
          </div>

          <div class="form-group">
            <label class="form-label" for="user_status">Initial Account Status</label>
            <select id="user_status" name="status" class="form-control">
              <option value="active">Active</option>
              <option value="inactive">Inactive</option>
            </select>
          </div>

          <button type="submit" class="btn btn-gold btn-block">
            Provision Staff Account
          </button>
        </form>
      </div>
    </div>

  </div>
</div>

<!-- ======================================================================= -->
<!-- MODALS FOR ROLE & STAFF EDIT / DELETE                                   -->
<!-- ======================================================================= -->

<!-- Edit Role Modal -->
<div id="editRoleModal" style="display: none; position: fixed; inset: 0; background: rgba(8,9,12,0.82); backdrop-filter: blur(4px); z-index: 1000; align-items: center; justify-content: center; padding: 1rem;">
  <div class="panel" style="max-width: 480px; width: 100%;">
    <div class="panel-header">
      <div class="panel-title">Edit Role Definition (<code id="editRoleSlugText" style="color: var(--gold-primary);"></code>)</div>
      <button type="button" onclick="closeModal('editRoleModal')" style="background: none; border: none; color: var(--text-muted); font-size: 1.25rem; cursor: pointer;">&times;</button>
    </div>
    <div class="panel-body">
      <form id="editRoleForm" method="POST" action="">
        <?= csrf_field() ?>
        <div class="form-group">
          <label class="form-label" for="edit_role_name">Role Display Name <span class="req">*</span></label>
          <input type="text" id="edit_role_name" name="name" class="form-control" required>
        </div>
        <div class="form-group">
          <label class="form-label" for="edit_role_portal">Portal Access Tier</label>
          <select id="edit_role_portal" name="base_portal" class="form-control">
            <option value="campaigner">Campaigner Desk</option>
            <option value="handler">Event Handler Desk</option>
            <option value="admin">Administrator Desk</option>
          </select>
        </div>
        <div class="form-group">
          <label class="form-label" for="edit_role_status">Status</label>
          <select id="edit_role_status" name="status" class="form-control">
            <option value="active">Active</option>
            <option value="inactive">Inactive</option>
          </select>
        </div>
        <div class="form-group">
          <label class="form-label" for="edit_role_desc">Description</label>
          <textarea id="edit_role_desc" name="description" class="form-control" style="min-height: 70px;"></textarea>
        </div>
        <div style="display: flex; justify-content: flex-end; gap: 0.6rem;">
          <button type="button" onclick="closeModal('editRoleModal')" class="btn btn-surface btn-sm">Cancel</button>
          <button type="submit" class="btn btn-gold btn-sm">Save Role Changes</button>
        </div>
      </form>
    </div>
  </div>
</div>

<!-- Delete Role Modal -->
<div id="deleteRoleModal" style="display: none; position: fixed; inset: 0; background: rgba(8,9,12,0.82); backdrop-filter: blur(4px); z-index: 1000; align-items: center; justify-content: center; padding: 1rem;">
  <div class="panel" style="max-width: 440px; width: 100%; border: 1px solid rgba(224,82,82,0.5);">
    <div class="panel-header">
      <div class="panel-title" style="color: #FCA5A5;">Confirm Role Deletion</div>
      <button type="button" onclick="closeModal('deleteRoleModal')" style="background: none; border: none; color: var(--text-muted); font-size: 1.25rem; cursor: pointer;">&times;</button>
    </div>
    <div class="panel-body">
      <p style="font-size: 0.9rem; color: var(--text-secondary); margin-bottom: 1rem;">
        Permanently delete custom role <strong id="delRoleName" style="color: #FFF;"></strong> (<code id="delRoleSlug" style="color: var(--gold-primary);"></code>)?
      </p>
      <form id="deleteRoleForm" method="POST" action="" style="display: flex; justify-content: flex-end; gap: 0.6rem;">
        <?= csrf_field() ?>
        <button type="button" onclick="closeModal('deleteRoleModal')" class="btn btn-surface btn-sm">Cancel</button>
        <button type="submit" class="btn btn-sm" style="background: #DC2626; color: #FFF; font-weight: 700;">Delete Role</button>
      </form>
    </div>
  </div>
</div>

<!-- Edit Staff Modal -->
<div id="editUserModal" style="display: none; position: fixed; inset: 0; background: rgba(8,9,12,0.82); backdrop-filter: blur(4px); z-index: 1000; align-items: center; justify-content: center; padding: 1rem;">
  <div class="panel" style="max-width: 500px; width: 100%;">
    <div class="panel-header">
      <div class="panel-title">Edit Staff Account (<code id="editUserHandle" style="color: var(--gold-primary);"></code>)</div>
      <button type="button" onclick="closeModal('editUserModal')" style="background: none; border: none; color: var(--text-muted); font-size: 1.25rem; cursor: pointer;">&times;</button>
    </div>
    <div class="panel-body">
      <form id="editUserForm" method="POST" action="">
        <?= csrf_field() ?>
        <div class="form-group">
          <label class="form-label" for="edit_u_name">Full Name <span class="req">*</span></label>
          <input type="text" id="edit_u_name" name="full_name" class="form-control" required>
        </div>
        <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 0.75rem;">
          <div class="form-group">
            <label class="form-label" for="edit_u_email">Email <span class="req">*</span></label>
            <input type="email" id="edit_u_email" name="email" class="form-control" required>
          </div>
          <div class="form-group">
            <label class="form-label" for="edit_u_phone">Phone</label>
            <input type="tel" id="edit_u_phone" name="phone" class="form-control">
          </div>
        </div>
        <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 0.75rem;">
          <div class="form-group">
            <label class="form-label" for="edit_u_role">Assigned Role <span class="req">*</span></label>
            <select id="edit_u_role" name="role" class="form-control" required>
              <?php foreach ($roles as $ro): ?>
                <option value="<?= e($ro['slug']) ?>">
                  <?= e($ro['name']) ?><?= $ro['status'] !== 'active' ? ' (Inactive)' : '' ?>
                </option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="form-group">
            <label class="form-label" for="edit_u_status">Account Status</label>
            <select id="edit_u_status" name="status" class="form-control">
              <option value="active">Active</option>
              <option value="inactive">Inactive</option>
            </select>
          </div>
        </div>
        <div class="form-group">
          <label class="form-label" for="edit_u_password">Reset Password (leave blank to keep unchanged)</label>
          <input type="password" id="edit_u_password" name="password" class="form-control" minlength="6" placeholder="••••••••">
        </div>
        <div style="display: flex; justify-content: flex-end; gap: 0.6rem;">
          <button type="button" onclick="closeModal('editUserModal')" class="btn btn-surface btn-sm">Cancel</button>
          <button type="submit" class="btn btn-gold btn-sm">Save Staff Account</button>
        </div>
      </form>
    </div>
  </div>
</div>

<!-- Delete Staff Modal -->
<div id="deleteUserModal" style="display: none; position: fixed; inset: 0; background: rgba(8,9,12,0.82); backdrop-filter: blur(4px); z-index: 1000; align-items: center; justify-content: center; padding: 1rem;">
  <div class="panel" style="max-width: 440px; width: 100%; border: 1px solid rgba(224,82,82,0.5);">
    <div class="panel-header">
      <div class="panel-title" style="color: #FCA5A5;">Confirm Staff Account Deletion</div>
      <button type="button" onclick="closeModal('deleteUserModal')" style="background: none; border: none; color: var(--text-muted); font-size: 1.25rem; cursor: pointer;">&times;</button>
    </div>
    <div class="panel-body">
      <p style="font-size: 0.9rem; color: var(--text-secondary); margin-bottom: 1rem;">
        Permanently delete staff account <strong id="delUserName" style="color: #FFF;"></strong> (<code id="delUserHandle" style="color: var(--gold-primary);"></code>)?
      </p>
      <form id="deleteUserForm" method="POST" action="" style="display: flex; justify-content: flex-end; gap: 0.6rem;">
        <?= csrf_field() ?>
        <button type="button" onclick="closeModal('deleteUserModal')" class="btn btn-surface btn-sm">Cancel</button>
        <button type="submit" class="btn btn-sm" style="background: #DC2626; color: #FFF; font-weight: 700;">Delete Account</button>
      </form>
    </div>
  </div>
</div>

<script>
var roleSlugEditedManually = false;
document.getElementById('role_slug').addEventListener('input', function() {
  roleSlugEditedManually = this.value.trim().length > 0;
});

function syncRoleSlug(nameVal) {
  if (roleSlugEditedManually) return;
  var slug = nameVal.toLowerCase().trim().replace(/[^a-z0-9]+/g, '_').replace(/^_+|_+$/g, '').slice(0, 32);
  document.getElementById('role_slug').value = slug;
}

function switchGovernanceTab(tab) {
  var isRoles = (tab === 'roles');
  document.getElementById('tabPanelRoles').style.display = isRoles ? '' : 'none';
  document.getElementById('tabPanelStaff').style.display = isRoles ? 'none' : '';
  var btnR = document.getElementById('tabBtnRoles');
  var btnS = document.getElementById('tabBtnStaff');
  btnR.style.background = isRoles ? 'var(--gold-primary)' : 'transparent';
  btnR.style.color = isRoles ? '#08090C' : 'var(--text-secondary)';
  btnR.style.fontWeight = isRoles ? '800' : '600';
  btnS.style.background = !isRoles ? 'var(--gold-primary)' : 'transparent';
  btnS.style.color = !isRoles ? '#08090C' : 'var(--text-secondary)';
  btnS.style.fontWeight = !isRoles ? '800' : '600';
}

function closeModal(id) {
  document.getElementById(id).style.display = 'none';
}

function openEditRoleModal(role) {
  document.getElementById('editRoleSlugText').textContent = role.slug;
  document.getElementById('editRoleForm').action = '<?= url('admin/roles') ?>/' + role.id;
  document.getElementById('edit_role_name').value = role.name;
  var portalSel = document.getElementById('edit_role_portal');
  var statusSel = document.getElementById('edit_role_status');
  portalSel.value = role.base_portal;
  statusSel.value = role.status;
  portalSel.disabled = !!role.is_core_admin;
  statusSel.disabled = !!role.is_core_admin;
  document.getElementById('edit_role_desc').value = role.description || '';
  document.getElementById('editRoleModal').style.display = 'flex';
}

function openDeleteRoleModal(id, name, slug) {
  document.getElementById('delRoleName').textContent = name;
  document.getElementById('delRoleSlug').textContent = slug;
  document.getElementById('deleteRoleForm').action = '<?= url('admin/roles') ?>/' + id + '/delete';
  document.getElementById('deleteRoleModal').style.display = 'flex';
}

function openEditUserModal(u) {
  document.getElementById('editUserHandle').textContent = '@' + u.username;
  document.getElementById('editUserForm').action = '<?= url('admin/users') ?>/' + u.id;
  document.getElementById('edit_u_name').value = u.full_name;
  document.getElementById('edit_u_email').value = u.email;
  document.getElementById('edit_u_phone').value = u.phone || '';
  document.getElementById('edit_u_role').value = u.role;
  var statusSel = document.getElementById('edit_u_status');
  statusSel.value = u.status;
  statusSel.disabled = !!u.is_self;
  document.getElementById('edit_u_password').value = '';
  document.getElementById('editUserModal').style.display = 'flex';
}

function openDeleteUserModal(id, name, username) {
  document.getElementById('delUserName').textContent = name;
  document.getElementById('delUserHandle').textContent = '@' + username;
  document.getElementById('deleteUserForm').action = '<?= url('admin/users') ?>/' + id + '/delete';
  document.getElementById('deleteUserModal').style.display = 'flex';
}

function filterStaffTable() {
  var q = (document.getElementById('staffSearchInput').value || '').toLowerCase().trim();
  var role = document.getElementById('staffRoleFilter').value;
  var st = document.getElementById('staffStatusFilter').value;
  var rows = document.querySelectorAll('#staffAdminTable tbody tr.staff-row');
  rows.forEach(function(row) {
    var matchSearch = !q || row.getAttribute('data-search').indexOf(q) !== -1;
    var matchRole = role === 'all' || row.getAttribute('data-role') === role;
    var matchStatus = st === 'all' || row.getAttribute('data-status') === st;
    row.style.display = (matchSearch && matchRole && matchStatus) ? '' : 'none';
  });
}
</script>
