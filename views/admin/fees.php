<div>
  <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 1rem; margin-bottom: 2rem;">
    <div>
      <div class="label-tracking" style="color: var(--gold-primary); margin-bottom: 0.25rem;">FINANCIAL GOVERNANCE</div>
      <h1>Fee Configuration & Audit Policy</h1>
      <p>Institutional fee schedules, snapshot preservation architecture, and transaction integrity policies.</p>
    </div>
  </div>

  <!-- Snapshot Architecture Explanation Card -->
  <div class="panel" style="border-left: 4px solid var(--gold-primary);">
    <div class="panel-body">
      <div style="display: flex; gap: 1rem; align-items: flex-start;">
        <svg style="width:28px;height:28px;color:var(--gold-primary);flex-shrink:0;" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7-4a1 1 0 11-2 0 1 1 0 012 0zM9 9a1 1 0 000 2v3a1 1 0 001 1h1a1 1 0 100-2v-3a1 1 0 00-1-1H9z" clip-rule="evenodd"></path></svg>
        <div>
          <div style="font-size: 1rem; font-weight: 700; color: #FFF; margin-bottom: 0.35rem;">Historical Fee Snapshot Preservation Guarantee</div>
          <p style="margin: 0; color: var(--text-supporting); font-size: 0.88rem; line-height: 1.6;">
            Aavishkar’27 enforces an immutable financial policy: whenever an event fee is modified, existing participant receipts and accounting ledgers <strong>never rewrite historical totals</strong>. Each registration record binds an immutable <code>fee_snapshot</code> captured at the exact moment of issuance. All past transactions reconcile with the bank statement forever.
          </p>
        </div>
      </div>
    </div>
  </div>

  <!-- Current Fee Table -->
  <div class="panel">
    <div class="panel-header">
      <div class="panel-title">Current Authoritative Event Fee Schedule</div>
    </div>
    <div class="panel-body" style="padding: 0;">
      <div class="table-responsive">
        <table class="table-custom">
          <thead>
            <tr>
              <th>Event Code</th>
              <th>Event Title</th>
              <th>Category</th>
              <th>Current Rate</th>
              <th>Team Allowance</th>
              <th>Status</th>
              <th style="text-align: right;">Modify Rate</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($events as $ev): ?>
              <tr>
                <td style="font-family: monospace; color: var(--gold-primary); font-weight: 700;"><?= e($ev['code']) ?></td>
                <td style="font-weight: 700; color: #FFF;"><?= e($ev['name']) ?></td>
                <td style="color: var(--silver-metallic); font-size: 0.85rem;"><?= e($ev['category']) ?></td>
                <td style="font-size: 1.1rem; font-weight: 800; color: #FFF;"><?= formatCurrency($ev['fee']) ?></td>
                <td style="font-size: 0.85rem;"><?= $ev['min_team'] ?>–<?= $ev['max_team'] ?> member(s)</td>
                <td><span class="badge-tag <?= $ev['status'] === 'active' ? 'approved' : 'rejected' ?>"><?= ucfirst(e($ev['status'])) ?></span></td>
                <td style="text-align: right;">
                  <a href="<?= url('admin/events/' . $ev['id']) ?>" class="btn btn-surface btn-sm" style="padding: 0.2rem 0.6rem;">
                    Update Fee
                  </a>
                </td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>

</div>
