<div class="max-w-3xl mx-auto py-8">
  
  <div class="text-center mb-8">
    <div class="text-[10px] font-headline font-bold text-accent-gold uppercase tracking-widest mb-1">
      OFFICIAL LOOKUP DESK
    </div>
    <h1 class="font-headline font-extrabold text-3xl sm:text-4xl text-text-on-dark-heading tracking-tight">
      Registration Verification
    </h1>
    <p class="text-xs text-text-muted mt-2 max-w-md mx-auto">
      Verify symposium entries, payment audit status, and view authentic printed receipt vouchers.
    </p>
  </div>

  <!-- Search Lookup Card -->
  <div class="bg-surface-card border border-border-dark rounded-xl p-6 mb-8">
    <form action="<?= url('status') ?>" method="GET" class="flex flex-col sm:flex-row gap-3">
      <div class="flex-1 relative">
        <span class="material-symbols-outlined absolute left-3.5 top-1/2 -translate-y-1/2 text-text-muted text-[18px]">search</span>
        <input type="text" name="ref" class="w-full bg-surface-dark-base border border-border-dark rounded pl-10 pr-4 py-3 text-sm text-text-on-dark-heading placeholder-text-muted focus:border-accent-gold focus:ring-1 focus:ring-accent-gold outline-none transition-all font-mono uppercase" placeholder="Receipt Code or Reference (e.g. A27/AAK/CIVISTA/001)" value="<?= e($reference ?? '') ?>" required autofocus>
      </div>
      <button type="submit" class="px-6 py-3 bg-accent-gold hover:bg-accent-gold-light text-surface-dark-base font-headline font-bold text-xs uppercase tracking-wider rounded transition-all inline-flex items-center justify-center gap-2">
        <span class="material-symbols-outlined text-[18px]">verified</span>
        <span>Check Status</span>
      </button>
    </form>
    <div class="mt-3 text-[11px] text-text-muted">
      Looking specifically to verify an issued receipt? <a href="<?= url('verify-receipt') ?>" class="text-accent-gold hover:underline">Open Dedicated Receipt Verifier &rarr;</a>
    </div>
  </div>

  <?php if (!empty($submission)): ?>
    <!-- Status Result Card -->
    <div class="bg-surface-card border border-border-dark rounded-xl p-6 sm:p-8 space-y-6">
      
      <div class="flex flex-col sm:flex-row sm:items-center justify-between pb-6 border-b border-border-dark gap-4">
        <div>
          <span class="text-[11px] font-headline font-bold uppercase tracking-wider text-text-muted">Record Reference</span>
          <div class="font-mono text-xl sm:text-2xl font-bold text-accent-gold mt-0.5">
            <?= e($submission['reference_code']) ?>
          </div>
        </div>

        <div>
          <?php if ($submission['review_status'] === 'approved'): ?>
            <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded bg-emerald-500/10 text-emerald-400 border border-emerald-500/30 text-xs font-headline font-bold uppercase tracking-wider">
              <span class="material-symbols-outlined text-[16px]">check_circle</span>
              <span>Verified &amp; Approved</span>
            </span>
          <?php elseif ($submission['review_status'] === 'rejected'): ?>
            <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded bg-rose-500/10 text-rose-400 border border-rose-500/30 text-xs font-headline font-bold uppercase tracking-wider">
              <span class="material-symbols-outlined text-[16px]">cancel</span>
              <span>Submission Rejected</span>
            </span>
          <?php else: ?>
            <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded bg-amber-500/10 text-amber-400 border border-amber-500/30 text-xs font-headline font-bold uppercase tracking-wider">
              <span class="material-symbols-outlined text-[16px]">hourglass_empty</span>
              <span>Pending Review</span>
            </span>
          <?php endif; ?>
        </div>
      </div>

      <!-- Participant Details Grid -->
      <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 text-xs">
        <div class="p-4 rounded bg-surface-dark-base border border-border-dark">
          <span class="text-text-muted uppercase tracking-wider text-[10px] block mb-1">Participant Information</span>
          <div class="font-headline font-bold text-sm text-text-on-dark-heading"><?= e($submission['full_name']) ?></div>
          <div class="text-text-muted mt-1"><?= e($submission['email']) ?></div>
          <div class="text-text-muted font-mono mt-0.5"><?= e($submission['mobile']) ?></div>
        </div>

        <div class="p-4 rounded bg-surface-dark-base border border-border-dark">
          <span class="text-text-muted uppercase tracking-wider text-[10px] block mb-1">Institutional Credential</span>
          <div class="font-headline font-bold text-sm text-text-on-dark-heading"><?= e($submission['institution']) ?></div>
          <div class="text-text-muted mt-1"><?= e($submission['department'] ?? 'Department') ?> • <?= e($submission['year_of_study'] ?? '') ?></div>
          <div class="text-accent-gold mt-1 text-[11px]">Submitted: <?= formatDate($submission['created_at']) ?></div>
        </div>
      </div>

      <!-- Event Registrations List -->
      <?php if (!empty($submission['events'])): ?>
        <div>
          <h4 class="font-headline font-bold text-sm text-text-on-dark-heading uppercase tracking-wider mb-3">
            Registered Symposium Arenas
          </h4>
          <div class="divide-y divide-border-dark border border-border-dark rounded-lg overflow-hidden">
            <?php foreach ($submission['events'] as $ev): ?>
              <div class="p-3.5 bg-surface-dark-base flex items-center justify-between text-xs">
                <div>
                  <div class="font-headline font-bold text-text-on-dark-heading"><?= e($ev['event_name']) ?></div>
                  <div class="text-text-muted text-[11px]"><?= e($ev['category']) ?> • <?= e($ev['event_code']) ?></div>
                </div>
                <div class="font-headline font-bold text-accent-gold text-sm">
                  <?= formatCurrency((float)($ev['fee_snapshot'] ?? $ev['fee_amount'] ?? 0)) ?>
                </div>
              </div>
            <?php endforeach; ?>
          </div>
        </div>
      <?php endif; ?>

      <!-- Linked Receipt Voucher Action -->
      <?php
        $linkedReceiptId = $receipt['id'] ?? $submission['receipt']['id'] ?? null;
        $linkedReceiptNo = $receipt['receipt_number'] ?? $submission['receipt']['receipt_number'] ?? 'Issued';
      ?>
      <?php if (!empty($linkedReceiptId)): ?>
        <div class="p-4 rounded-lg bg-surface-dark-alt border border-accent-gold/40 flex flex-col sm:flex-row items-center justify-between gap-3">
          <div class="flex items-center gap-3">
            <span class="material-symbols-outlined text-accent-gold text-[28px]">receipt_long</span>
            <div>
              <div class="font-headline font-bold text-sm text-text-on-dark-heading">Official Receipt Voucher Ready</div>
              <div class="text-xs text-text-muted font-mono">Receipt: <?= e($linkedReceiptNo) ?></div>
            </div>
          </div>
          <div class="flex flex-wrap gap-2">
            <a href="<?= url('verify-receipt') . '?receipt=' . urlencode($linkedReceiptNo) ?>" class="px-4 py-2.5 bg-emerald-600/20 hover:bg-emerald-600/30 text-emerald-300 border border-emerald-500/40 font-headline font-bold text-xs uppercase tracking-wider rounded transition-all inline-flex items-center gap-1.5">
              <span class="material-symbols-outlined text-[16px]">verified</span>
              <span>Receipt Details</span>
            </a>
            <a href="<?= url('receipt/' . (int)$linkedReceiptId . '/print') ?>" target="_blank" class="px-5 py-2.5 bg-accent-gold hover:bg-accent-gold-light text-surface-dark-base font-headline font-bold text-xs uppercase tracking-wider rounded transition-all inline-flex items-center gap-2">
              <span class="material-symbols-outlined text-[16px]">print</span>
              <span>View &amp; Print Receipt</span>
            </a>
          </div>
        </div>
      <?php endif; ?>

    </div>
  <?php endif; ?>

</div>
