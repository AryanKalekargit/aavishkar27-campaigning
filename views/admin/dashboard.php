<div>
  <div style="display: flex; justify-content: space-between; align-items: flex-start; flex-wrap: wrap; gap: 1rem; margin-bottom: 2rem;">
    <div>
      <div class="label-tracking" style="color: var(--gold-primary); margin-bottom: 0.25rem;">ADMINISTRATIVE COMMAND CENTRE</div>
      <h1>Aavishkar’27 Master Overview</h1>
      <p>Institutional oversight, revenue reconciliation, registration distribution, and operational metrics.</p>
    </div>
    <div style="display: flex; gap: 0.75rem;">
      <a href="<?= url('export/participants') ?>" class="btn btn-gold btn-sm">
        <svg style="width:14px;height:14px;" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M3 17a1 1 0 011-1h12a1 1 0 110 2H4a1 1 0 01-1-1zm3.293-7.707a1 1 0 011.414 0L9 10.586V3a1 1 0 112 0v7.586l1.293-1.293a1 1 0 111.414 1.414l-3 3a1 1 0 01-1.414 0l-3-3a1 1 0 010-1.414z" clip-rule="evenodd"></path></svg>
        Export Master CSV
      </a>
      <a href="<?= url('admin/settings') ?>" class="btn btn-surface btn-sm">Settings</a>
    </div>
  </div>

  <!-- Metric Cards (Authoritative Real DB Values) -->
  <div class="metric-grid">
    <div class="metric-card gold">
      <div class="metric-label">Total Symposium Revenue</div>
      <div class="metric-value"><?= formatCurrency($stats['total_revenue']) ?></div>
      <div class="metric-sub">Reconciled participant fees</div>
    </div>

    <div class="metric-card success">
      <div class="metric-label">Approved Event Entries</div>
      <div class="metric-value"><?= number_format($stats['total_approved']) ?></div>
      <div class="metric-sub">Total event enrollments</div>
    </div>

    <div class="metric-card">
      <div class="metric-label">Unique Participants</div>
      <div class="metric-value"><?= number_format($stats['unique_participants']) ?></div>
      <div class="metric-sub">Distinct individual students</div>
    </div>

    <div class="metric-card <?= $stats['pending_submissions'] > 0 ? 'warning' : '' ?>">
      <div class="metric-label">Pending In Queue</div>
      <div class="metric-value"><?= number_format($stats['pending_submissions']) ?></div>
      <div class="metric-sub">Submissions awaiting review</div>
    </div>

    <div class="metric-card gold">
      <div class="metric-label">Issued Receipts</div>
      <div class="metric-value"><?= number_format($stats['total_receipts']) ?></div>
      <div class="metric-sub">Official accounting vouchers</div>
    </div>
  </div>

  <!-- Event Breakdown & Route Distribution -->
  <div class="grid grid-cols-1 lg:grid-cols-3 gap-6 items-start mb-8">
    
    <!-- Event Registrations Distribution -->
    <div class="lg:col-span-2 panel">
      <div class="panel-header">
        <div class="panel-title">Enrollment Distribution by Event</div>
        <a href="<?= url('admin/events') ?>" class="btn btn-surface btn-sm">Manage Events</a>
      </div>
      <div class="panel-body" style="padding: 0;">
        <div class="table-responsive">
          <table class="table-custom">
            <thead>
              <tr>
                <th>Event Title</th>
                <th>Category</th>
                <th>Config Fee</th>
                <th>Approved Entries</th>
                <th style="text-align: right;">Total Collected</th>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($stats['by_event'] as $bev): ?>
                <tr>
                  <td style="font-weight: 700; color: #FFF;"><?= e($bev['name']) ?></td>
                  <td style="font-size: 0.85rem; color: var(--silver-metallic);"><?= e($bev['category']) ?></td>
                  <td style="font-weight: 600;"><?= formatCurrency($bev['fee']) ?></td>
                  <td>
                    <span class="badge-tag gold"><?= number_format($bev['registration_count']) ?></span>
                  </td>
                  <td style="text-align: right; font-weight: 800; color: #FFF;"><?= formatCurrency($bev['total_collected']) ?></td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      </div>
    </div>

    <!-- Route Proportion Card & Quick Actions -->
    <div class="lg:col-span-1 space-y-6">
      <div class="panel">
        <div class="panel-header">
          <div class="panel-title">Registration Channels</div>
        </div>
        <div class="panel-body">
          <div style="margin-bottom: 1.25rem;">
            <div style="display: flex; justify-content: space-between; font-size: 0.88rem; margin-bottom: 0.35rem;">
              <span style="color: var(--gold-primary); font-weight: 600;">Campaigner-Assisted:</span>
              <strong style="color: #FFF;"><?= number_format($stats['campaigner_approved']) ?></strong>
            </div>
            <div style="display: flex; justify-content: space-between; font-size: 0.88rem; margin-bottom: 0.35rem;">
              <span style="color: var(--silver-metallic); font-weight: 600;">Online Self-Service:</span>
              <strong style="color: #FFF;"><?= number_format($stats['online_approved']) ?></strong>
            </div>
          </div>

          <div style="background-color: var(--surface-secondary); padding: 1rem; border-radius: 4px; border: 1px solid var(--border-structural); font-size: 0.8rem; color: var(--text-muted); line-height: 1.5;">
            Both routes feed into the <strong>single canonical participant register</strong>. Event fees are frozen per entry via fee snapshots.
          </div>
        </div>
      </div>

      <!-- Quick Control Links -->
      <div class="panel">
        <div class="panel-header">
          <div class="panel-title">Administrative Actions</div>
        </div>
        <div class="panel-body" style="display: flex; flex-direction: column; gap: 0.65rem;">
          <a href="<?= url('admin/events') ?>" class="btn btn-surface btn-block btn-sm" style="justify-content: flex-start;">
            + Configure New Symposium Event
          </a>
          <a href="<?= url('admin/users') ?>" class="btn btn-surface btn-block btn-sm" style="justify-content: flex-start;">
            Manage Campaigner & Handler Staff
          </a>
          <a href="<?= url('admin/fees') ?>" class="btn btn-surface btn-block btn-sm" style="justify-content: flex-start;">
            Review Fee Policies & Snapshots
          </a>
          <a href="<?= url('admin/audit') ?>" class="btn btn-surface btn-block btn-sm" style="justify-content: flex-start;">
            Review System Security Logs
          </a>
        </div>
      </div>
    </div>

  </div>

  <!-- Recent Payments & Audit Grid -->
  <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1.75rem; align-items: start;">
    <!-- Recent Payments -->
    <div class="panel">
      <div class="panel-header">
        <div class="panel-title">Recent Transactions</div>
        <a href="<?= url('admin/payments') ?>" class="btn btn-surface btn-sm">Full Ledger</a>
      </div>
      <div class="panel-body" style="padding: 0;">
        <div class="table-responsive">
          <table class="table-custom">
            <thead>
              <tr>
                <th>Tx Code</th>
                <th>Participant</th>
                <th>Amount</th>
                <th>Status</th>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($recentPayments as $p): ?>
                <tr>
                  <td style="font-family: monospace; font-size: 0.82rem; color: var(--gold-primary);"><?= e($p['transaction_code']) ?></td>
                  <td style="font-weight: 600; color: #FFF;"><?= e($p['participant_name']) ?></td>
                  <td style="font-weight: 700; color: #FFF;"><?= formatCurrency($p['amount']) ?></td>
                  <td><span class="badge-tag <?= $p['status'] === 'verified' ? 'approved' : 'pending' ?>"><?= ucfirst(e($p['status'])) ?></span></td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      </div>
    </div>

    <!-- Recent Audit Logs -->
    <div class="panel">
      <div class="panel-header">
        <div class="panel-title">Security & Audit Activity</div>
        <a href="<?= url('admin/audit') ?>" class="btn btn-surface btn-sm">Audit Trail</a>
      </div>
      <div class="panel-body" style="padding: 0;">
        <div class="table-responsive">
          <table class="table-custom">
            <thead>
              <tr>
                <th>Action</th>
                <th>Staff</th>
                <th>Details</th>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($recentAudits as $a): ?>
                <tr>
                  <td><span class="badge-tag gold"><?= e($a['action']) ?></span></td>
                  <td style="font-weight: 600; color: #FFF;"><?= e($a['user_name'] ?? 'System') ?></td>
                  <td style="font-size: 0.82rem; color: var(--text-supporting); max-width: 220px; overflow: hidden; text-overflow: ellipsis; white-space: nowrap;"><?= e($a['details']) ?></td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      </div>
    </div>
  </div>

</div>
