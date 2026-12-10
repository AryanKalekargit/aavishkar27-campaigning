<?php
$isStandardCat = in_array($event['category'], ['Aakriti (Technical)', 'Aarohan (Non-Technical)', 'Aavinya (Open Events)'], true);
$deps = (int)($dependencyCount ?? 0);
$isActive = ($event['status'] ?? 'active') === 'active';
?>
<div style="max-width: 820px; margin: 0 auto;">

  <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 1rem; margin-bottom: 2rem;">
    <div>
      <div class="label-tracking" style="color: var(--gold-primary); margin-bottom: 0.25rem;">EVENT CONFIGURATION</div>
      <h1><?= e($event['name']) ?></h1>
      <p style="font-family: monospace; color: var(--silver-metallic);"><?= e($event['code']) ?></p>
    </div>
    <div style="display: flex; gap: 0.65rem; align-items: center;">
      <form action="<?= url('admin/events/' . (int)$event['id'] . '/toggle') ?>" method="POST" style="display: inline;">
        <?= csrf_field() ?>
        <input type="hidden" name="redirect_to" value="detail">
        <button type="submit" class="btn btn-sm" style="<?= $isActive ? 'background: rgba(217,119,6,0.2); color: #FBBF24; border: 1px solid rgba(217,119,6,0.45);' : 'background: rgba(56,161,105,0.2); color: #68D391; border: 1px solid rgba(56,161,105,0.45);' ?>">
          <?= $isActive ? 'Set Inactive (Pause)' : 'Set Active (Publish)' ?>
        </button>
      </form>
      <a href="<?= url('admin/events') ?>" class="btn btn-surface btn-sm">Back to Events List</a>
    </div>
  </div>

  <!-- Event Stats Strip -->
  <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1rem; margin-bottom: 1.5rem;">
    <div class="metric-card gold">
      <div class="metric-label">Confirmed Registrations</div>
      <div class="metric-value"><?= number_format($stats['total_registrations'] ?? 0) ?></div>
      <div class="metric-sub">Active approved entries for this event</div>
    </div>
    <div class="metric-card success">
      <div class="metric-label">Total Revenue Generated</div>
      <div class="metric-value"><?= formatCurrency($stats['total_revenue'] ?? 0) ?></div>
      <div class="metric-sub">Historical revenue collected</div>
    </div>
  </div>

  <div class="panel" style="margin-bottom: 1.5rem;">
    <div class="panel-header">
      <div class="panel-title">Edit Event Specifications</div>
      <span class="badge-tag <?= $isActive ? 'approved' : 'rejected' ?>"><?= strtoupper(e($event['status'])) ?></span>
    </div>
    <div class="panel-body">
      <form action="<?= url('admin/events/' . (int)$event['id']) ?>" method="POST">
        <?= csrf_field() ?>

        <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1.25rem;">
          <div class="form-group">
            <label class="form-label" for="name">Event Name <span class="req">*</span></label>
            <input type="text" id="name" name="name" class="form-control" value="<?= e($event['name']) ?>" required>
          </div>

          <div class="form-group">
            <label class="form-label" for="category">Category <span class="req">*</span></label>
            <select id="category" name="category" class="form-control" required onchange="toggleEditCustomCat(this.value)">
              <option value="Aakriti (Technical)" <?= $event['category'] === 'Aakriti (Technical)' ? 'selected' : '' ?>>Aakriti (Technical)</option>
              <option value="Aarohan (Non-Technical)" <?= $event['category'] === 'Aarohan (Non-Technical)' ? 'selected' : '' ?>>Aarohan (Non-Technical)</option>
              <option value="Aavinya (Open Events)" <?= $event['category'] === 'Aavinya (Open Events)' ? 'selected' : '' ?>>Aavinya (Open Events)</option>
              <option value="__custom__" <?= !$isStandardCat ? 'selected' : '' ?>>+ Custom Category...</option>
            </select>
          </div>

          <div class="form-group" id="editCustomCatWrap" style="grid-column: 1 / -1; display: <?= !$isStandardCat ? 'block' : 'none' ?>;">
            <label class="form-label" for="custom_category">Custom Category Name <span class="req">*</span></label>
            <input type="text" id="custom_category" name="custom_category" class="form-control" value="<?= !$isStandardCat ? e($event['category']) : '' ?>" <?= !$isStandardCat ? 'required' : '' ?>>
          </div>

          <div class="form-group">
            <label class="form-label" for="fee">Configured Fee (INR) <span class="req">*</span></label>
            <input type="number" step="1" min="0" id="fee" name="fee" class="form-control" value="<?= e($event['fee']) ?>" required>
            <small style="color: var(--text-muted); font-size: 0.75rem;">Applies to new registrations; past receipts use fee snapshots.</small>
          </div>

          <div class="form-group">
            <label class="form-label" for="fee_model">Pricing Model <span class="req">*</span></label>
            <select id="fee_model" name="fee_model" class="form-control" required>
              <option value="per_team" <?= ($event['fee_model'] ?? 'per_team') === 'per_team' ? 'selected' : '' ?>>Per Team (Flat Team Fee)</option>
              <option value="per_person" <?= ($event['fee_model'] ?? 'per_team') === 'per_person' ? 'selected' : '' ?>>Per Person (Per Member Head)</option>
            </select>
          </div>

          <div class="form-group">
            <label class="form-label" for="min_team">Minimum Team Size</label>
            <input type="number" min="1" max="20" id="min_team" name="min_team" class="form-control" value="<?= (int)$event['min_team'] ?>" required>
          </div>

          <div class="form-group">
            <label class="form-label" for="max_team">Maximum Team Size</label>
            <input type="number" min="1" max="20" id="max_team" name="max_team" class="form-control" value="<?= (int)$event['max_team'] ?>" required>
          </div>

          <div class="form-group">
            <label class="form-label" for="venue">Assigned Campus Venue</label>
            <input type="text" id="venue" name="venue" class="form-control" value="<?= e($event['venue']) ?>">
          </div>

          <div class="form-group">
            <label class="form-label" for="status">Event Status <span class="req">*</span></label>
            <select id="status" name="status" class="form-control" required>
              <option value="active" <?= $isActive ? 'selected' : '' ?>>Active (Accepting Registrations)</option>
              <option value="inactive" <?= !$isActive ? 'selected' : '' ?>>Inactive (Paused / Hidden)</option>
            </select>
          </div>

          <div class="form-group" style="grid-column: 1 / -1;">
            <label class="form-label" for="description">Event Description <span class="req">*</span></label>
            <textarea id="description" name="description" class="form-control" required style="min-height: 80px;"><?= e($event['description']) ?></textarea>
          </div>

          <div class="form-group" style="grid-column: 1 / -1;">
            <label class="form-label" for="rules">Official Rules &amp; Instructions</label>
            <textarea id="rules" name="rules" class="form-control" style="min-height: 80px;"><?= e($event['rules']) ?></textarea>
          </div>
        </div>

        <div style="margin-top: 1.5rem; display: flex; justify-content: flex-end;">
          <button type="submit" class="btn btn-gold">
            Save Event Changes
          </button>
        </div>
      </form>
    </div>
  </div>

  <!-- Danger Zone / Permanent Deletion Card -->
  <div class="panel" style="border-color: rgba(224,82,82,0.35);">
    <div class="panel-header">
      <div class="panel-title" style="color: #FCA5A5;">Archive &amp; Deletion Controls</div>
      <span class="badge-tag" style="background: rgba(224,82,82,0.12); color: #FCA5A5; border-color: rgba(224,82,82,0.3);">Admin Only</span>
    </div>
    <div class="panel-body" style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 1rem;">
      <div style="max-width: 540px;">
        <?php if ($deps > 0): ?>
          <div style="font-weight: 700; color: #FFF; font-size: 0.9rem;">Deletion Protected (<?= $deps ?> linked record(s))</div>
          <p style="font-size: 0.8rem; color: var(--text-muted); margin-top: 0.25rem;">
            This event is referenced by existing participant registrations or official receipts. To stop accepting new registrations, click <strong>Set Inactive</strong> above.
          </p>
        <?php else: ?>
          <div style="font-weight: 700; color: #FFF; font-size: 0.9rem;">Delete Unused Event</div>
          <p style="font-size: 0.8rem; color: var(--text-muted); margin-top: 0.25rem;">
            No registrations or receipts depend on this event. You may permanently remove it from the catalog.
          </p>
        <?php endif; ?>
      </div>
      <?php if ($deps === 0): ?>
        <form action="<?= url('admin/events/' . (int)$event['id'] . '/delete') ?>" method="POST" onsubmit="return confirm('Permanently delete <?= e($event['name']) ?>? This cannot be undone.');">
          <?= csrf_field() ?>
          <button type="submit" class="btn btn-sm" style="background: #DC2626; color: #FFF; font-weight: 700;">
            Delete Event Permanently
          </button>
        </form>
      <?php endif; ?>
    </div>
  </div>

</div>

<script>
function toggleEditCustomCat(val) {
  var wrap = document.getElementById('editCustomCatWrap');
  var inp = document.getElementById('custom_category');
  if (val === '__custom__') {
    wrap.style.display = 'block';
    inp.required = true;
  } else {
    wrap.style.display = 'none';
    inp.required = false;
  }
}
</script>
