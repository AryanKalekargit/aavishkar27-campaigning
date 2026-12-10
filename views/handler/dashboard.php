<div>
  <div style="display: flex; justify-content: space-between; align-items: flex-start; flex-wrap: wrap; gap: 1rem; margin-bottom: 2rem;">
    <div>
      <div class="label-tracking" style="color: var(--gold-primary); margin-bottom: 0.25rem;">VERIFICATION DESK</div>
      <h1>Event Handler Operations</h1>
      <p>Audit online submissions, verify banking UTRs, inspect duplicate flags, and issue official symposium receipts.</p>
    </div>
    <div>
      <a href="<?= url('handler/pending') ?>" class="btn btn-gold" style="font-size: 0.92rem; padding: 0.75rem 1.75rem;">
        <svg style="width:18px;height:18px;" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7-4a1 1 0 11-2 0 1 1 0 012 0zM9 9a1 1 0 000 2v3a1 1 0 001 1h1a1 1 0 100-2v-3a1 1 0 00-1-1H9z" clip-rule="evenodd"></path></svg>
        OPEN REVIEW QUEUE (<?= $metrics['pending'] ?>)
      </a>
    </div>
  </div>

  <!-- Metric Cards (Live Real DB Counts) -->
  <div class="metric-grid">
    <div class="metric-card <?= $metrics['pending'] > 0 ? 'warning' : 'gold' ?>">
      <div class="metric-label">Pending Submissions</div>
      <div class="metric-value"><?= number_format($metrics['pending']) ?></div>
      <div class="metric-sub">Awaiting verification</div>
    </div>

    <div class="metric-card <?= $metrics['duplicates'] > 0 ? 'danger' : '' ?>">
      <div class="metric-label">Duplicate Warnings</div>
      <div class="metric-value"><?= number_format($metrics['duplicates']) ?></div>
      <div class="metric-sub">Flagged for inspection</div>
    </div>

    <div class="metric-card success">
      <div class="metric-label">Approved Entries</div>
      <div class="metric-value"><?= number_format($metrics['approved']) ?></div>
      <div class="metric-sub">Confirmed participants</div>
    </div>

    <div class="metric-card">
      <div class="metric-label">Rejected Submissions</div>
      <div class="metric-value"><?= number_format($metrics['rejected']) ?></div>
      <div class="metric-sub">Incomplete/invalid claims</div>
    </div>

    <div class="metric-card gold">
      <div class="metric-label">Receipts Issued</div>
      <div class="metric-value"><?= number_format($metrics['receipts']) ?></div>
      <div class="metric-sub">Official documents</div>
    </div>
  </div>

  <!-- Pending Review Table -->
  <div class="panel">
    <div class="panel-header">
      <div class="panel-title">
        <svg style="width:18px;height:18px;color:var(--gold-primary);" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7-4a1 1 0 11-2 0 1 1 0 012 0zM9 9a1 1 0 000 2v3a1 1 0 001 1h1a1 1 0 100-2v-3a1 1 0 00-1-1H9z" clip-rule="evenodd"></path></svg>
        Pending Review Queue
      </div>
      <a href="<?= url('handler/pending') ?>" class="btn btn-surface btn-sm">View Full Queue</a>
    </div>
    <div class="panel-body" style="padding: 0;">
      <?php if (empty($pendingSubmissions)): ?>
        <div style="padding: 3rem; text-align: center; color: var(--text-muted);">
          All submitted online registrations have been verified! The queue is clean.
        </div>
      <?php else: ?>
        <div class="table-responsive">
          <table class="table-custom">
            <thead>
              <tr>
                <th>Reference</th>
                <th>Participant</th>
                <th>Institution</th>
                <th>Events</th>
                <th>Fee</th>
                <th>Payment Ref</th>
                <th>Duplicate Status</th>
                <th style="text-align: right;">Action</th>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($pendingSubmissions as $sub): ?>
                <tr>
                  <td style="font-family: monospace; color: var(--gold-primary); font-weight: 700;"><?= e($sub['reference_code']) ?></td>
                  <td style="font-weight: 600; color: #FFF;"><?= e($sub['full_name']) ?></td>
                  <td style="font-size: 0.85rem;"><?= e($sub['institution']) ?></td>
                  <td style="font-size: 0.85rem; max-width: 220px; overflow: hidden; text-overflow: ellipsis; white-space: nowrap;"><?= e($sub['event_names']) ?></td>
                  <td style="font-weight: 700; color: #FFF;"><?= formatCurrency($sub['total_fee']) ?></td>
                  <td style="font-family: monospace; font-size: 0.82rem;"><?= e($sub['payment_reference']) ?></td>
                  <td>
                    <?php if ($sub['duplicate_flag']): ?>
                      <span class="badge-tag rejected" title="<?= e($sub['duplicate_details']) ?>">Duplicate Warning</span>
                    <?php else: ?>
                      <span class="badge-tag approved">Unique Entry</span>
                    <?php endif; ?>
                  </td>
                  <td style="text-align: right;">
                    <a href="<?= url('handler/pending/' . $sub['id']) ?>" class="btn btn-gold btn-sm" style="padding: 0.25rem 0.75rem;">
                      Review Details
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

  <!-- Operational Audit Trail Module -->
  <div class="panel">
    <div class="panel-header">
      <div class="panel-title">Recent Operational Actions</div>
      <a href="<?= url('handler/audit') ?>" class="label-tracking" style="color: var(--gold-primary); text-decoration: none;">Full Audit Log</a>
    </div>
    <div class="panel-body" style="padding: 0;">
      <div class="table-responsive">
        <table class="table-custom">
          <thead>
            <tr>
              <th>Action</th>
              <th>Responsible User</th>
              <th>Entity</th>
              <th>Details</th>
              <th>Timestamp</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($auditLogs as $log): ?>
              <tr>
                <td><span class="badge-tag gold"><?= e($log['action']) ?></span></td>
                <td style="font-weight: 600; color: #FFF;"><?= e($log['user_name'] ?? 'System') ?> (<?= ucfirst(e($log['user_role'] ?? 'automated')) ?>)</td>
                <td style="font-family: monospace; font-size: 0.82rem; color: var(--silver-metallic);"><?= e($log['entity_type']) ?> #<?= e($log['entity_id']) ?></td>
                <td style="font-size: 0.85rem; color: var(--text-supporting);"><?= e($log['details']) ?></td>
                <td style="font-size: 0.82rem; color: var(--text-muted);"><?= formatDate($log['created_at']) ?></td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>

</div>
