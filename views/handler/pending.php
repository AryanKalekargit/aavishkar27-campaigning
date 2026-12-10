<div>
  <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 1rem; margin-bottom: 1.5rem;">
    <div>
      <div class="label-tracking" style="color: var(--gold-primary); margin-bottom: 0.25rem;">QUEUE AUDIT</div>
      <h1>Pending Submissions Review Queue</h1>
      <p>Verify bank transactions, inspect duplicate registrations, and approve participant entries.</p>
    </div>
  </div>

  <!-- Multi-Factor Filters Panel -->
  <div class="panel" style="margin-bottom: 1.5rem;">
    <div class="panel-body" style="padding: 1.25rem;">
      <form action="<?= url('handler/pending') ?>" method="GET" style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 1rem; align-items: flex-end;">
        <div>
          <label class="form-label">Search Query</label>
          <input type="text" name="search" class="form-control" placeholder="Ref, name, UTR..." value="<?= e($filters['search'] ?? '') ?>">
        </div>

        <div>
          <label class="form-label">Event</label>
          <select name="event_id" class="form-control">
            <option value="">-- All Events --</option>
            <?php foreach ($events as $ev): ?>
              <option value="<?= e($ev['id']) ?>" <?= ($filters['event_id'] ?? '') == $ev['id'] ? 'selected' : '' ?>><?= e($ev['name']) ?></option>
            <?php endforeach; ?>
          </select>
        </div>

        <div>
          <label class="form-label">Payment Status</label>
          <select name="payment_status" class="form-control">
            <option value="">-- All Statuses --</option>
            <option value="pending" <?= ($filters['payment_status'] ?? '') === 'pending' ? 'selected' : '' ?>>Pending Verification</option>
            <option value="verified" <?= ($filters['payment_status'] ?? '') === 'verified' ? 'selected' : '' ?>>Verified</option>
          </select>
        </div>

        <div>
          <label class="form-label">Duplicate Warning</label>
          <select name="duplicate_flag" class="form-control">
            <option value="">-- All --</option>
            <option value="1" <?= ($filters['duplicate_flag'] ?? '') === '1' ? 'selected' : '' ?>>Flagged Duplicates Only</option>
            <option value="0" <?= ($filters['duplicate_flag'] ?? '') === '0' ? 'selected' : '' ?>>Unique Entries Only</option>
          </select>
        </div>

        <div style="display: flex; gap: 0.5rem;">
          <button type="submit" class="btn btn-gold btn-sm" style="flex: 1;">Filter</button>
          <a href="<?= url('handler/pending') ?>" class="btn btn-surface btn-sm">Reset</a>
        </div>
      </form>
    </div>
  </div>

  <!-- Structured Queue Table / Cards -->
  <div class="panel">
    <div class="panel-body" style="padding: 0;">
      <?php if (empty($submissions)): ?>
        <div style="padding: 3.5rem; text-align: center; color: var(--text-muted);">
          No pending submissions match the filter criteria.
        </div>
      <?php else: ?>
        <!-- 1. Mobile Cards View (< sm) -->
        <div class="sm:hidden divide-y divide-border-dark/60">
          <?php foreach ($submissions as $sub): ?>
            <div class="p-4 space-y-3 bg-surface-card">
              <div class="flex items-center justify-between">
                <span class="font-mono text-accent-gold font-bold text-xs"><?= e($sub['reference_code']) ?></span>
                <?php if ($sub['duplicate_flag']): ?>
                  <span class="badge-tag rejected text-[10px]">Flagged Duplicate</span>
                <?php else: ?>
                  <span class="badge-tag approved text-[10px]">Unique Entry</span>
                <?php endif; ?>
              </div>

              <div>
                <div class="font-headline font-bold text-sm text-text-on-dark-heading"><?= e($sub['full_name']) ?></div>
                <div class="text-xs text-text-muted mt-0.5"><?= e($sub['institution']) ?></div>
                <div class="text-[11px] text-accent-silver mt-1 line-clamp-1"><?= e($sub['event_names']) ?></div>
              </div>

              <div class="flex items-center justify-between pt-2 border-t border-border-dark/40 text-xs">
                <div>
                  <span class="text-text-muted text-[10px] block">Fee Claimed</span>
                  <span class="font-bold text-text-on-dark-heading"><?= formatCurrency($sub['total_fee']) ?></span>
                </div>
                <a href="<?= url('handler/pending/' . $sub['id']) ?>" class="btn btn-gold btn-sm" style="padding: 0.4rem 1rem;">
                  Inspect & Verify &rarr;
                </a>
              </div>
            </div>
          <?php endforeach; ?>
        </div>

        <!-- 2. Desktop Table View -->
        <div class="hidden sm:block table-responsive">
          <table class="table-custom">
            <thead>
              <tr>
                <th>Reference</th>
                <th>Participant</th>
                <th>Institution</th>
                <th>Selected Events</th>
                <th>Claimed Amount</th>
                <th>Payment UTR</th>
                <th>Duplicate Check</th>
                <th>Submitted On</th>
                <th style="text-align: right;">Review Action</th>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($submissions as $sub): ?>
                <tr>
                  <td style="font-family: monospace; color: var(--gold-primary); font-weight: 700;"><?= e($sub['reference_code']) ?></td>
                  <td>
                    <div style="font-weight: 700; color: #FFF;"><?= e($sub['full_name']) ?></div>
                    <div style="font-size: 0.78rem; color: var(--text-muted);"><?= e($sub['mobile']) ?> • <?= e($sub['email']) ?></div>
                  </td>
                  <td style="font-size: 0.85rem;"><?= e($sub['institution']) ?></td>
                  <td style="font-size: 0.85rem; max-width: 200px;"><?= e($sub['event_names']) ?></td>
                  <td style="font-weight: 800; color: #FFF;"><?= formatCurrency($sub['total_fee']) ?></td>
                  <td style="font-family: monospace; font-size: 0.82rem; color: var(--silver-metallic);"><?= e($sub['payment_reference']) ?> (<?= e($sub['payment_method']) ?>)</td>
                  <td>
                    <?php if ($sub['duplicate_flag']): ?>
                      <span class="badge-tag rejected" title="<?= e($sub['duplicate_details']) ?>">Flagged Duplicate</span>
                    <?php else: ?>
                      <span class="badge-tag approved">Passed Clean</span>
                    <?php endif; ?>
                  </td>
                  <td style="font-size: 0.82rem; color: var(--text-muted);"><?= formatDate($sub['created_at'], 'd M, h:i A') ?></td>
                  <td style="text-align: right;">
                    <a href="<?= url('handler/pending/' . $sub['id']) ?>" class="btn btn-gold btn-sm">
                      Inspect & Verify
                    </a>
                  </td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      <?php endif; ?>
    </div>
  </div>
</div>
