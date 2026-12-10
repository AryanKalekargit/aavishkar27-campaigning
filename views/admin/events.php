<?php
$totalEvents = count($events);
$activeCount = count(array_filter($events, fn($e) => ($e['status'] ?? '') === 'active'));
$inactiveCount = $totalEvents - $activeCount;
$totalRegs = array_sum(array_map(fn($e) => (int)($e['registration_count'] ?? 0), $events));
$existingCategories = array_unique(array_filter(array_map(fn($e) => $e['category'] ?? '', $events)));
?>
<div>
  <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 1rem; margin-bottom: 1.5rem;">
    <div>
      <div class="label-tracking" style="color: var(--gold-primary); margin-bottom: 0.25rem;">ADMINISTRATION • CURRICULUM &amp; EVENTS</div>
      <h1>Symposium Events Management</h1>
      <p>Add, edit, activate/deactivate, and safely remove technical or open events.</p>
    </div>
    <a href="<?= url('admin/fees') ?>" class="btn btn-surface btn-sm">Fee Policy Matrix</a>
  </div>

  <!-- Summary Metrics Strip -->
  <div class="metric-grid" style="margin-bottom: 1.5rem;">
    <div class="metric-card gold">
      <div class="metric-label">Total Configured</div>
      <div class="metric-value"><?= $totalEvents ?></div>
      <div class="metric-sub">All events in database</div>
    </div>
    <div class="metric-card success">
      <div class="metric-label">Active (Live)</div>
      <div class="metric-value"><?= $activeCount ?></div>
      <div class="metric-sub">Visible on registration forms</div>
    </div>
    <div class="metric-card warning">
      <div class="metric-label">Inactive (Paused)</div>
      <div class="metric-value"><?= $inactiveCount ?></div>
      <div class="metric-sub">Hidden from new signups</div>
    </div>
    <div class="metric-card">
      <div class="metric-label">Total Enrollments</div>
      <div class="metric-value"><?= number_format($totalRegs) ?></div>
      <div class="metric-sub">Linked participant entries</div>
    </div>
  </div>

  <div class="grid grid-cols-1 lg:grid-cols-3 gap-6 items-start">

    <!-- Left Column: Events Inventory Table + Filter Bar -->
    <div class="lg:col-span-2 panel">
      <div class="panel-header" style="flex-wrap: wrap; gap: 0.75rem;">
        <div class="panel-title">Events Directory</div>
        <div style="display: flex; flex-wrap: wrap; gap: 0.5rem; align-items: center;">
          <input type="text" id="evtSearchInput" class="form-control" placeholder="Search code, title, venue..." style="width: 190px; padding: 0.35rem 0.65rem !important; font-size: 0.8rem !important;" oninput="filterEventsTable()">
          <select id="evtStatusFilter" class="form-control" style="width: 130px; padding: 0.35rem 1.8rem 0.35rem 0.6rem !important; font-size: 0.8rem !important;" onchange="filterEventsTable()">
            <option value="all">All Status</option>
            <option value="active">Active Only</option>
            <option value="inactive">Inactive Only</option>
          </select>
          <select id="evtCatFilter" class="form-control" style="width: 165px; padding: 0.35rem 1.8rem 0.35rem 0.6rem !important; font-size: 0.8rem !important;" onchange="filterEventsTable()">
            <option value="all">All Categories</option>
            <?php foreach ($existingCategories as $catOption): ?>
              <option value="<?= e(strtolower($catOption)) ?>"><?= e($catOption) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
      </div>

      <div class="panel-body" style="padding: 0;">
        <div class="table-responsive">
          <table class="table-custom" id="eventsAdminTable">
            <thead>
              <tr>
                <th>Event &amp; Code</th>
                <th>Category</th>
                <th>Fee &amp; Model</th>
                <th>Team</th>
                <th>Status</th>
                <th style="text-align: right;">Controls</th>
              </tr>
            </thead>
            <tbody>
              <?php if (empty($events)): ?>
                <tr>
                  <td colspan="6" style="text-align: center; padding: 2rem; color: var(--text-muted);">
                    No events configured yet. Use the form on the right to add your first event.
                  </td>
                </tr>
              <?php else: ?>
                <?php foreach ($events as $ev): ?>
                  <?php
                    $deps = (int)($ev['registration_count'] ?? 0) + (int)($ev['submission_count'] ?? 0) + (int)($ev['receipt_item_count'] ?? 0);
                    $isActive = ($ev['status'] ?? 'active') === 'active';
                    $feeModelLabel = ($ev['fee_model'] ?? 'per_team') === 'per_person' ? '/person' : 'flat team';
                  ?>
                  <tr class="event-row"
                      data-search="<?= e(strtolower($ev['code'] . ' ' . $ev['name'] . ' ' . ($ev['venue'] ?? ''))) ?>"
                      data-status="<?= e($ev['status']) ?>"
                      data-cat="<?= e(strtolower($ev['category'])) ?>">
                    <td>
                      <div style="font-family: monospace; font-size: 0.75rem; color: var(--gold-primary); font-weight: 700;"><?= e($ev['code']) ?></div>
                      <div style="font-weight: 700; color: #FFF;"><?= e($ev['name']) ?></div>
                      <div style="font-size: 0.75rem; color: var(--text-muted);">
                        <?= e($ev['venue'] ?: 'Campus Venue') ?>
                        <?php if ($deps > 0): ?>
                          • <span style="color: var(--silver-metallic);"><?= (int)$ev['registration_count'] ?> reg(s)</span>
                        <?php endif; ?>
                      </div>
                    </td>
                    <td style="font-size: 0.82rem; color: var(--silver-metallic);"><?= e($ev['category']) ?></td>
                    <td>
                      <div style="font-weight: 800; color: #FFF;"><?= formatCurrency($ev['fee']) ?></div>
                      <div style="font-size: 0.72rem; color: var(--text-muted); text-transform: uppercase;"><?= $feeModelLabel ?></div>
                    </td>
                    <td style="font-size: 0.84rem;"><?= (int)$ev['min_team'] ?>–<?= (int)$ev['max_team'] ?></td>
                    <td>
                      <span class="badge-tag <?= $isActive ? 'approved' : 'rejected' ?>">
                        <?= $isActive ? 'Active' : 'Inactive' ?>
                      </span>
                    </td>
                    <td style="text-align: right; white-space: nowrap;">
                      <div style="display: inline-flex; align-items: center; gap: 0.35rem;">
                        <a href="<?= url('admin/events/' . (int)$ev['id']) ?>" class="btn btn-surface btn-sm" style="padding: 0.25rem 0.55rem; font-size: 0.74rem;" title="Edit full specifications">
                          Edit
                        </a>

                        <form action="<?= url('admin/events/' . (int)$ev['id'] . '/toggle') ?>" method="POST" style="display: inline;">
                          <?= csrf_field() ?>
                          <button type="submit" class="btn btn-sm" style="padding: 0.25rem 0.55rem; font-size: 0.74rem; <?= $isActive ? 'background: rgba(217,119,6,0.18); color: #FBBF24; border: 1px solid rgba(217,119,6,0.4);' : 'background: rgba(56,161,105,0.2); color: #68D391; border: 1px solid rgba(56,161,105,0.45);' ?>">
                            <?= $isActive ? 'Deactivate' : 'Activate' ?>
                          </button>
                        </form>

                        <?php if ($deps === 0): ?>
                          <button type="button"
                                  onclick="openDeleteEventModal(<?= (int)$ev['id'] ?>, <?= htmlspecialchars(json_encode($ev['name']), ENT_QUOTES) ?>, <?= htmlspecialchars(json_encode($ev['code']), ENT_QUOTES) ?>)"
                                  class="btn btn-sm"
                                  style="padding: 0.25rem 0.55rem; font-size: 0.74rem; background: rgba(224,82,82,0.16); color: #FCA5A5; border: 1px solid rgba(224,82,82,0.4);"
                                  title="Permanently delete unused event">
                            Delete
                          </button>
                        <?php else: ?>
                          <span title="Protected: <?= $deps ?> linked record(s) exist. Use Deactivate instead."
                                style="padding: 0.24rem 0.5rem; font-size: 0.7rem; border-radius: 4px; background: rgba(142,149,165,0.12); color: var(--text-muted); border: 1px solid var(--border-subtle); cursor: not-allowed;">
                            Locked
                          </span>
                        <?php endif; ?>
                      </div>
                    </td>
                  </tr>
                <?php endforeach; ?>
              <?php endif; ?>
            </tbody>
          </table>
        </div>
      </div>
    </div>

    <!-- Right Column: Add New Event Form -->
    <div class="lg:col-span-1 panel">
      <div class="panel-header">
        <div class="panel-title">+ Add New Event</div>
      </div>
      <div class="panel-body">
        <form action="<?= url('admin/events') ?>" method="POST">
          <?= csrf_field() ?>

          <div class="form-group">
            <label class="form-label" for="code">Event Code <span class="req">*</span></label>
            <input type="text" id="code" name="code" class="form-control" placeholder="e.g. A27-AAK-ROBOWAR" pattern="[A-Za-z0-9\-_]{3,30}" required style="text-transform: uppercase;">
          </div>

          <div class="form-group">
            <label class="form-label" for="name">Event Title <span class="req">*</span></label>
            <input type="text" id="name" name="name" class="form-control" placeholder="e.g. RoboWars: Combat Arena" required>
          </div>

          <div class="form-group">
            <label class="form-label" for="category">Track / Category <span class="req">*</span></label>
            <select id="category" name="category" class="form-control" required onchange="toggleCustomCat(this.value)">
              <option value="Aakriti (Technical)">Aakriti (Technical)</option>
              <option value="Aarohan (Non-Technical)">Aarohan (Non-Technical)</option>
              <option value="Aavinya (Open Events)">Aavinya (Open Events)</option>
              <option value="__custom__">+ Custom Category...</option>
            </select>
          </div>

          <div class="form-group" id="customCategoryWrap" style="display: none;">
            <label class="form-label" for="custom_category">Custom Category Name <span class="req">*</span></label>
            <input type="text" id="custom_category" name="custom_category" class="form-control" placeholder="e.g. Workshops (Special)">
          </div>

          <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 0.75rem;">
            <div class="form-group">
              <label class="form-label" for="fee">Fee (INR) <span class="req">*</span></label>
              <input type="number" step="1" min="0" id="fee" name="fee" class="form-control" placeholder="100" required>
            </div>
            <div class="form-group">
              <label class="form-label" for="fee_model">Pricing Model <span class="req">*</span></label>
              <select id="fee_model" name="fee_model" class="form-control" required>
                <option value="per_team">Per Team (Flat)</option>
                <option value="per_person">Per Person (Head)</option>
              </select>
            </div>
          </div>

          <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 0.75rem;">
            <div class="form-group">
              <label class="form-label" for="min_team">Min Members</label>
              <input type="number" min="1" max="20" id="min_team" name="min_team" value="1" class="form-control" required>
            </div>
            <div class="form-group">
              <label class="form-label" for="max_team">Max Members</label>
              <input type="number" min="1" max="20" id="max_team" name="max_team" value="1" class="form-control" required>
            </div>
          </div>

          <div style="display: grid; grid-template-columns: 1.3fr 0.7fr; gap: 0.75rem;">
            <div class="form-group">
              <label class="form-label" for="venue">Campus Venue</label>
              <input type="text" id="venue" name="venue" class="form-control" placeholder="Auditorium / Lab...">
            </div>
            <div class="form-group">
              <label class="form-label" for="status">Initial Status</label>
              <select id="status" name="status" class="form-control">
                <option value="active">Active</option>
                <option value="inactive">Inactive</option>
              </select>
            </div>
          </div>

          <div class="form-group">
            <label class="form-label" for="description">Short Description <span class="req">*</span></label>
            <textarea id="description" name="description" class="form-control" placeholder="Brief synopsis of event challenge..." required style="min-height: 70px;"></textarea>
          </div>

          <div class="form-group">
            <label class="form-label" for="rules">Official Rules &amp; Eligibility</label>
            <textarea id="rules" name="rules" class="form-control" placeholder="Rules, permitted tools, round breakdown..." style="min-height: 70px;"></textarea>
          </div>

          <button type="submit" class="btn btn-gold btn-block">
            Create Event Record
          </button>
        </form>
      </div>
    </div>

  </div>
