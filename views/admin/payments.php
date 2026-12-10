<div>
  <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 1rem; margin-bottom: 2rem;">
    <div>
      <div class="label-tracking" style="color: var(--gold-primary); margin-bottom: 0.25rem;">TREASURY & AUDIT</div>
      <h1>Payment Reconciliation Ledger</h1>
      <p>Log of incoming transactions, claimed bank UTR references, verification states, and reconciliation timestamps.</p>
    </div>
  </div>

  <!-- Filters -->
  <div class="panel" style="margin-bottom: 1.5rem;">
    <div class="panel-body" style="padding: 1.25rem;">
      <form action="<?= url('admin/payments') ?>" method="GET" style="display: flex; gap: 1rem; flex-wrap: wrap; align-items: flex-end;">
        <div style="flex: 1; min-width: 220px;">
          <label class="form-label">Search Transaction / Participant</label>
          <input type="text" name="search" class="form-control" placeholder="Search Tx Code, UTR, Name..." value="<?= e($filters['search'] ?? '') ?>">
        </div>
        <div style="min-width: 170px;">
          <label class="form-label">Verification Status</label>
          <select name="status" class="form-control">
            <option value="">-- All Statuses --</option>
            <option value="verified" <?= ($filters['status'] ?? '') === 'verified' ? 'selected' : '' ?>>Verified</option>
            <option value="pending" <?= ($filters['status'] ?? '') === 'pending' ? 'selected' : '' ?>>Pending</option>
            <option value="failed" <?= ($filters['status'] ?? '') === 'failed' ? 'selected' : '' ?>>Failed / Cancelled</option>
          </select>
        </div>
        <button type="submit" class="btn btn-gold btn-sm">Filter</button>
        <?php if (!empty($filters['search']) || !empty($filters['status'])): ?>
          <a href="<?= url('admin/payments') ?>" class="btn btn-surface btn-sm">Reset</a>
        <?php endif; ?>
      </form>
    </div>
  </div>

  <div class="panel">
    <div class="panel-body" style="padding: 0;">
      <?php if (empty($payments)): ?>
        <div style="padding: 3.5rem; text-align: center; color: var(--text-muted);">
          No payment records found matching criteria.
        </div>
      <?php else: ?>
        <div class="table-responsive">
          <table class="table-custom">
            <thead>
              <tr>
                <th>Tx Code</th>
                <th>Participant</th>
                <th>Institution</th>
                <th>Mode</th>
                <th>Transaction UTR</th>
                <th>Amount</th>
                <th>Status</th>
                <th>Verified By</th>
                <th>Created At</th>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($payments as $p): ?>
                <tr>
                  <td style="font-family: monospace; color: var(--gold-primary); font-weight: 700;"><?= e($p['transaction_code']) ?></td>
                  <td style="font-weight: 700; color: #FFF;"><?= e($p['participant_name']) ?></td>
                  <td style="font-size: 0.85rem;"><?= e($p['institution']) ?></td>
                  <td><span class="badge-tag gold"><?= e($p['payment_method']) ?></span></td>
                  <td style="font-family: monospace; font-size: 0.85rem; color: var(--silver-metallic);"><?= e($p['payment_reference']) ?></td>
                  <td style="font-size: 1.05rem; font-weight: 800; color: #FFF;"><?= formatCurrency($p['amount']) ?></td>
                  <td>
                    <span class="badge-tag <?= $p['status'] === 'verified' ? 'approved' : ($p['status'] === 'failed' ? 'rejected' : 'pending') ?>">
                      <?= ucfirst(e($p['status'])) ?>
                    </span>
                  </td>
                  <td style="font-size: 0.82rem; color: var(--text-supporting);"><?= e($p['verified_by_name'] ?? 'Pending') ?></td>
                  <td style="font-size: 0.82rem; color: var(--text-muted);"><?= formatDate($p['created_at']) ?></td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      <?php endif; ?>
    </div>
  </div>
</div>
