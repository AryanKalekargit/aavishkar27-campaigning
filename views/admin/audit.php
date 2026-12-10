<div>
  <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 1rem; margin-bottom: 2rem;">
    <div>
      <div class="label-tracking" style="color: var(--gold-primary); margin-bottom: 0.25rem;">FORENSIC COMPLIANCE</div>
      <h1>Institutional Audit Trail</h1>
      <p>Immutable event log recording all user authorizations, registrations, fee modifications, and payment reviews.</p>
    </div>
  </div>

  <div class="panel" style="margin-bottom: 1.5rem;">
    <div class="panel-body" style="padding: 1.25rem;">
      <form action="<?= url('admin/audit') ?>" method="GET" style="display: flex; gap: 1rem; flex-wrap: wrap;">
        <div style="flex: 1; min-width: 250px;">
          <input type="text" name="search" class="form-control" placeholder="Search by action, operator, entity, or keyword..." value="<?= e($search ?? '') ?>">
        </div>
        <button type="submit" class="btn btn-gold btn-sm">Filter Audit Log</button>
        <?php if (!empty($search)): ?>
          <a href="<?= url('admin/audit') ?>" class="btn btn-surface btn-sm">Clear</a>
        <?php endif; ?>
      </form>
    </div>
  </div>

  <div class="panel">
    <div class="panel-body" style="padding: 0;">
      <div class="table-responsive">
        <table class="table-custom">
          <thead>
            <tr>
              <th>Log ID</th>
              <th>Action Event</th>
              <th>Staff Member</th>
              <th>Target Entity</th>
              <th>IP Address</th>
              <th>Audit Narrative</th>
              <th>Timestamp</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($logs as $log): ?>
              <tr>
                <td style="font-family: monospace; color: var(--text-muted);">#<?= e($log['id']) ?></td>
                <td><span class="badge-tag gold"><?= e($log['action']) ?></span></td>
                <td>
                  <div style="font-weight: 700; color: #FFF;"><?= e($log['user_name'] ?? 'System Process') ?></div>
                  <div style="font-size: 0.75rem; color: var(--silver-metallic);"><?= ucfirst(e($log['user_role'] ?? 'automated')) ?></div>
                </td>
                <td style="font-family: monospace; font-size: 0.85rem; color: var(--silver-metallic);">
                  <?= e($log['entity_type']) ?> #<?= e($log['entity_id']) ?>
                </td>
                <td style="font-family: monospace; font-size: 0.8rem; color: var(--text-muted);"><?= e($log['ip_address']) ?></td>
                <td style="font-size: 0.88rem; color: var(--text-supporting); max-width: 320px;"><?= e($log['details']) ?></td>
                <td style="font-size: 0.82rem; color: var(--text-muted); white-space: nowrap;"><?= formatDate($log['created_at']) ?></td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>
</div>