</div>

<!-- Secure Delete Event Confirmation Modal -->
<div id="deleteEventModal" style="display: none; position: fixed; inset: 0; background: rgba(8,9,12,0.82); backdrop-filter: blur(4px); z-index: 1000; align-items: center; justify-content: center; padding: 1rem;">
  <div class="panel" style="max-width: 440px; width: 100%; border: 1px solid rgba(224,82,82,0.5);">
    <div class="panel-header" style="border-bottom-color: rgba(224,82,82,0.25);">
      <div class="panel-title" style="color: #FCA5A5;">Confirm Permanent Event Deletion</div>
      <button type="button" onclick="closeDeleteEventModal()" style="background: none; border: none; color: var(--text-muted); font-size: 1.25rem; cursor: pointer;">&times;</button>
    </div>
    <div class="panel-body">
      <p style="font-size: 0.9rem; color: var(--text-secondary); margin-bottom: 0.75rem;">
        You are about to permanently delete <strong id="delEvtName" style="color: #FFF;"></strong> (<code id="delEvtCode" style="color: var(--gold-primary);"></code>).
      </p>
      <div style="background: rgba(224,82,82,0.1); border: 1px solid rgba(224,82,82,0.3); padding: 0.75rem; border-radius: 5px; font-size: 0.8rem; color: #FCA5A5; margin-bottom: 1.15rem;">
        This action cannot be undone and will be logged in the institutional audit trail.
      </div>
      <form id="deleteEventForm" method="POST" action="" style="display: flex; justify-content: flex-end; gap: 0.6rem;">
        <?= csrf_field() ?>
        <button type="button" onclick="closeDeleteEventModal()" class="btn btn-surface btn-sm">Cancel</button>
        <button type="submit" class="btn btn-sm" style="background: #DC2626; color: #FFF; font-weight: 700;">Delete Permanently</button>
      </form>
    </div>
  </div>
