<?php
$cleanPhone = preg_replace('/[^0-9]/', '', (string)$submission['mobile']);
if (strlen($cleanPhone) > 10) {
    $cleanPhone = substr($cleanPhone, -10);
}

// Prepare Consolidated Master Message for WhatsApp
$hostUrl = (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? 'https' : 'http') . '://' . ($_SERVER['HTTP_HOST'] ?? 'localhost');
$masterMsg = buildMasterWhatsAppMessage($submission, $receipts, $user['full_name'] ?? 'Authorized Campaigner', $hostUrl);
$masterWaUrl = "https://api.whatsapp.com/send?phone=91" . $cleanPhone . "&text=" . urlencode($masterMsg);
?>

<div class="max-w-4xl mx-auto py-4">

  <!-- Top Success Header -->
  <div class="bg-surface-card border border-border-dark rounded-xl p-6 sm:p-8 mb-6 relative overflow-hidden">
    <div class="absolute top-0 inset-x-0 h-1 bg-gradient-to-r from-emerald-500 via-accent-gold to-emerald-500"></div>

    <div class="flex flex-col md:flex-row md:items-center justify-between gap-4 pb-6 border-b border-border-dark">
      <div>
        <div class="inline-flex items-center gap-1.5 px-3 py-1 rounded bg-emerald-500/15 text-emerald-400 border border-emerald-500/30 text-xs font-headline font-bold uppercase tracking-wider mb-2">
          <span class="material-symbols-outlined text-[16px]">check_circle</span>
          <span>Registration Confirmed • Receipts Generated</span>
        </div>
        <h1 class="font-headline font-extrabold text-2xl sm:text-3xl text-text-on-dark-heading tracking-tight">
          <?= e($submission['full_name']) ?>
        </h1>
        <p class="text-xs text-text-muted mt-1">
          <?= e($submission['institution']) ?> • <?= e($submission['department'] ?? 'Department') ?> (<?= e($submission['year_of_study'] ?? 'FE') ?>)
        </p>
      </div>

      <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5 sm:gap-3 w-full md:w-auto">
        <!-- Direct Master WhatsApp Dispatch -->
        <a href="<?= $masterWaUrl ?>" target="_blank" class="w-full sm:w-auto px-5 py-3.5 sm:py-3 bg-emerald-600 hover:bg-emerald-500 text-white font-headline font-bold text-xs uppercase tracking-wider rounded transition-all inline-flex items-center justify-center gap-2 shadow-lg shadow-emerald-950/50 active:scale-95">
          <span class="material-symbols-outlined text-[18px]">chat</span>
          <span>Send All via WhatsApp</span>
        </a>

        <a href="<?= url('campaigner/registrations/new') ?>" class="w-full sm:w-auto px-5 py-3.5 sm:py-3 bg-accent-gold hover:bg-accent-gold-light text-surface-dark-base font-headline font-bold text-xs uppercase tracking-wider rounded transition-all inline-flex items-center justify-center gap-1.5 shadow-md active:scale-95">
          <span class="material-symbols-outlined text-[18px]">person_add</span>
          <span>Next Participant</span>
        </a>
      </div>
    </div>

    <!-- Quick Summary Bar -->
    <div class="grid grid-cols-2 sm:grid-cols-4 gap-3 pt-6 text-xs">
      <div>
        <span class="text-text-muted block text-[10px] uppercase tracking-wider">Events Enrolled</span>
        <span class="font-headline font-bold text-lg text-text-on-dark-heading"><?= count($receipts) ?> Events</span>
      </div>
      <div>
        <span class="text-text-muted block text-[10px] uppercase tracking-wider">Total Fee Collected</span>
        <span class="font-headline font-bold text-lg text-accent-gold"><?= formatCurrency($submission['total_fee']) ?></span>
      </div>
      <div>
        <span class="text-text-muted block text-[10px] uppercase tracking-wider">Payment Method</span>
        <span class="font-headline font-bold text-sm text-text-on-dark-heading uppercase"><?= e($submission['payment_method']) ?></span>
      </div>
      <div>
        <span class="text-text-muted block text-[10px] uppercase tracking-wider">Participant Mobile</span>
        <span class="font-mono font-bold text-sm text-text-on-dark-heading">+91 <?= e($cleanPhone) ?></span>
      </div>
    </div>
  </div>

  <!-- Distinct Event Receipts Cards (User requested: multiple receipts for multiple events) -->
  <div class="mb-6">
    <div class="flex items-center justify-between mb-4">
      <div>
        <h2 class="font-headline font-bold text-lg text-text-on-dark-heading">
          Generated Event Receipts (<?= count($receipts) ?>)
        </h2>
        <p class="text-xs text-text-muted">
          Each event has a unique Registration ID and individual official receipt voucher.
        </p>
      </div>
      <span class="text-[10px] font-mono text-accent-gold uppercase tracking-wider">Direct Participant Dispatch</span>
    </div>

    <div class="space-y-4">
      <?php foreach ($receipts as $index => $r): ?>
        <?php
          $firstItem = $r['items'][0] ?? null;
          $evName = $firstItem['event_name'] ?? 'Event Challenge';
          $evCategory = $firstItem['event_category'] ?? 'General';
          $regId = $firstItem['registration_code'] ?? ('REG-' . $r['receipt_number']);
          $voucherUrl = $hostUrl . url('receipt/' . $r['id'] . '/print');
          $venue = !empty($firstItem['venue']) ? $firstItem['venue'] : 'Campus Arena';
          $minTeam = (int)($firstItem['min_team'] ?? $r['min_team'] ?? 1);
          $maxTeam = (int)($firstItem['max_team'] ?? $r['max_team'] ?? 1);
          $teamSize = (int)($firstItem['team_size'] ?? $r['team_size'] ?? 1);
          $teammates = trim((string)($firstItem['teammate_names'] ?? $r['teammates'] ?? ''));
          $feeModel = $firstItem['fee_model'] ?? $r['fee_model'] ?? 'per_team';
          $baseFee = (float)($firstItem['base_fee'] ?? $r['base_fee'] ?? 0);

          // Rich single event WhatsApp message with venue, dates, maps, format, greetings
          $singleMsg = buildSingleEventWhatsAppMessage([
              'participant_name' => $submission['full_name'] ?? 'Participant',
              'event_name' => $evName,
              'event_category' => $evCategory,
              'registration_code' => $regId,
              'receipt_number' => $r['receipt_number'],
              'amount' => $r['total_amount'],
              'payment_method' => $r['payment_method'] ?? 'CASH',
              'issuer_name' => $user['full_name'] ?? 'Authorized Campaigner',
              'venue' => $venue,
              'min_team' => $minTeam,
              'max_team' => $maxTeam,
              'team_size' => $teamSize,
              'teammates' => $teammates,
              'fee_model' => $feeModel,
              'base_fee' => $baseFee,
              'voucher_url' => $voucherUrl,
              'date_time' => 'March 19–21, 2027 • 09:30 AM IST onwards'
          ]);
          $singleWaUrl = "https://api.whatsapp.com/send?phone=91" . $cleanPhone . "&text=" . urlencode($singleMsg);

          // Email mailto link
          $emailSubject = "Aavishkar'27 Official Receipt: " . $evName . " (" . $r['receipt_number'] . ")";
          $emailBody = "Hello " . $submission['full_name'] . ",\n\n"
                     . "Thank you for registering for " . $evName . " at Aavishkar'27 (GCE Karad).\n\n"
                     . "Receipt Number: " . $r['receipt_number'] . "\n"
                     . "Registration ID: " . $regId . "\n"
                     . "Participation Format: " . formatParticipationType($minTeam, $maxTeam, $teamSize, $feeModel, $baseFee) . "\n"
                     . (!empty($teammates) ? ("Teammates: " . $teammates . "\n") : "")
                     . "Fee Amount: " . formatCurrency($r['total_amount']) . "\n"
                     . "Official Voucher: " . $voucherUrl . "\n\n"
                     . "Aavishkar'27 Secretariat, GCE Karad";
          $mailtoUrl = "mailto:" . urlencode($submission['email']) . "?subject=" . urlencode($emailSubject) . "&body=" . urlencode($emailBody);
        ?>

        <div class="bg-surface-card border border-border-dark hover:border-accent-gold/40 rounded-xl p-5 sm:p-6 transition-all">
          <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-4">
            
            <!-- Left Info -->
            <div class="space-y-1.5 flex-1 min-w-0">
              <div class="flex items-center gap-2">
                <span class="px-2 py-0.5 rounded bg-accent-gold/15 text-accent-gold text-[10px] font-bold uppercase tracking-wider border border-accent-gold/30">
                  <?= e($evCategory) ?>
                </span>
                <span class="text-xs text-text-muted">•</span>
                <span class="font-mono text-xs text-accent-silver font-semibold">
                  <?= e($r['receipt_number']) ?>
                </span>
              </div>

              <h3 class="font-headline font-bold text-lg text-text-on-dark-heading truncate">
                <?= e($evName) ?>
              </h3>

              <div class="flex flex-wrap items-center gap-x-4 gap-y-1 text-xs text-text-muted">
                <div>
                  <span class="text-text-muted">Registration ID:</span>
                  <span class="font-mono font-bold text-accent-gold ml-1"><?= e($regId) ?></span>
                </div>
                <div>
                  <span class="text-text-muted">Format:</span>
                  <span class="font-medium text-accent-silver ml-1"><?= e(formatParticipationType($minTeam, $maxTeam, $teamSize, $feeModel, $baseFee)) ?></span>
                </div>
                <div>
                  <span class="text-text-muted">Fee:</span>
                  <span class="font-bold text-text-on-dark-heading ml-1"><?= formatCurrency($r['total_amount']) ?></span>
                </div>
                <div>
                  <span class="text-text-muted">Issued:</span>
                  <span class="text-text-on-dark-body ml-1"><?= formatDate($r['created_at'], 'h:i A') ?></span>
                </div>
              </div>

              <?php if (!empty($teammates)): ?>
                <div class="text-[11px] text-text-muted pt-0.5">
                  <span class="text-accent-silver font-semibold">Teammates:</span>
                  <span class="text-text-on-dark-body ml-1"><?= e($teammates) ?></span>
                </div>
              <?php endif; ?>
            </div>

            <!-- Right Dispatch Buttons -->
            <?php $recPngName = preg_replace('/[^a-zA-Z0-9_\-]/', '_', $r['receipt_number']) . '.png'; ?>
            <div class="grid grid-cols-2 sm:flex sm:flex-wrap items-center gap-2 flex-shrink-0 w-full lg:w-auto pt-2 lg:pt-0 border-t border-border-dark/60 lg:border-t-0">
              <!-- Share Receipt Image on WhatsApp (html-to-image 1080x1350 PNG) -->
              <button type="button" onclick="AavishkarReceiptShare.shareById(<?= (int)$r['id'] ?>, <?= htmlspecialchars(json_encode($recPngName), ENT_QUOTES) ?>, <?= htmlspecialchars(json_encode($singleMsg), ENT_QUOTES) ?>, <?= htmlspecialchars(json_encode($singleWaUrl), ENT_QUOTES) ?>, this)" class="col-span-2 sm:col-auto px-4 py-3 sm:py-2 bg-emerald-600/90 hover:bg-emerald-500 text-white rounded font-headline font-bold text-xs uppercase tracking-wider inline-flex items-center justify-center gap-1.5 transition-colors shadow-sm active:scale-95 cursor-pointer" title="Render 1080×1350 Receipt Image & Share on WhatsApp">
                <span class="material-symbols-outlined text-[16px]">chat</span>
                <span>Share on WhatsApp</span>
              </button>

              <!-- Official Voucher (PDF / Image / Print Options) -->
              <a href="<?= url('receipt/' . $r['id'] . '/print') ?>" target="_blank" class="px-3.5 py-2.5 sm:py-2 bg-accent-gold hover:bg-accent-gold-light text-surface-dark-base rounded font-headline font-bold text-xs uppercase tracking-wider inline-flex items-center justify-center gap-1.5 transition-colors active:scale-95 shadow-sm" title="Save as PDF, Share as PDF, or Save as Image">
                <span class="material-symbols-outlined text-[16px]">file_download</span>
                <span>Voucher / PDF</span>
              </a>

              <!-- Send on Email -->
              <a href="<?= $mailtoUrl ?>" class="px-3.5 py-2.5 sm:py-2 bg-surface-dark-alt border border-border-dark hover:border-accent-gold text-text-on-dark-heading hover:text-accent-gold rounded font-headline font-semibold text-xs uppercase tracking-wider inline-flex items-center justify-center gap-1.5 transition-colors">
                <span class="material-symbols-outlined text-[16px]">mail</span>
                <span>Email</span>
              </a>

              <!-- Copy Voucher Link (Hidden sm:inline or col-span-2) -->
              <button type="button" onclick="navigator.clipboard.writeText('<?= $voucherUrl ?>'); alert('Voucher link copied to clipboard:\n<?= $voucherUrl ?>');" class="col-span-2 sm:col-auto p-2.5 sm:p-2 rounded bg-surface-dark-alt border border-border-dark text-text-muted hover:text-accent-gold transition-colors inline-flex items-center justify-center gap-1.5 text-xs" title="Copy Direct Voucher Link">
                <span class="material-symbols-outlined text-[18px]">content_copy</span>
                <span class="sm:hidden font-headline font-medium">Copy Link</span>
              </button>
            </div>

          </div>
        </div>
      <?php endforeach; ?>
    </div>
  </div>

  <!-- Bottom Nav Links -->
  <div class="flex items-center justify-between text-xs pt-4 border-t border-border-dark">
    <a href="<?= url('campaigner/dashboard') ?>" class="text-text-muted hover:text-accent-gold inline-flex items-center gap-1 transition-colors">
      <span class="material-symbols-outlined text-[16px]">arrow_back</span>
      <span>Back to Dashboard</span>
    </a>

    <a href="<?= url('campaigner/receipts') ?>" class="text-text-muted hover:text-accent-gold inline-flex items-center gap-1 transition-colors">
      <span>View All Issued Receipts</span>
      <span class="material-symbols-outlined text-[16px]">arrow_forward</span>
    </a>
  </div>

</div>
