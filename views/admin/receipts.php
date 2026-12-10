<div>
  <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 1rem; margin-bottom: 2rem;">
    <div>
      <div class="label-tracking" style="color: var(--gold-primary); margin-bottom: 0.25rem;">MASTER ACCOUNTING VOUCHERS</div>
      <h1>All Issued Receipts Ledger</h1>
      <p>Institutional register of all generated Aavishkar’27 financial receipts, line items, and audit voids.</p>
    </div>
  </div>

  <div class="panel" style="margin-bottom: 1.5rem;">
    <div class="panel-body" style="padding: 1.25rem;">
      <form action="<?= url('admin/receipts') ?>" method="GET" style="display: flex; gap: 1rem; flex-wrap: wrap; align-items: flex-end;">
        <div style="flex: 1; min-width: 240px;">
          <label class="form-label">Search Query</label>
          <input type="text" name="search" class="form-control" placeholder="Search receipt number, participant name, UTR..." value="<?= e($filters['search'] ?? '') ?>">
        </div>
        <div style="min-width: 170px;">
          <label class="form-label">Receipt Status</label>
          <select name="status" class="form-control">
            <option value="">-- All --</option>
            <option value="issued" <?= ($filters['status'] ?? '') === 'issued' ? 'selected' : '' ?>>Issued & Active</option>
            <option value="voided" <?= ($filters['status'] ?? '') === 'voided' ? 'selected' : '' ?>>Voided</option>
          </select>
        </div>
        <button type="submit" class="btn btn-gold btn-sm">Filter</button>
        <?php if (!empty($filters['search']) || !empty($filters['status'])): ?>
          <a href="<?= url('admin/receipts') ?>" class="btn btn-surface btn-sm">Reset</a>
        <?php endif; ?>
      </form>
    </div>
  </div>

  <div class="panel">
    <div class="panel-body" style="padding: 0;">
      <?php if (empty($receipts)): ?>
        <div style="padding: 3.5rem; text-align: center; color: var(--text-muted);">
          No receipts recorded matching search criteria.
        </div>
      <?php else: ?>
        <div class="table-responsive">
          <table class="table-custom">
            <thead>
              <tr>
                <th>Receipt Number</th>
                <th>Participant</th>
                <th>Payment Mode & UTR</th>
                <th>Issuer</th>
                <th>Line Items</th>
                <th>Total Fee</th>
                <th>Status</th>
                <th>Issued Timestamp</th>
                <th style="text-align: right;">Voucher Operations</th>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($receipts as $rec): ?>
                <tr>
                  <td style="font-family: monospace; color: var(--gold-primary); font-weight: 700;"><?= e($rec['receipt_number']) ?></td>
                  <td>
                    <div style="font-weight: 700; color: #FFF;"><?= e($rec['participant_name']) ?></div>
                    <div style="font-size: 0.78rem; color: var(--text-muted);"><?= e($rec['participant_institution']) ?></div>
                  </td>
                  <td style="font-family: monospace; font-size: 0.82rem; color: var(--silver-metallic);"><?= e($rec['payment_reference']) ?> (<?= e($rec['payment_method']) ?>)</td>
                  <td style="font-size: 0.85rem; color: var(--text-supporting);"><?= e($rec['issuer_name']) ?></td>
                  <td style="text-align: center; font-weight: 600;"><?= (int)$rec['item_count'] ?> event(s)</td>
                  <td style="font-weight: 800; font-size: 1.05rem; color: #FFF;"><?= formatCurrency($rec['total_amount']) ?></td>
                  <td>
                    <span class="badge-tag <?= $rec['status'] === 'issued' ? 'approved' : 'rejected' ?>">
                      <?= strtoupper(e($rec['status'])) ?>
                    </span>
                  </td>
                  <td style="font-size: 0.82rem; color: var(--text-muted);"><?= formatDate($rec['created_at'], 'd M Y, h:i A') ?></td>
                  <td style="text-align: right;">
                    <div style="display: flex; gap: 0.4rem; justify-content: flex-end;">
                      <a href="<?= url('handler/receipts/' . $rec['id']) ?>" class="btn btn-surface btn-sm" style="padding: 0.2rem 0.55rem; font-size: 0.75rem;">
                        View
                      </a>
                      <?php if ($rec['status'] === 'issued'): ?>
                        <button type="button" class="btn btn-outline-danger btn-sm" style="padding: 0.2rem 0.55rem; font-size: 0.75rem;" onclick="openVoidModal('<?= e($rec['id']) ?>', '<?= e($rec['receipt_number']) ?>')">
                          Void
                        </button>
                      <?php endif; ?>
                    </div>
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

<!-- Modal for Voiding Receipt -->
<div id="voidReceiptModal" class="modal-backdrop" style="display: none; position: fixed; top: 0; left: 0; right: 0; bottom: 0; background: rgba(0,0,0,0.85); z-index: 1000; align-items: center; justify-content: center; padding: 1.5rem;">
  <div class="panel" style="max-width: 500px; width: 100%; border-color: var(--danger);">
    <div class="panel-header" style="background-color: var(--surface-secondary);">
      <div class="panel-title" style="color: var(--danger);">Void Official Receipt</div>
      <button type="button" data-modal-close style="background: none; border: none; color: #FFF; font-size: 1.25rem; cursor: pointer;">&times;</button>
    </div>
    <div class="panel-body">
      <form id="voidReceiptForm" action="" method="POST">
        <?= csrf_field() ?>
        <p style="margin-bottom: 1rem; font-size: 0.88rem; color: var(--text-supporting);">
          You are voiding receipt <strong id="voidReceiptNumber" style="font-family: monospace; color: #FFF;"></strong>. This action is irreversible, cancels linked event entries in the master register, and logs an institutional audit entry.
        </p>

        <div class="form-group">
          <label class="form-label" for="void_reason">Mandatory Void Reason <span class="req">*</span></label>
          <textarea id="void_reason" name="void_reason" class="form-control" placeholder="e.g. Transaction chargeback, incorrect participant account, duplicate cash record..." required style="min-height: 80px;"></textarea>
        </div>

        <div style="display: flex; gap: 0.75rem; justify-content: flex-end; margin-top: 1.25rem;">
          <button type="button" data-modal-close class="btn btn-surface btn-sm">Cancel</button>
          <button type="submit" class="btn btn-danger btn-sm">Confirm Void</button>
        </div>
      </form>
    </div>
  </div>
</div>

<script>
function openVoidModal(id, recNumber) {
  const modal = document.getElementById('voidReceiptModal');
  const form = document.getElementById('voidReceiptForm');
  const numSpan = document.getElementById('voidReceiptNumber');

  form.action = `<?= url('admin/receipts') ?>/${id}/void`;
  numSpan.textContent = recNumber;
  modal.style.display = 'flex';
}
</script>
