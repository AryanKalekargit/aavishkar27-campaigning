<div class="max-w-3xl mx-auto py-8">

  <div class="text-center mb-8">
    <div class="text-[10px] font-headline font-bold text-accent-gold uppercase tracking-widest mb-1">
      PUBLIC AUTHENTICITY CHECK
    </div>
    <h1 class="font-headline font-extrabold text-3xl sm:text-4xl text-text-on-dark-heading tracking-tight">
      Verify Official Receipt
    </h1>
    <p class="text-xs text-text-muted mt-2 max-w-md mx-auto">
      Enter your generated receipt number to verify participant count, payment amount &amp; method, event, department, and issue date.
    </p>
  </div>

  <!-- Receipt Search Form (GET for instant bookmarkable verification with / slashes) -->
  <div class="bg-surface-card border border-border-dark rounded-xl p-6 mb-8 shadow-xl">
    <form action="<?= url('verify-receipt') ?>" method="GET" class="flex flex-col sm:flex-row gap-3">
      <div class="flex-1 relative">
        <span class="material-symbols-outlined absolute left-3.5 top-1/2 -translate-y-1/2 text-text-muted text-[18px]">qr_code_scanner</span>
        <input type="text"
               name="receipt"
               class="w-full bg-surface-dark-base border border-border-dark rounded pl-10 pr-4 py-3 text-sm text-text-on-dark-heading placeholder-text-muted focus:border-accent-gold focus:ring-1 focus:ring-accent-gold outline-none transition-all font-mono uppercase"
               placeholder="Enter Receipt No. (e.g. A27/AAK/TECHTRAIL/001)"
               value="<?= e($receiptNumber ?? '') ?>"
               required
               autofocus>
      </div>
      <button type="submit" class="px-6 py-3 bg-accent-gold hover:bg-accent-gold-light text-surface-dark-base font-headline font-bold text-xs uppercase tracking-wider rounded transition-all inline-flex items-center justify-center gap-2 cursor-pointer">
        <span class="material-symbols-outlined text-[18px]">verified</span>
        <span>Verify Receipt</span>
      </button>
    </form>
    <div class="mt-3 flex flex-wrap items-center justify-between gap-2 text-[11px] text-text-muted">
      <span>Accepts Receipt No. (<code class="text-accent-gold">A27/...</code>) or Registration ID (<code class="text-accent-gold">REG-A27/...</code>).</span>
      <a href="<?= url('status') ?>" class="text-accent-silver hover:text-accent-gold underline">Check pending online submission instead &rarr;</a>
    </div>
  </div>

  <?php if (!empty($receipt)): ?>
    <?php
      $items = $receipt['items'] ?? [];
      $firstItem = $items[0] ?? null;
      $isIssued = ($receipt['status'] ?? '') === 'issued';
      $isVoided = ($receipt['status'] ?? '') === 'voided';

      // Aggregate event names, registration codes, and total participants
      $eventNames = [];
      $eventTracks = [];
      $totalParticipants = 0;
      $allTeammates = [];

      foreach ($items as $it) {
          $eventNames[] = $it['event_name'] ?? 'Event';
          if (!empty($it['event_category'])) {
              $eventTracks[] = $it['event_category'];
          }
          $ts = max(1, (int)($it['team_size'] ?? 1));
          $totalParticipants += $ts;
          if (!empty(trim((string)($it['teammate_names'] ?? '')))) {
              $allTeammates[] = trim((string)$it['teammate_names']);
          }
      }
      if ($totalParticipants === 0) {
          $totalParticipants = 1;
      }

      $payMethod = strtoupper((string)($receipt['payment_method'] ?? 'CASH'));
      $payRef = trim((string)($receipt['payment_reference'] ?? ''));
      $payStatus = strtoupper((string)($receipt['payment_status'] ?? 'VERIFIED'));
      $deptText = trim((string)($receipt['participant_department'] ?? ''));
      $yearText = trim((string)($receipt['year_of_study'] ?? ''));
      $issuedDateText = formatDate($receipt['created_at'], 'd F Y, h:i A');
      $eventDisplay = !empty($eventNames) ? implode(', ', $eventNames) : 'Symposium Event';
      $trackDisplay = !empty($eventTracks) ? implode(' • ', array_unique($eventTracks)) : 'Aavishkar\'27';
    ?>

    <!-- Verified Receipt Card -->
    <div class="bg-surface-card border <?= $isVoided ? 'border-rose-500/50' : 'border-emerald-500/40' ?> rounded-xl p-6 sm:p-8 space-y-6 shadow-2xl">

      <!-- Top Banner -->
      <div class="flex flex-col sm:flex-row sm:items-center justify-between pb-5 border-b border-border-dark gap-4">
        <div>
          <span class="text-[10px] font-headline font-bold uppercase tracking-widest text-text-muted block">Official Receipt Number</span>
          <div class="font-mono text-xl sm:text-2xl font-extrabold text-accent-gold mt-0.5">
            <?= e($receipt['receipt_number']) ?>
          </div>
          <?php if (!empty($firstItem['registration_code'])): ?>
            <div class="text-[11px] font-mono text-text-muted mt-0.5">
              Reg Code: <span class="text-text-on-dark-body"><?= e($firstItem['registration_code']) ?></span>
            </div>
          <?php endif; ?>
        </div>

        <div>
          <?php if ($isIssued): ?>
            <span class="inline-flex items-center gap-1.5 px-3.5 py-1.5 rounded bg-emerald-500/15 text-emerald-400 border border-emerald-500/35 text-xs font-headline font-bold uppercase tracking-wider">
              <span class="material-symbols-outlined text-[18px]">verified</span>
              <span>Authentic &amp; Verified Receipt</span>
            </span>
          <?php elseif ($isVoided): ?>
            <span class="inline-flex items-center gap-1.5 px-3.5 py-1.5 rounded bg-rose-500/15 text-rose-400 border border-rose-500/35 text-xs font-headline font-bold uppercase tracking-wider">
              <span class="material-symbols-outlined text-[18px]">cancel</span>
              <span>Voided / Cancelled Receipt</span>
            </span>
          <?php else: ?>
            <span class="inline-flex items-center gap-1.5 px-3.5 py-1.5 rounded bg-amber-500/15 text-amber-400 border border-amber-500/35 text-xs font-headline font-bold uppercase tracking-wider">
              <span class="material-symbols-outlined text-[18px]">pending</span>
              <span><?= strtoupper(e($receipt['status'])) ?></span>
            </span>
          <?php endif; ?>
        </div>
      </div>

      <!-- Requested Verification Details Grid -->
      <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">

        <!-- 1. Name of Participant -->
        <div class="p-4 rounded-lg bg-surface-dark-base border border-border-dark">
          <span class="text-[10px] font-headline font-bold uppercase tracking-wider text-text-muted block mb-1">Name of Participant</span>
          <div class="font-headline font-bold text-base text-text-on-dark-heading">
            <?= e($receipt['participant_name']) ?>
          </div>
          <div class="text-xs text-text-muted mt-1">
            <?= e($receipt['participant_institution'] ?? 'Institution') ?>
          </div>
          <?php if (!empty($allTeammates)): ?>
            <div class="text-[11px] text-accent-gold mt-1.5">
              <strong>Teammates:</strong> <?= e(implode(' | ', $allTeammates)) ?>
            </div>
          <?php endif; ?>
        </div>

        <!-- 2. How Many Participants -->
        <div class="p-4 rounded-lg bg-surface-dark-base border border-border-dark">
          <span class="text-[10px] font-headline font-bold uppercase tracking-wider text-text-muted block mb-1">Number of Participants</span>
          <div class="font-headline font-extrabold text-xl text-text-on-dark-heading">
            <?= $totalParticipants ?> <?= $totalParticipants === 1 ? 'Participant' : 'Participants' ?>
          </div>
          <div class="text-xs text-text-muted mt-1">
            <?php if ($totalParticipants === 1): ?>
              Single / Individual Participation
            <?php else: ?>
              Team / Group Entry (Lead + <?= $totalParticipants - 1 ?> Member<?= ($totalParticipants - 1) > 1 ? 's' : '' ?>)
            <?php endif; ?>
          </div>
        </div>

        <!-- 3. Money Paid -->
        <div class="p-4 rounded-lg bg-surface-dark-base border border-border-dark">
          <span class="text-[10px] font-headline font-bold uppercase tracking-wider text-text-muted block mb-1">Money Paid</span>
          <div class="font-headline font-extrabold text-2xl text-accent-gold">
            <?= formatCurrency((float)$receipt['total_amount']) ?>
          </div>
          <div class="text-xs text-emerald-400 font-semibold mt-1">
            Payment Status: <?= e($payStatus) ?>
          </div>
        </div>

        <!-- 4. Money Paid How -->
        <div class="p-4 rounded-lg bg-surface-dark-base border border-border-dark">
          <span class="text-[10px] font-headline font-bold uppercase tracking-wider text-text-muted block mb-1">Payment Mode &amp; Method</span>
          <div class="font-headline font-bold text-base text-text-on-dark-heading">
            <?= e($payMethod) ?>
          </div>
          <div class="text-xs text-text-muted font-mono mt-1">
            <?php if ($payRef !== ''): ?>
              Ref / UTR: <?= e($payRef) ?>
            <?php else: ?>
              Tx Code: <?= e($receipt['transaction_code'] ?? 'Verified') ?>
            <?php endif; ?>
          </div>
        </div>

        <!-- 5. Which Event -->
        <div class="p-4 rounded-lg bg-surface-dark-base border border-border-dark">
          <span class="text-[10px] font-headline font-bold uppercase tracking-wider text-text-muted block mb-1">Event Participated In</span>
          <div class="font-headline font-bold text-base text-text-on-dark-heading">
            <?= e($eventDisplay) ?>
          </div>
          <div class="text-xs text-accent-silver mt-1">
            <?= e($trackDisplay) ?>
            <?php if (!empty($firstItem['venue'])): ?>
              • Venue: <?= e($firstItem['venue']) ?>
            <?php endif; ?>
          </div>
        </div>

        <!-- 6. Which Department -->
        <div class="p-4 rounded-lg bg-surface-dark-base border border-border-dark">
          <span class="text-[10px] font-headline font-bold uppercase tracking-wider text-text-muted block mb-1">Department</span>
          <div class="font-headline font-bold text-base text-text-on-dark-heading">
            <?= e($deptText !== '' ? $deptText : 'General / Open') ?>
          </div>
          <?php if ($yearText !== ''): ?>
            <div class="text-xs text-text-muted mt-1">
              Academic Year: <?= e($yearText) ?>
            </div>
          <?php endif; ?>
        </div>

        <!-- 7. Which Date (Full width card for Date + Issuer) -->
        <div class="p-4 rounded-lg bg-surface-dark-base border border-border-dark sm:col-span-2 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
          <div>
            <span class="text-[10px] font-headline font-bold uppercase tracking-wider text-text-muted block mb-1">Receipt Issued Date &amp; Time</span>
            <div class="font-headline font-bold text-base text-text-on-dark-heading">
              <?= e($issuedDateText) ?> IST
            </div>
          </div>
          <div class="sm:text-right">
            <span class="text-[10px] font-headline font-bold uppercase tracking-wider text-text-muted block mb-1">Authorized Issuer</span>
            <div class="text-xs font-semibold text-accent-gold">
              <?= e($receipt['issuer_name'] ?? 'Aavishkar Secretariat') ?>
            </div>
          </div>
        </div>

      </div>

      <?php if (count($items) > 1): ?>
        <!-- Itemized Breakdown if Receipt Covers Multiple Events -->
        <div>
          <h4 class="font-headline font-bold text-xs text-text-on-dark-heading uppercase tracking-wider mb-2">
            Included Events Breakdown
          </h4>
          <div class="divide-y divide-border-dark border border-border-dark rounded-lg overflow-hidden text-xs">
            <?php foreach ($items as $it): ?>
              <div class="p-3 bg-surface-dark-base flex items-center justify-between gap-3">
                <div>
                  <div class="font-bold text-text-on-dark-heading"><?= e($it['event_name']) ?></div>
                  <div class="text-[11px] text-text-muted">
                    <?= e($it['event_category']) ?> • <?= (int)($it['team_size'] ?? 1) ?> participant(s) • <?= e($it['registration_code'] ?? '') ?>
                  </div>
                </div>
                <div class="font-bold text-accent-gold"><?= formatCurrency((float)$it['amount']) ?></div>
              </div>
            <?php endforeach; ?>
          </div>
        </div>
      <?php endif; ?>

      <!-- Open Printable 4:5 Voucher Action -->
      <div class="p-4 rounded-lg bg-surface-dark-alt border border-accent-gold/40 flex flex-col sm:flex-row items-center justify-between gap-3">
        <div class="flex items-center gap-3">
          <span class="material-symbols-outlined text-accent-gold text-[28px]">receipt_long</span>
          <div>
            <div class="font-headline font-bold text-sm text-text-on-dark-heading">Official Digital Voucher</div>
            <div class="text-xs text-text-muted">View, download PNG (1080×1350), or print PDF copy.</div>
          </div>
        </div>
        <a href="<?= url('receipt/' . (int)$receipt['id'] . '/print') ?>" target="_blank" class="px-5 py-2.5 bg-accent-gold hover:bg-accent-gold-light text-surface-dark-base font-headline font-bold text-xs uppercase tracking-wider rounded transition-all inline-flex items-center gap-2">
          <span class="material-symbols-outlined text-[16px]">open_in_new</span>
          <span>View Full Receipt</span>
        </a>
      </div>

    </div>

  <?php elseif (!empty($searched)): ?>
    <!-- Invalid / Not Found State -->
    <div class="bg-rose-950/30 border border-rose-500/40 rounded-xl p-6 text-center space-y-2">
      <span class="material-symbols-outlined text-rose-400 text-[36px]">gpp_bad</span>
      <h3 class="font-headline font-bold text-lg text-rose-200">No Matching Receipt Found</h3>
      <p class="text-xs text-rose-300/80 max-w-md mx-auto">
        We could not find an issued receipt matching <code class="font-mono font-bold text-white"><?= e($receiptNumber) ?></code>. Please verify slashes and characters carefully, or contact your campaigner.
      </p>
    </div>
  <?php endif; ?>

</div>
