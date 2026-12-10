<?php
$cleanPhone = preg_replace('/[^0-9]/', '', (string)($receipt['participant_mobile'] ?? ''));
if (strlen($cleanPhone) > 10) {
    $cleanPhone = substr($cleanPhone, -10);
}

$hostUrl = (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? 'https' : 'http') . '://' . ($_SERVER['HTTP_HOST'] ?? 'localhost');
$firstItem = $receipt['items'][0] ?? null;
$evName = $firstItem['event_name'] ?? 'Event';
$regId = $firstItem['registration_code'] ?? ('REG-' . $receipt['receipt_number']);
$voucherUrl = $hostUrl . url('receipt/' . $receipt['id'] . '/print');

$evCategory = $firstItem['event_category'] ?? 'Technical';
$venue = !empty($firstItem['venue']) ? $firstItem['venue'] : 'Campus Arena';
$minTeam = (int)($firstItem['min_team'] ?? 1);
$maxTeam = (int)($firstItem['max_team'] ?? 1);
$teamSize = (int)($firstItem['team_size'] ?? 1);
$teammates = trim((string)($firstItem['teammate_names'] ?? ''));
$feeModel = $firstItem['fee_model'] ?? 'per_team';
$baseFee = (float)($firstItem['base_fee'] ?? 0);

$singleMsg = buildSingleEventWhatsAppMessage([
    'participant_name' => $receipt['participant_name'] ?? 'Participant',
    'event_name' => $evName,
    'event_category' => $evCategory,
    'registration_code' => $regId,
    'receipt_number' => $receipt['receipt_number'],
    'amount' => $receipt['total_amount'],
    'payment_method' => $receipt['payment_method'] ?? 'CASH',
    'issuer_name' => $receipt['issuer_name'] ?? 'Authorized Campaigner',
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

$emailSubject = "Aavishkar'27 Receipt Voucher: " . $receipt['receipt_number'];
$emailBody = "Hello " . ($receipt['participant_name'] ?? 'Participant') . ",\n\n"
           . "Your registration receipt for " . $evName . " is confirmed.\n\n"
           . "Receipt No: " . $receipt['receipt_number'] . "\n"
           . "Registration ID: " . $regId . "\n"
           . "Fee: " . formatCurrency($receipt['total_amount']) . "\n"
           . "View Voucher: " . $voucherUrl . "\n\n"
           . "Aavishkar'27 Secretariat, GCE Karad";
$mailtoUrl = "mailto:" . urlencode($receipt['participant_email'] ?? '') . "?subject=" . urlencode($emailSubject) . "&body=" . urlencode($emailBody);
?>

<div class="max-w-4xl mx-auto py-2">
  
  <!-- Top Action Toolbar -->
  <div class="bg-surface-card border border-border-dark rounded-xl p-5 mb-6 flex flex-col md:flex-row md:items-center justify-between gap-4">
    <div>
      <div class="flex items-center gap-2 mb-1">
        <span class="px-2.5 py-0.5 rounded bg-accent-gold/15 text-accent-gold text-[10px] font-bold uppercase tracking-wider border border-accent-gold/30">
          Official Receipt Record
        </span>
        <span class="font-mono text-xs text-text-muted"><?= e($receipt['receipt_number']) ?></span>
      </div>
      <h1 class="font-headline font-bold text-xl text-text-on-dark-heading">
        <?= e($receipt['participant_name']) ?> — <?= e($evName) ?>
      </h1>
      <p class="text-xs text-text-muted">
        Reg ID: <strong class="text-accent-gold font-mono"><?= e($regId) ?></strong> • Mobile: +91 <?= e($cleanPhone) ?>
      </p>
    </div>

    <!-- Direct Dispatch Buttons -->
    <div class="grid grid-cols-2 sm:flex sm:flex-wrap items-center gap-2 w-full md:w-auto pt-2 md:pt-0 border-t border-border-dark/60 md:border-t-0">
      <!-- Share Receipt Image on WhatsApp (html-to-image 1080x1350) -->
      <button type="button" onclick="shareReceipt('image', this)" class="col-span-2 sm:col-auto px-4 py-3 sm:py-2 bg-emerald-600 hover:bg-emerald-500 text-white rounded font-headline font-bold text-xs uppercase tracking-wider inline-flex items-center justify-center gap-1.5 transition-colors shadow-sm active:scale-95 cursor-pointer" title="Render 1080×1350 Receipt Image via html-to-image & Share on WhatsApp">
        <span class="material-symbols-outlined text-[16px]">chat</span>
        <span>Share on WhatsApp</span>
      </button>

      <!-- Download 1080x1350 PNG directly -->
      <button type="button" onclick="saveAsImage(this)" class="px-3.5 py-2.5 sm:py-2 bg-blue-600 hover:bg-blue-500 text-white rounded font-headline font-bold text-xs uppercase tracking-wider inline-flex items-center justify-center gap-1.5 transition-colors active:scale-95 shadow-sm cursor-pointer" title="Save 1080×1350 PNG Receipt Image">
        <span class="material-symbols-outlined text-[16px]">image</span>
        <span>Save PNG</span>
      </button>

      <!-- Official Voucher (PDF / Print) -->
      <a href="<?= url('receipt/' . $receipt['id'] . '/print') ?>" target="_blank" class="px-3.5 py-2.5 sm:py-2 bg-accent-gold hover:bg-accent-gold-light text-surface-dark-base rounded font-headline font-bold text-xs uppercase tracking-wider inline-flex items-center justify-center gap-1.5 transition-colors active:scale-95 shadow-sm" title="Save as PDF, Share as PDF, or Save as Image">
        <span class="material-symbols-outlined text-[16px]">file_download</span>
        <span>Voucher / PDF</span>
      </a>

      <!-- Send on Email -->
      <a href="<?= $mailtoUrl ?>" class="px-3.5 py-2.5 sm:py-2 bg-surface-dark-alt border border-border-dark hover:border-accent-gold text-text-on-dark-heading hover:text-accent-gold rounded font-headline font-semibold text-xs uppercase tracking-wider inline-flex items-center justify-center gap-1.5 transition-colors">
        <span class="material-symbols-outlined text-[16px]">mail</span>
        <span>Email</span>
      </a>

      <!-- Back Button -->
      <a href="<?= url('campaigner/receipts') ?>" class="col-span-2 sm:col-auto px-3.5 py-2.5 sm:py-2 bg-surface-dark-alt border border-border-dark text-text-muted hover:text-text-on-dark-heading rounded text-xs text-center transition-colors">
        Back to Ledger
      </a>
    </div>
  </div>

  <!-- Embedded Authentic Print Voucher -->
  <link rel="stylesheet" href="<?= asset('css/print.css') ?>?v=<?= time() ?>">
  <?php $hideScreenActions = true; require __DIR__ . '/../receipts/print.php'; ?>

</div>
