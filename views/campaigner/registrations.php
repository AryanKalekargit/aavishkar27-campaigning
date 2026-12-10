<div class="py-1 sm:py-2">
  <!-- Header -->
  <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 mb-4 sm:mb-6">
    <div>
      <div class="text-[10px] font-headline font-bold text-accent-gold uppercase tracking-widest mb-0.5">
        RECORDS LOG
      </div>
      <h1 class="font-headline font-extrabold text-2xl sm:text-3xl text-text-on-dark-heading tracking-tight leading-tight">
        Campaign Registrations
      </h1>
      <p class="text-xs text-text-muted mt-0.5">
        All approved symposium entries enrolled through campus campaigning operations.
      </p>
    </div>

    <a href="<?= url('campaigner/registrations/new') ?>" class="w-full sm:w-auto px-4 py-2.5 bg-accent-gold hover:bg-accent-gold-light text-surface-dark-base rounded font-headline font-bold text-xs uppercase tracking-wider inline-flex items-center justify-center gap-1.5 transition-colors shadow-lg shadow-amber-950/30">
      <span class="material-symbols-outlined text-[16px]">person_add</span>
      <span>+ New Registration</span>
    </a>
  </div>

  <!-- Filter Card -->
  <div class="bg-surface-card border border-border-dark rounded-xl p-3.5 sm:p-4 mb-5">
    <form action="<?= url('campaigner/registrations') ?>" method="GET" class="flex flex-col sm:flex-row gap-2.5 sm:gap-3">
      <div class="flex-1 relative">
        <span class="material-symbols-outlined absolute left-3 top-1/2 -translate-y-1/2 text-text-muted text-[18px]">search</span>
        <input type="text" name="search" class="w-full bg-surface-dark-base border border-border-dark rounded pl-9 pr-4 py-2.5 text-xs text-text-on-dark-heading placeholder-text-muted focus:border-accent-gold outline-none" placeholder="Search participant name, code, receipt..." value="<?= e($filters['search'] ?? '') ?>">
      </div>
      <div class="sm:w-64">
        <select name="event_id" class="w-full bg-surface-dark-base border border-border-dark rounded px-3 py-2.5 text-xs text-text-on-dark-heading focus:border-accent-gold outline-none">
          <option value="">-- All 15 Events --</option>
          <?php foreach ($events as $ev): ?>
            <option value="<?= e($ev['id']) ?>" <?= ($filters['event_id'] ?? '') == $ev['id'] ? 'selected' : '' ?>><?= e($ev['name']) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="flex gap-2">
        <button type="submit" class="flex-1 sm:flex-none px-4 py-2.5 bg-accent-gold text-surface-dark-base rounded text-xs font-headline font-bold uppercase tracking-wider transition-colors">
          Filter
        </button>
        <?php if (!empty($filters['search']) || !empty($filters['event_id'])): ?>
          <a href="<?= url('campaigner/registrations') ?>" class="px-3 py-2.5 bg-surface-dark-alt border border-border-dark text-text-muted hover:text-rose-400 rounded text-xs inline-flex items-center justify-center">
            Reset
          </a>
        <?php endif; ?>
      </div>
    </form>
  </div>

  <?php if (empty($registrations)): ?>
    <div class="bg-surface-card border border-border-dark rounded-xl p-10 text-center text-text-muted text-xs">
      No registrations found matching your filters.
    </div>
  <?php else: ?>

    <!-- 1. MOBILE RESPONSIVE CARDS VIEW (Visible strictly on mobile screens < sm) -->
    <div class="sm:hidden space-y-3">
      <?php foreach ($registrations as $r): ?>
        <?php
          $cleanPhone = preg_replace('/[^0-9]/', '', (string)($r['mobile'] ?? ''));
          if (strlen($cleanPhone) > 10) $cleanPhone = substr($cleanPhone, -10);
          $hostUrl = (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? 'https' : 'http') . '://' . ($_SERVER['HTTP_HOST'] ?? 'localhost');
          $voucherUrl = !empty($r['receipt_id']) ? ($hostUrl . url('receipt/' . $r['receipt_id'] . '/print')) : '';
          $waMsg = buildSingleEventWhatsAppMessage([
              'participant_name' => $r['participant_name'] ?? 'Participant',
              'event_name' => $r['event_name'] ?? 'Symposium Challenge',
              'event_category' => $r['event_category'] ?? 'Technical Arena',
              'registration_code' => $r['registration_code'],
              'receipt_number' => $r['receipt_number'] ?? 'N/A',
              'amount' => $r['fee_snapshot'],
              'payment_method' => $r['payment_method'] ?? 'CASH',
              'issuer_name' => $r['handler_or_campaigner_name'] ?? 'Authorized Campaigner',
              'venue' => $r['event_venue'] ?? 'Campus Arena',
              'min_team' => (int)($r['min_team'] ?? 1),
              'max_team' => (int)($r['max_team'] ?? 1),
              'team_size' => (int)($r['team_size'] ?? 1),
              'teammates' => trim((string)($r['teammate_names'] ?? '')),
              'fee_model' => $r['fee_model'] ?? 'per_team',
              'base_fee' => (float)($r['base_fee'] ?? 0),
              'voucher_url' => $voucherUrl,
              'date_time' => 'March 19–21, 2027 • 09:30 AM IST onwards'
          ]);
          $waUrl = "https://api.whatsapp.com/send?phone=91" . $cleanPhone . "&text=" . urlencode($waMsg);
        ?>
        <div class="bg-surface-card border border-border-dark rounded-xl p-4 shadow-lg space-y-3">
          <!-- Top Row: Code & Status -->
          <div class="flex items-center justify-between pb-2.5 border-b border-border-dark/60">
            <span class="font-mono text-xs font-bold text-accent-gold"><?= e($r['registration_code']) ?></span>
            <span class="inline-flex items-center px-2 py-0.5 rounded text-[10px] font-bold uppercase tracking-wider bg-emerald-500/10 text-emerald-400 border border-emerald-500/30">
              <?= e($r['status']) ?>
            </span>
          </div>

          <!-- Participant Info -->
          <div>
            <div class="font-headline font-bold text-sm text-text-on-dark-heading"><?= e($r['participant_name']) ?></div>
            <div class="text-[11px] text-text-muted mt-0.5"><?= e($r['institution']) ?></div>
          </div>

          <!-- Event & Fee Details -->
          <div class="flex items-center justify-between bg-surface-dark-base p-2.5 rounded border border-border-dark/50">
            <div>
              <div class="font-semibold text-xs text-text-on-dark-heading"><?= e($r['event_name']) ?></div>
              <div class="text-[10px] text-accent-silver"><?= e($r['event_category']) ?></div>
            </div>
            <div class="font-headline font-extrabold text-sm text-accent-gold">
              <?= formatCurrency($r['fee_snapshot']) ?>
            </div>
          </div>

          <!-- Mobile Action Bar -->
          <div class="flex items-center gap-2 pt-1">
            <?php if (!empty($cleanPhone)): ?>
              <a href="<?= $waUrl ?>" target="_blank" class="flex-1 py-2 rounded bg-emerald-600/20 text-emerald-400 border border-emerald-600/30 text-xs font-headline font-bold uppercase tracking-wider inline-flex items-center justify-center gap-1.5 transition-colors active:scale-95">
                <span class="material-symbols-outlined text-[16px]">chat</span>
                <span>WhatsApp</span>
              </a>
            <?php endif; ?>

            <?php if (!empty($r['receipt_id'])): ?>
              <a href="<?= url('receipt/' . $r['receipt_id'] . '/print') ?>" target="_blank" class="flex-1 py-2 rounded bg-surface-dark-alt border border-border-dark text-text-on-dark-heading hover:text-accent-gold text-xs font-headline font-semibold uppercase tracking-wider inline-flex items-center justify-center gap-1.5 transition-colors active:scale-95">
                <span class="material-symbols-outlined text-[16px]">print</span>
                <span>Voucher</span>
              </a>
            <?php endif; ?>
          </div>
        </div>
      <?php endforeach; ?>
    </div>

    <!-- 2. DESKTOP/TABLET TABLE VIEW (Hidden on mobile screens < sm) -->
    <div class="hidden sm:block bg-surface-card border border-border-dark rounded-xl overflow-hidden shadow-xl">
      <div class="overflow-x-auto">
        <table class="w-full text-left border-collapse text-xs">
          <thead>
            <tr class="bg-surface-dark-alt/60 border-b border-border-dark text-[10px] font-headline font-bold uppercase tracking-wider text-text-muted">
              <th class="p-3.5">Registration ID</th>
              <th class="p-3.5">Participant</th>
              <th class="p-3.5">Event</th>
              <th class="p-3.5">Fee</th>
              <th class="p-3.5">Receipt Voucher</th>
              <th class="p-3.5">Status</th>
              <th class="p-3.5 text-right">Action</th>
            </tr>
          </thead>
          <tbody class="divide-y divide-border-dark/60 font-body">
            <?php foreach ($registrations as $r): ?>
              <?php
                $cleanPhone = preg_replace('/[^0-9]/', '', (string)($r['mobile'] ?? ''));
                if (strlen($cleanPhone) > 10) $cleanPhone = substr($cleanPhone, -10);
                $hostUrl = (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? 'https' : 'http') . '://' . ($_SERVER['HTTP_HOST'] ?? 'localhost');
                $voucherUrl = !empty($r['receipt_id']) ? ($hostUrl . url('receipt/' . $r['receipt_id'] . '/print')) : '';
                $waMsg = buildSingleEventWhatsAppMessage([
                    'participant_name' => $r['participant_name'] ?? 'Participant',
                    'event_name' => $r['event_name'] ?? 'Symposium Challenge',
                    'event_category' => $r['event_category'] ?? 'Technical Arena',
                    'registration_code' => $r['registration_code'],
                    'receipt_number' => $r['receipt_number'] ?? 'N/A',
                    'amount' => $r['fee_snapshot'],
                    'payment_method' => $r['payment_method'] ?? 'CASH',
                    'issuer_name' => $r['handler_or_campaigner_name'] ?? 'Authorized Campaigner',
                    'venue' => $r['event_venue'] ?? 'Campus Arena',
                    'min_team' => (int)($r['min_team'] ?? 1),
                    'max_team' => (int)($r['max_team'] ?? 1),
                    'voucher_url' => $voucherUrl,
                    'date_time' => 'March 19–21, 2027 • 09:30 AM IST onwards'
                ]);
                $waUrl = "https://api.whatsapp.com/send?phone=91" . $cleanPhone . "&text=" . urlencode($waMsg);
              ?>
              <tr class="hover:bg-surface-dark-alt/40 transition-colors">
                <td class="p-3.5 font-mono font-bold text-accent-gold">
                  <?= e($r['registration_code']) ?>
                </td>
                <td class="p-3.5">
                  <div class="font-headline font-bold text-text-on-dark-heading"><?= e($r['participant_name']) ?></div>
                  <div class="text-[11px] text-text-muted"><?= e($r['institution']) ?></div>
                </td>
                <td class="p-3.5">
                  <div class="font-medium text-text-on-dark-heading"><?= e($r['event_name']) ?></div>
                  <div class="text-[11px] text-accent-silver"><?= e($r['event_category']) ?></div>
                </td>
                <td class="p-3.5 font-headline font-bold text-text-on-dark-heading text-sm">
                  <?= formatCurrency($r['fee_snapshot']) ?>
                </td>
                <td class="p-3.5 font-mono text-[11px] text-accent-gold">
                  <?= e($r['receipt_number'] ?? 'N/A') ?>
                </td>
                <td class="p-3.5">
                  <span class="inline-flex items-center px-2 py-0.5 rounded text-[10px] font-bold uppercase tracking-wider bg-emerald-500/10 text-emerald-400 border border-emerald-500/30">
                    <?= e($r['status']) ?>
                  </span>
                </td>
                <td class="p-3.5 text-right">
                  <div class="inline-flex items-center gap-1.5">
                    <?php if (!empty($cleanPhone)): ?>
                      <a href="<?= $waUrl ?>" target="_blank" class="p-1.5 rounded bg-emerald-600/20 text-emerald-400 hover:bg-emerald-600 hover:text-white border border-emerald-600/30 transition-colors" title="Send WhatsApp Confirmation">
                        <span class="material-symbols-outlined text-[16px]">chat</span>
                      </a>
                    <?php endif; ?>
                    <?php if (!empty($r['receipt_id'])): ?>
                      <a href="<?= url('receipt/' . $r['receipt_id'] . '/print') ?>" target="_blank" class="px-2.5 py-1 rounded bg-surface-dark-alt border border-border-dark text-text-on-dark-heading hover:text-accent-gold hover:border-accent-gold text-[11px] font-medium transition-colors inline-flex items-center gap-1">
                        <span class="material-symbols-outlined text-[14px]">print</span>
                        <span>Voucher</span>
                      </a>
                    <?php endif; ?>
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
