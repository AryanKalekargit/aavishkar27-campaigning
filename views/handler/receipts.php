<div>
  <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 1rem; margin-bottom: 1.5rem;">
    <div>
      <div class="label-tracking" style="color: var(--gold-primary); margin-bottom: 0.25rem;">FINANCIAL RECORDS</div>
      <h1>Receipts Ledger</h1>
      <p>Master archive of all issued Aavishkar’27 registration receipts.</p>
    </div>
  </div>

  <div class="panel" style="margin-bottom: 1.5rem;">
    <div class="panel-body" style="padding: 1rem 1.25rem;">
      <form action="<?= url('handler/receipts') ?>" method="GET" style="display: flex; gap: 1rem; flex-wrap: wrap; align-items: center;">
        <div style="flex: 1; min-width: 250px;">
          <input type="text" name="search" class="form-control" placeholder="Search receipt number, participant name, UTR..." value="<?= e($search ?? '') ?>">
        </div>
        <button type="submit" class="btn btn-surface btn-sm">Search</button>
        <?php if (!empty($search)): ?>
          <a href="<?= url('handler/receipts') ?>" class="btn btn-surface btn-sm" style="color: var(--text-muted);">Reset</a>
        <?php endif; ?>
      </form>
    </div>
  </div>

  <div class="panel">
    <div class="panel-body" style="padding: 0;">
      <?php if (empty($receipts)): ?>
        <div style="padding: 3rem; text-align: center; color: var(--text-muted);">
          No receipts found matching your query.
        </div>
      <?php else: ?>
        <!-- Mobile Cards View -->
        <div class="sm:hidden divide-y divide-border-dark/60">
          <?php foreach ($receipts as $rec): ?>
            <div class="p-4 space-y-2 bg-surface-card">
              <div class="flex items-center justify-between">
                <span class="font-mono text-accent-gold font-bold text-xs"><?= e($rec['receipt_number']) ?></span>
                <span class="badge-tag <?= $rec['status'] === 'issued' ? 'approved' : 'voided' ?> text-[10px]"><?= strtoupper(e($rec['status'])) ?></span>
              </div>
              <div>
                <div class="font-headline font-bold text-sm text-text-on-dark-heading"><?= e($rec['participant_name']) ?></div>
                <div class="text-xs text-text-muted mt-0.5"><?= e($rec['participant_institution']) ?></div>
              </div>
              <div class="flex items-center justify-between pt-2 border-t border-border-dark/40 text-xs">
                <div>
                  <span class="font-bold text-text-on-dark-heading"><?= formatCurrency($rec['total_amount']) ?></span>
                  <span class="text-text-muted text-[11px] block">Issued by <?= e($rec['issuer_name']) ?></span>
                </div>
                <a href="<?= url('handler/receipts/' . $rec['id']) ?>" class="btn btn-gold btn-sm" style="padding: 0.35rem 0.85rem;">
                  View Voucher &rarr;
                </a>
              </div>
            </div>
          <?php endforeach; ?>
        </div>

        <!-- Desktop Table View -->
        <div class="hidden sm:block table-responsive">
          <table class="table-custom">
            <thead>
              <tr>
                <th>Receipt No.</th>
                <th>Participant</th>
                <th>Institution</th>
                <th>Payment Ref</th>
                <th>Issuer</th>
                <th>Amount</th>
                <th>Status</th>
                <th>Date</th>
                <th style="text-align: right;">Action</th>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($receipts as $rec): ?>
                <tr>
                  <td style="font-family: monospace; color: var(--gold-primary); font-weight: 700;"><?= e($rec['receipt_number']) ?></td>
                  <td style="font-weight: 600; color: #FFF;"><?= e($rec['participant_name']) ?></td>
                  <td style="font-size: 0.85rem;"><?= e($rec['participant_institution']) ?></td>
                  <td style="font-family: monospace; font-size: 0.82rem; color: var(--silver-metallic);"><?= e($rec['payment_reference']) ?> (<?= e($rec['payment_method']) ?>)</td>
                  <td style="font-size: 0.85rem;"><?= e($rec['issuer_name']) ?> (<?= ucfirst(e($rec['issuer_role'])) ?>)</td>
                  <td style="font-weight: 800; color: #FFF;"><?= formatCurrency($rec['total_amount']) ?></td>
                  <td>
                    <span class="badge-tag <?= $rec['status'] === 'issued' ? 'approved' : 'voided' ?>"><?= strtoupper(e($rec['status'])) ?></span>
                  </td>
                  <td style="font-size: 0.82rem; color: var(--text-muted);"><?= formatDate($rec['created_at'], 'd M, h:i A') ?></td>
                  <td style="text-align: right;">
                    <a href="<?= url('handler/receipts/' . $rec['id']) ?>" class="btn btn-surface btn-sm" style="padding: 0.25rem 0.65rem;">
                      View Voucher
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