</div>

<script>
function toggleCustomCat(val) {
  var wrap = document.getElementById('customCategoryWrap');
  var inp = document.getElementById('custom_category');
  if (val === '__custom__') {
    wrap.style.display = 'block';
    inp.required = true;
  } else {
    wrap.style.display = 'none';
    inp.required = false;
  }
}

function filterEventsTable() {
  var q = (document.getElementById('evtSearchInput').value || '').toLowerCase().trim();
  var st = document.getElementById('evtStatusFilter').value;
  var cat = document.getElementById('evtCatFilter').value;
  var rows = document.querySelectorAll('#eventsAdminTable tbody tr.event-row');
  rows.forEach(function(row) {
    var matchSearch = !q || row.getAttribute('data-search').indexOf(q) !== -1;
    var matchStatus = st === 'all' || row.getAttribute('data-status') === st;
    var matchCat = cat === 'all' || row.getAttribute('data-cat') === cat;
    row.style.display = (matchSearch && matchStatus && matchCat) ? '' : 'none';
  });
}

function openDeleteEventModal(id, name, code) {
  document.getElementById('delEvtName').textContent = name;
  document.getElementById('delEvtCode').textContent = code;
  document.getElementById('deleteEventForm').action = '<?= url('admin/events') ?>/' + id + '/delete';
  document.getElementById('deleteEventModal').style.display = 'flex';
}

function closeDeleteEventModal() {
  document.getElementById('deleteEventModal').style.display = 'none';
}
</script>
