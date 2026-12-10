<div style="max-width: 820px; margin: 0 auto;">
  
  <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 1rem; margin-bottom: 1.5rem;">
    <div>
      <div class="label-tracking" style="color: var(--gold-primary); margin-bottom: 0.25rem;">OFFICIAL VOUCHER RECORD</div>
      <h1>Receipt Record</h1>
      <p style="font-family: monospace; color: var(--silver-metallic); font-size: 1.05rem;"><?= e($receipt['receipt_number']) ?></p>
    </div>
    <div style="display: flex; gap: 0.75rem;">
      <a href="<?= url('handler/receipts/' . $receipt['id']) ?>?print=1" target="_blank" class="btn btn-gold" data-action="print-receipt">
        <svg style="width:16px;height:16px;" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M5 4v3H4a2 2 0 00-2 2v3a2 2 0 002 2h1v2a2 2 0 002 2h6a2 2 0 002-2v-2h1a2 2 0 002-2V9a2 2 0 00-2-2h-1V4a2 2 0 00-2-2H7a2 2 0 00-2 2zm8 0H7v3h6V4zm0 8H7v4h6v-4z" clip-rule="evenodd"></path></svg>
        Print Official A4 Voucher
      </a>
      <a href="<?= url('handler/receipts') ?>" class="btn btn-surface">Back to Ledger</a>
    </div>
  </div>

  <link rel="stylesheet" href="<?= asset('css/print.css') ?>?v=<?= time() ?>">
  <?php require __DIR__ . '/../receipts/print.php'; ?>

</div>
