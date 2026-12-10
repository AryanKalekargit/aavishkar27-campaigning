<div>
  <!-- Header -->
  <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 mb-6">
    <div>
      <div class="text-[10px] font-headline font-bold text-accent-gold uppercase tracking-widest mb-1">
        DOCUMENTATION REGISTER
      </div>
      <h1 class="font-headline font-extrabold text-2xl sm:text-3xl text-text-on-dark-heading tracking-tight">
        Issued Receipts Ledger
      </h1>
      <p class="text-xs text-text-muted mt-1">
        Official symposium registration vouchers generated. Send directly to participants via WhatsApp or print.
      </p>
    </div>

    <a href="<?= url('campaigner/registrations/new') ?>" class="px-4 py-2.5 bg-accent-gold hover:bg-accent-gold-light text-surface-dark-base rounded font-headline font-bold text-xs uppercase tracking-wider inline-flex items-center gap-1.5 transition-colors self-start sm:self-auto">
      <span class="material-symbols-outlined text-[16px]">person_add</span>
      <span>+ New Registration</span>
    </a>
  </div>

  <!-- Search Filter Card -->
  <div class="bg-surface-card border border-border-dark rounded-xl p-4 mb-6">
    <form action="<?= url('campaigner/receipts') ?>" method="GET" class="flex flex-col sm:flex-row gap-3">
      <div class="flex-1 relative">
        <span class="material-symbols-outlined absolute left-3 top-1/2 -translate-y-1/2 text-text-muted text-[18px]">search</span>
        <input type="text" name="search" class="w-full bg-surface-dark-base border border-border-dark rounded pl-9 pr-4 py-2 text-xs text-text-on-dark-heading placeholder-text-muted focus:border-accent-gold focus:ring-1 focus:ring-accent-gold outline-none" placeholder="Search receipt number, participant name, or email..." value="<?= e($search ?? '') ?>">
      </div>
      <button type="submit" class="px-4 py-2 bg-surface-dark-alt border border-border-dark text-text-on-dark-heading hover:text-accent-gold hover:border-accent-gold rounded text-xs font-headline font-semibold transition-colors">
        Filter Receipts
      </button>
      <?php if (!empty($search)): ?>
        <a href="<?= url('campaigner/receipts') ?>" class="px-3 py-2 text-text-muted hover:text-rose-400 text-xs inline-flex items-center">
          Clear
        </a>
      <?php endif; ?>
    </form>
  </div>

  <!-- Receipts Content: Mobile Cards + Desktop Table -->
  <?php if (empty($receipts)): ?>
    <div class="bg-surface-card border border-border-dark rounded-xl p-12 text-center text-text-muted text-xs shadow-xl">
      <span class="material-symbols-outlined text-[36px] text-text-muted mb-2 block">receipt_long</span>
      No receipts found in your register. Click <strong>+ New Registration</strong> to enroll your first participant!
    </div>
  <?php else: ?>
    <!-- 1. MOBILE RESPONSIVE CARDS VIEW (Optimized for Mobile Campaigning) -->
    <div class="sm:hidden space-y-3">
      <?php foreach ($receipts as $rec): ?>
        <?php
          $cleanPhone = preg_replace('/[^0-9]/', '', (string)($rec['participant_mobile'] ?? ''));
          if (strlen($cleanPhone) > 10) $cleanPhone = substr($cleanPhone, -10);
          $hostUrl = (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? 'https' : 'http') . '://' . ($_SERVER['HTTP_HOST'] ?? 'localhost');
          $voucherUrl = $hostUrl . url('receipt/' . $rec['id'] . '/print');
          $waMsg = buildSingleEventWhatsAppMessage([
              'participant_name' => $rec['participant_name'] ?? 'Participant',
              'event_name' => $rec['event_name'] ?? 'Symposium Challenge',
              'event_category' => $rec['event_category'] ?? 'Technical Arena',
              'registration_code' => $rec['registration_code'] ?? ('REG-' . $rec['receipt_number']),
              'receipt_number' => $rec['receipt_number'],
              'amount' => $rec['total_amount'],
              'payment_method' => $rec['payment_method'] ?? 'CASH',
              'issuer_name' => $rec['issuer_name'] ?? 'Authorized Campaigner',
              'venue' => $rec['event_venue'] ?? 'Campus Arena',
              'min_team' => (int)($rec['min_team'] ?? 1),
              'max_team' => (int)($rec['max_team'] ?? 1),
              'team_size' => (int)($rec['team_size'] ?? 1),
              'teammates' => trim((string)($rec['teammate_names'] ?? '')),
              'fee_model' => $rec['fee_model'] ?? 'per_team',
              'base_fee' => (float)($rec['base_fee'] ?? 0),
              'voucher_url' => $voucherUrl,
              'date_time' => 'March 19–21, 2027 • 09:30 AM IST onwards'
          ]);
          $waUrl = "https://api.whatsapp.com/send?phone=91" . $cleanPhone . "&text=" . urlencode($waMsg);
        ?>
        <div class="bg-surface-card border border-border-dark rounded-xl p-4 space-y-3 shadow-lg">
          <!-- Top Row: Receipt No & Status & Fee -->
          <div class="flex items-center justify-between">
            <a href="<?= url('campaigner/receipts/' . $rec['id']) ?>" class="font-mono font-bold text-accent-gold text-sm hover:underline flex items-center gap-1">
              <span class="material-symbols-outlined text-[15px]">receipt</span>
              <span><?= e($rec['receipt_number']) ?></span>
            </a>
            <div class="flex items-center gap-2">
              <span class="font-headline font-bold text-text-on-dark-heading text-sm">
                <?= formatCurrency($rec['total_amount']) ?>
              </span>
              <?php if ($rec['status'] === 'issued'): ?>
                <span class="px-2 py-0.5 rounded text-[9px] font-bold uppercase tracking-wider bg-emerald-500/10 text-emerald-400 border border-emerald-500/30">
                  Issued
                </span>
              <?php else: ?>
                <span class="px-2 py-0.5 rounded text-[9px] font-bold uppercase tracking-wider bg-rose-500/10 text-rose-400 border border-rose-500/30">
                  <?= e($rec['status']) ?>
                </span>
              <?php endif; ?>
            </div>
          </div>

          <!-- Participant Info -->
          <div>
            <div class="font-headline font-bold text-sm text-text-on-dark-heading">
              <?= e($rec['participant_name']) ?>
            </div>
            <div class="text-[11px] text-text-muted truncate mt-0.5">
              <?= e($rec['participant_institution'] ?? 'Participant') ?>
            </div>
            <div class="flex items-center gap-3 text-[10px] text-accent-silver font-mono mt-1">
              <span><?= strtoupper($rec['payment_method'] ?? 'CASH') ?></span>
              <span>•</span>
              <span><?= formatDate($rec['created_at'], 'd M, h:i A') ?></span>
              <?php if (!empty($cleanPhone)): ?>
                <span>•</span>
                <span>+91 <?= e($cleanPhone) ?></span>
              <?php endif; ?>
            </div>
          </div>

          <!-- Mobile Quick Action Buttons -->
          <?php $recPngName = preg_replace('/[^a-zA-Z0-9_\-]/', '_', $rec['receipt_number']) . '.png'; ?>
          <div class="grid grid-cols-2 gap-2 pt-1 border-t border-border-dark/50">
            <?php if (!empty($cleanPhone)): ?>
              <button type="button" onclick="AavishkarReceiptShare.shareById(<?= (int)$rec['id'] ?>, <?= htmlspecialchars(json_encode($recPngName), ENT_QUOTES) ?>, <?= htmlspecialchars(json_encode($waMsg), ENT_QUOTES) ?>, <?= htmlspecialchars(json_encode($waUrl), ENT_QUOTES) ?>, this)" class="py-2.5 px-3 rounded bg-emerald-600/20 text-emerald-400 hover:bg-emerald-600 hover:text-white border border-emerald-600/30 text-xs font-headline font-bold uppercase tracking-wider inline-flex items-center justify-center gap-1.5 transition-colors active:scale-95 shadow-sm cursor-pointer" title="Share 1080×1350 Receipt Image on WhatsApp">
                <span class="material-symbols-outlined text-[16px]">chat</span>
                <span>Share WhatsApp</span>
              </button>
            <?php else: ?>
              <button disabled class="py-2.5 px-3 rounded bg-surface-dark-alt/50 text-text-muted border border-border-dark text-xs font-headline font-semibold uppercase tracking-wider inline-flex items-center justify-center gap-1.5 opacity-50 cursor-not-allowed">
                <span class="material-symbols-outlined text-[16px]">chat</span>
                <span>No Phone</span>
              </button>
            <?php endif; ?>

            <a href="<?= url('receipt/' . $rec['id'] . '/print') ?>" target="_blank" class="py-2.5 px-3 rounded bg-accent-gold/20 text-accent-gold hover:bg-accent-gold hover:text-surface-dark-base border border-accent-gold/30 text-xs font-headline font-bold uppercase tracking-wider inline-flex items-center justify-center gap-1.5 transition-colors active:scale-95 shadow-sm" title="Save as PDF, Share as PDF, or Save as Image">
              <span class="material-symbols-outlined text-[16px]">file_download</span>
              <span>Voucher / PDF</span>
            </a>
          </div>

          <a href="<?= url('campaigner/receipts/' . $rec['id']) ?>" class="block text-center py-1.5 rounded bg-surface-dark-alt/60 hover:bg-surface-dark-alt text-text-muted hover:text-text-on-dark-heading text-[11px] font-medium transition-colors border border-border-dark/60">
            View Voucher Details &rarr;
          </a>
        </div>
      <?php endforeach; ?>
    </div>

    <!-- 2. DESKTOP/TABLET TABLE VIEW (Hidden on mobile < sm) -->
    <div class="hidden sm:block bg-surface-card border border-border-dark rounded-xl overflow-hidden shadow-xl">
      <div class="overflow-x-auto">
        <table class="w-full text-left border-collapse text-xs">
          <thead>
            <tr class="bg-surface-dark-alt/60 border-b border-border-dark text-[10px] font-headline font-bold uppercase tracking-wider text-text-muted">
              <th class="p-3.5">Receipt No.</th>
              <th class="p-3.5">Participant</th>
              <th class="p-3.5">Payment</th>
              <th class="p-3.5">Fee</th>
              <th class="p-3.5">Status</th>
              <th class="p-3.5">Issued At</th>
              <th class="p-3.5 text-right">Direct Actions</th>
            </tr>
          </thead>
          <tbody class="divide-y divide-border-dark/60 font-body">
            <?php foreach ($receipts as $rec): ?>
              <?php
                $cleanPhone = preg_replace('/[^0-9]/', '', (string)($rec['participant_mobile'] ?? ''));
                if (strlen($cleanPhone) > 10) $cleanPhone = substr($cleanPhone, -10);
                $hostUrl = (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? 'https' : 'http') . '://' . ($_SERVER['HTTP_HOST'] ?? 'localhost');
                $voucherUrl = $hostUrl . url('receipt/' . $rec['id'] . '/print');
                $waMsg = buildSingleEventWhatsAppMessage([
                    'participant_name' => $rec['participant_name'] ?? 'Participant',
                    'event_name' => $rec['event_name'] ?? 'Symposium Challenge',
                    'event_category' => $rec['event_category'] ?? 'Technical Arena',
                    'registration_code' => $rec['registration_code'] ?? ('REG-' . $rec['receipt_number']),
                    'receipt_number' => $rec['receipt_number'],
                    'amount' => $rec['total_amount'],
                    'payment_method' => $rec['payment_method'] ?? 'CASH',
                    'issuer_name' => $rec['issuer_name'] ?? 'Authorized Campaigner',
                    'venue' => $rec['event_venue'] ?? 'Campus Arena',
                    'min_team' => (int)($rec['min_team'] ?? 1),
                    'max_team' => (int)($rec['max_team'] ?? 1),
                    'voucher_url' => $voucherUrl,
                    'date_time' => 'March 19–21, 2027 • 09:30 AM IST onwards'
                ]);
                $waUrl = "https://api.whatsapp.com/send?phone=91" . $cleanPhone . "&text=" . urlencode($waMsg);
              ?>
              <tr class="hover:bg-surface-dark-alt/40 transition-colors">
                <td class="p-3.5 font-mono font-bold text-accent-gold">
                  <a href="<?= url('campaigner/receipts/' . $rec['id']) ?>" class="hover:underline">
                    <?= e($rec['receipt_number']) ?>
                  </a>
                </td>
                <td class="p-3.5">
                  <div class="font-headline font-bold text-text-on-dark-heading"><?= e($rec['participant_name']) ?></div>
                  <div class="text-[11px] text-text-muted truncate max-w-xs"><?= e($rec['participant_institution']) ?></div>
                </td>
                <td class="p-3.5 font-mono text-[11px] text-accent-silver">
                  <?= e($rec['payment_method']) ?>
                </td>
                <td class="p-3.5 font-headline font-bold text-text-on-dark-heading text-sm">
                  <?= formatCurrency($rec['total_amount']) ?>
                </td>
                <td class="p-3.5">
                  <?php if ($rec['status'] === 'issued'): ?>
                    <span class="inline-flex items-center px-2 py-0.5 rounded text-[10px] font-bold uppercase tracking-wider bg-emerald-500/10 text-emerald-400 border border-emerald-500/30">
                      Issued
                    </span>
                  <?php else: ?>
                    <span class="inline-flex items-center px-2 py-0.5 rounded text-[10px] font-bold uppercase tracking-wider bg-rose-500/10 text-rose-400 border border-rose-500/30">
                      <?= e($rec['status']) ?>
                    </span>
                  <?php endif; ?>
                </td>
                <td class="p-3.5 text-text-muted text-[11px]">
                  <?= formatDate($rec['created_at'], 'd M, h:i A') ?>
                </td>
                <td class="p-3.5 text-right">
                  <?php $recPngName = preg_replace('/[^a-zA-Z0-9_\-]/', '_', $rec['receipt_number']) . '.png'; ?>
                  <div class="inline-flex items-center gap-1.5">
                    <!-- WhatsApp Direct Image Share (html-to-image 1080x1350) -->
                    <?php if (!empty($cleanPhone)): ?>
                      <button type="button" onclick="AavishkarReceiptShare.shareById(<?= (int)$rec['id'] ?>, <?= htmlspecialchars(json_encode($recPngName), ENT_QUOTES) ?>, <?= htmlspecialchars(json_encode($waMsg), ENT_QUOTES) ?>, <?= htmlspecialchars(json_encode($waUrl), ENT_QUOTES) ?>, this)" class="p-1.5 rounded bg-emerald-600/20 text-emerald-400 hover:bg-emerald-600 hover:text-white border border-emerald-600/30 transition-colors cursor-pointer" title="Share 1080×1350 Receipt Image on WhatsApp">
                        <span class="material-symbols-outlined text-[16px]">chat</span>
                      </button>
                    <?php endif; ?>

                    <!-- Print Voucher -->
                    <a href="<?= url('receipt/' . $rec['id'] . '/print') ?>" target="_blank" class="p-1.5 rounded bg-accent-gold/20 text-accent-gold hover:bg-accent-gold hover:text-surface-dark-base border border-accent-gold/30 transition-colors" title="Print Official Voucher">
                      <span class="material-symbols-outlined text-[16px]">print</span>
                    </a>

                    <!-- Detail View -->
                    <a href="<?= url('campaigner/receipts/' . $rec['id']) ?>" class="px-2.5 py-1 rounded bg-surface-dark-alt border border-border-dark text-text-on-dark-body hover:text-accent-gold hover:border-accent-gold text-[11px] font-medium transition-colors">
                      View
                    </a>
                  </div>
                </td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </div>
  <?php endif; ?>
</div>
