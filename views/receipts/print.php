<?php
// Extract event details from first item or aggregate
$items = $receipt['items'] ?? [];
$firstItem = $items[0] ?? null;

if (!function_exists('formatReceiptAmount')) {
    function formatReceiptAmount($amt): string {
        $num = (float)$amt;
        return '₹' . (floor($num) == $num ? number_format($num, 0, '.', '') : number_format($num, 2, '.', ''));
    }
}

// Determine track and event display
$trackName = 'AAKRITI';
$eventName = 'EVENT';
$eventVenue = 'CAMPUS ARENA';
$participationType = 'SINGLE';

if ($firstItem) {
    $eventName = strtoupper($firstItem['event_name'] ?? 'EVENT');
    $cat = $firstItem['event_category'] ?? '';
    if (stripos($cat, 'aakriti') !== false || stripos($cat, 'software') !== false || stripos($cat, 'techtrail') !== false) {
        $trackName = 'AAKRITI';
    } elseif (stripos($cat, 'aarohan') !== false) {
        $trackName = 'AAROHAN';
    } elseif (stripos($cat, 'aavinya') !== false) {
        $trackName = 'AAVINYA';
    } else {
        $trackName = strtoupper($cat ?: 'SYMPOSIUM');
    }

    // Precise event venue lookup
    $venueVal = !empty($firstItem['venue']) ? trim($firstItem['venue']) : '';
    $minTeam = (int)($firstItem['min_team'] ?? 0);
    $maxTeam = (int)($firstItem['max_team'] ?? 0);

    // Fallback query if venue or team sizes are missing from item
    if ((empty($venueVal) || $minTeam === 0) && !empty($firstItem['event_id'])) {
        try {
            $db = \App\Models\Database::getConnection();
            $stmtEv = $db->prepare("SELECT venue, min_team, max_team, category FROM events WHERE id = ?");
            $stmtEv->execute([(int)$firstItem['event_id']]);
            $evRow = $stmtEv->fetch();
            if ($evRow) {
                if (empty($venueVal) && !empty($evRow['venue'])) $venueVal = $evRow['venue'];
                if ($minTeam === 0 && !empty($evRow['min_team'])) $minTeam = (int)$evRow['min_team'];
                if ($maxTeam === 0 && !empty($evRow['max_team'])) $maxTeam = (int)$evRow['max_team'];
                if ($trackName === 'SYMPOSIUM' && !empty($evRow['category'])) {
                    if (stripos($evRow['category'], 'aakriti') !== false) $trackName = 'AAKRITI';
                    elseif (stripos($evRow['category'], 'aarohan') !== false) $trackName = 'AAROHAN';
                    elseif (stripos($evRow['category'], 'aavinya') !== false) $trackName = 'AAVINYA';
                }
            }
        } catch (\Exception $e) {
            // ignore fallback error
        }
    }

    $eventVenue = strtoupper(!empty($venueVal) ? $venueVal : 'CAMPUS ARENA');
    if ($minTeam === 0) $minTeam = 1;
    if ($maxTeam === 0) $maxTeam = 1;

    $teamSize = (int)($firstItem['team_size'] ?? 1);
    $teammates = trim((string)($firstItem['teammate_names'] ?? ''));
    $feeModel = $firstItem['fee_model'] ?? 'per_team';
    $baseFee = (float)($firstItem['base_fee'] ?? 0);

    if ($minTeam === 1 && $maxTeam === 1) {
        $participationType = 'SINGLE';
    } elseif ($minTeam === 2 && $maxTeam === 2) {
        $participationType = 'PAIR OF 2';
    } elseif ($minTeam === 6 && $maxTeam === 6) {
        $participationType = 'TEAM OF 6';
    } elseif ($teamSize > 1) {
        if ($feeModel === 'per_person') {
            $headAmt = $baseFee > 0 ? (int)$baseFee : (int)($firstItem['amount'] / max(1, $teamSize));
            $participationType = "TEAM OF {$teamSize} (₹{$headAmt}/HEAD)";
        } else {
            $participationType = "TEAM OF {$teamSize} (FLAT TEAM)";
        }
    } elseif ($minTeam > 1 || $maxTeam > 1) {
        $participationType = "TEAM OF {$minTeam}–{$maxTeam}";
    } else {
        $participationType = "SINGLE";
    }
}

// Issuer title
$issuerRole = $receipt['issuer_role'] ?? 'campaigner';
$issuerTitle = ($issuerRole === 'admin') ? 'Symposium Director / Admin' : (($issuerRole === 'handler') ? 'Event Operations Desk' : 'Campaigning Head');
$cleanRecFile = preg_replace('/[^a-zA-Z0-9_\-]/', '_', $receipt['receipt_number'] ?? 'VOUCHER');

// Compute Participant WhatsApp dispatch message & deep link
$cleanPhone = preg_replace('/[^0-9]/', '', (string)($receipt['participant_mobile'] ?? ''));
if (strlen($cleanPhone) > 10) $cleanPhone = substr($cleanPhone, -10);

$waData = [
    'participant_name' => $receipt['participant_name'] ?? 'Participant',
    'event_name' => $eventName,
    'event_category' => $firstItem['event_category'] ?? $trackName,
    'registration_code' => $firstItem['registration_code'] ?? ('REG-' . $receipt['receipt_number']),
    'receipt_number' => $receipt['receipt_number'] ?? '',
    'amount' => $receipt['total_amount'] ?? 0,
    'payment_method' => $receipt['payment_method'] ?? 'CASH',
    'issuer_name' => $receipt['issuer_name'] ?? 'Authorized Campaigner',
    'venue' => $eventVenue,
    'min_team' => $minTeam,
    'max_team' => $maxTeam,
    'team_size' => $teamSize,
    'teammates' => $teammates,
    'fee_model' => $feeModel,
    'base_fee' => $baseFee,
];
$officialWhatsAppText = buildSingleEventWhatsAppMessage($waData, '');
$whatsappUrl = 'https://api.whatsapp.com/send?phone=91' . $cleanPhone . '&text=' . rawurlencode($officialWhatsAppText);
if (!isset($hideScreenActions) && (($_GET['embed'] ?? '') === '1')) {
    $hideScreenActions = true;
}
?>

<?php if (empty($hideScreenActions)): ?>
  <!-- Screen Action Toolbar (Hidden during print / image export) -->
  <div class="no-print rc-screen-actions">
    <div class="rc-actions-inner">
      <div class="rc-actions-left">
        <span class="rc-verified-badge">✓ Official Stamped Voucher</span>
        <span class="rc-actions-recno"><?= e($receipt['receipt_number']) ?></span>
      </div>
      <div class="rc-actions-right">
        <!-- 1. Save as PDF -->
        <button type="button" id="btnSavePdf" onclick="saveAsPdf()" class="rc-action-btn primary" title="Download Official PDF Document (1080×1350 4:5 Ratio)">
          <svg width="15" height="15" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M3 17a1 1 0 011-1h12a1 1 0 110 2H4a1 1 0 01-1-1zm3.293-7.707a1 1 0 011.414 0L9 10.586V3a1 1 0 112 0v7.586l1.293-1.293a1 1 0 111.414 1.414l-3 3a1 1 0 01-1.414 0l-3-3a1 1 0 010-1.414z" clip-rule="evenodd"></path></svg>
          <span>Save PDF</span>
        </button>

        <!-- 2. Share PDF on WhatsApp -->
        <button type="button" id="btnSharePdf" onclick="shareReceipt('pdf')" class="rc-action-btn share-btn" title="Send Official PDF Voucher (4:5 Ratio) on WhatsApp">
          <svg width="15" height="15" fill="currentColor" viewBox="0 0 24 24"><path d="M.057 24l1.687-6.163c-1.041-1.804-1.588-3.849-1.587-5.946.003-6.556 5.338-11.891 11.893-11.891 3.181.001 6.167 1.24 8.413 3.488 2.245 2.248 3.481 5.236 3.48 8.414-.003 6.557-5.338 11.892-11.893 11.892-1.99-.001-3.951-.5-5.688-1.448l-6.305 1.654zm6.597-3.807c1.676.995 3.276 1.591 5.392 1.592 5.448 0 9.886-4.434 9.889-9.885.002-5.462-4.415-9.89-9.881-9.892-5.452 0-9.887 4.434-9.889 9.884-.001 2.225.651 3.891 1.746 5.634l-.999 3.648 3.742-.981zm11.387-5.464c-.074-.124-.272-.198-.57-.347-.297-.149-1.758-.868-2.031-.967-.272-.099-.47-.149-.669.149-.198.297-.768.967-.941 1.165-.173.198-.347.223-.644.074-.297-.149-1.255-.462-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.297-.347.446-.521.151-.172.2-.296.3-.495.099-.198.05-.372-.025-.521-.075-.148-.669-1.611-.916-2.206-.242-.579-.487-.501-.669-.51l-.57-.01c-.198 0-.52.074-.792.372s-1.04 1.016-1.04 2.479 1.065 2.876 1.213 3.074c.149.198 2.095 3.2 5.076 4.487.709.306 1.263.489 1.694.626.712.226 1.36.194 1.872.118.571-.085 1.758-.719 2.006-1.413.248-.695.248-1.29.173-1.414z"/></svg>
          <span>Share PDF</span>
        </button>

        <!-- 3. Share Image on WhatsApp (html-to-image 1080x1350) -->
        <button type="button" id="btnShareImg" onclick="shareReceipt('image')" class="rc-action-btn share-btn" style="background-color: #059669;" title="Share 1080×1350 px Receipt Image on WhatsApp">
          <svg width="15" height="15" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M4 3a2 2 0 00-2 2v10a2 2 0 002 2h12a2 2 0 002-2V5a2 2 0 00-2-2H4zm12 12H4l4-8 3 6 2-4 3 6z" clip-rule="evenodd"></path></svg>
          <span>Share Image</span>
        </button>

        <!-- 4. Save as Image (1080x1350 PNG) -->
        <button type="button" id="btnSaveImage" onclick="saveAsImage()" class="rc-action-btn image-btn" title="Download Crisp 1080×1350 px PNG Image (4:5 Ratio)">
          <svg width="15" height="15" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M4 3a2 2 0 00-2 2v10a2 2 0 002 2h12a2 2 0 002-2V5a2 2 0 00-2-2H4zm12 12H4l4-8 3 6 2-4 3 6z" clip-rule="evenodd"></path></svg>
          <span>Save PNG</span>
        </button>

        <!-- 5. Print Dialog -->
        <button type="button" onclick="window.print()" class="rc-action-btn secondary" title="Open Native Print Dialog (4:5 Ratio)">
          <svg width="15" height="15" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M5 4v3H4a2 2 0 00-2 2v3a2 2 0 002 2h1v2a2 2 0 002 2h6a2 2 0 002-2v-2h1a2 2 0 002-2V9a2 2 0 00-2-2h-1V4a2 2 0 00-2-2H7a2 2 0 00-2 2zm8 0H7v3h6V4zm0 8H7v4h6v-4z" clip-rule="evenodd"></path></svg>
          <span>Print</span>
        </button>
      </div>
    </div>
  </div>
<?php endif; ?>

<style>
/* STRICT 1080 x 1350 PX (4:5 RATIO) GUARANTEE - IMMUTABLE OVERRIDES */
html, body {
  overflow-x: hidden !important;
  max-width: 100vw !important;
}
.a4-stage, #rcStage {
  width: 100% !important;
  max-width: 100vw !important;
  overflow: hidden !important;
  display: flex !important;
  justify-content: center !important;
  align-items: flex-start !important;
  box-sizing: border-box !important;
}
.rc-screen-actions {
  max-width: 720px !important;
}
.official-receipt-wrapper, #receiptSheet {
  width: 720px !important;
  min-width: 720px !important;
  max-width: 720px !important;
  height: 900px !important;
  min-height: 900px !important;
  max-height: 900px !important;
  aspect-ratio: 1080 / 1350 !important;
  box-sizing: border-box !important;
  display: flex !important;
  flex-direction: column !important;
  justify-content: space-between !important;
  margin: 0 auto !important;
  background-color: #FFFFFF !important;
  border: 1.5px solid #08090C !important;
  box-shadow: 0 4px 28px rgba(0, 0, 0, 0.45) !important;
  border-radius: 4px !important;
  overflow: hidden !important;
  position: relative !important;
}
.rc-header-dark {
  padding: 0.7rem 1.35rem 0.6rem !important;
  flex: 0 0 auto !important;
  position: relative !important;
  background-color: #08090C !important;
}
.rc-id-bar {
  background-color: #08090C !important;
  border-top: 1px solid #1E2330 !important;
  padding: 0.5rem 1.35rem !important;
  display: grid !important;
  grid-template-columns: 1.15fr 0.85fr !important;
  align-items: center !important;
  gap: 1.25rem !important;
  flex: 0 0 auto !important;
}
.rc-id-right {
  border-left: 1px solid #232730 !important;
  padding-left: 1.25rem !important;
  text-align: left !important;
}
.rc-body-white {
  background-color: #FFFFFF !important;
  color: #111827 !important;
  padding: 0.85rem 1.5rem !important;
  flex: 1 1 auto !important;
  display: flex !important;
  flex-direction: column !important;
  justify-content: space-between !important;
  box-sizing: border-box !important;
  overflow: hidden !important;
}
.rc-section-title {
  font-size: 0.7rem !important;
  font-weight: 800 !important;
  letter-spacing: 0.14em !important;
  color: #111827 !important;
  border-bottom: 1.5px solid #111827 !important;
  padding-bottom: 0.12rem !important;
  margin-bottom: 0.35rem !important;
}
.rc-details-grid {
  display: grid !important;
  grid-template-columns: 1fr 1fr !important;
  gap: 0.3rem 1.4rem !important;
  margin-bottom: 0.45rem !important;
}
.rc-event-box {
  background-color: #FFFFFF !important;
  border: 1.5px solid #111827 !important;
  border-radius: 4px !important;
  overflow: hidden !important;
  margin-bottom: 0.45rem !important;
}
.rc-event-topbar {
  background-color: #08090C !important;
  color: #FFFFFF !important;
  padding: 0.3rem 0.75rem !important;
  display: flex !important;
  justify-content: space-between !important;
  align-items: center !important;
  font-size: 0.68rem !important;
  font-weight: 700 !important;
  letter-spacing: 0.08em !important;
}
.rc-event-inner {
  display: grid !important;
  grid-template-columns: 2.1fr 1.3fr 1.1fr !important;
  align-items: center !important;
  padding: 0.5rem 0.75rem !important;
}
.rc-event-title-block {
  display: flex !important;
  align-items: center !important;
  gap: 0.75rem !important;
  border-right: 1.5px solid #E5E7EB !important;
  padding-right: 0.75rem !important;
}
.rc-event-type-block {
  display: flex !important;
  flex-direction: column !important;
  align-items: center !important;
  justify-content: center !important;
  border-right: 1.5px solid #E5E7EB !important;
  padding: 0 0.75rem !important;
  text-align: center !important;
}
.rc-event-fee-block {
  display: flex !important;
  flex-direction: column !important;
  align-items: center !important;
  justify-content: center !important;
  padding-left: 0.75rem !important;
  text-align: center !important;
}
.rc-payment-grid {
  display: grid !important;
  grid-template-columns: 1fr 1fr 1fr !important;
  align-items: center !important;
  border-bottom: 1.5px solid #D1D5DB !important;
  padding: 0.4rem 0 !important;
  margin-bottom: 0.55rem !important;
}
.rc-pay-col {
  display: flex !important;
  flex-direction: column !important;
  align-items: center !important;
  justify-content: center !important;
  text-align: center !important;
}
.rc-pay-col:not(:last-child) {
  border-right: 1.5px solid #E5E7EB !important;
}
.rc-title-main {
  font-family: 'League Spartan', 'Poppins', sans-serif !important;
  font-size: 1.55rem !important;
  font-weight: 800 !important;
  letter-spacing: -0.02em !important;
}
.rc-headline-receipt {
  font-family: 'League Spartan', 'Poppins', sans-serif !important;
  font-size: 2.1rem !important;
  font-weight: 900 !important;
  letter-spacing: 0.05em !important;
  color: #FFFFFF !important;
  line-height: 1 !important;
  margin: 0.15rem 0 !important;
}
.rc-receipt-no {
  font-family: 'League Spartan', 'Poppins', sans-serif !important;
  font-size: 1.35rem !important;
  font-weight: 800 !important;
  color: #C6A45B !important;
  letter-spacing: 0.02em !important;
}
.rc-logo-img {
  height: 52px !important;
  width: 52px !important;
  object-fit: contain !important;
}
.rc-header-watermark {
  position: absolute !important;
  top: 50% !important;
  right: 1.25rem !important;
  transform: translateY(-50%) !important;
  width: 140px !important;
  height: 140px !important;
  display: flex !important;
  align-items: center !important;
  justify-content: center !important;
  pointer-events: none !important;
  z-index: 1 !important;
}
.rc-header-watermark-img {
  width: 100% !important;
  height: 100% !important;
  object-fit: contain !important;
  opacity: 0.15 !important;
}
.rc-event-icon-box {
  width: 44px !important;
  height: 44px !important;
  background-color: #0E1118 !important;
  border: 1px solid #C6A45B !important;
  border-radius: 6px !important;
  display: flex !important;
  align-items: center !important;
  justify-content: center !important;
  flex-shrink: 0 !important;
}
.rc-event-name-large {
  font-size: 1.15rem !important;
  font-weight: 800 !important;
  color: #111827 !important;
  line-height: 1.15 !important;
  letter-spacing: -0.01em !important;
  text-transform: uppercase !important;
}
.rc-participation-pill {
  font-size: 1.25rem !important;
  font-weight: 900 !important;
  color: #111827 !important;
  margin-top: 0.2rem !important;
  text-align: center !important;
}
.rc-event-fee-val {
  font-size: 1.7rem !important;
  font-weight: 900 !important;
  color: #111827 !important;
  margin-top: 0.2rem !important;
  text-align: center !important;
}
.rc-pay-val {
  font-size: 1.15rem !important;
  font-weight: 800 !important;
  color: #111827 !important;
  margin-top: 0.2rem !important;
}
.rc-pay-val.rc-status-verified {
  color: #16A34A !important;
}
.rc-amount-received {
  font-size: 1.55rem !important;
  font-weight: 900 !important;
  color: #111827 !important;
}
.rc-qr-image {
  width: 65px !important;
  height: 65px !important;
  object-fit: contain !important;
}
.rc-important-banner {
  background-color: #FFFFFF !important;
  border: 1.5px solid #08090C !important;
  border-radius: 4px !important;
  padding: 0.45rem 0.8rem !important;
  display: flex !important;
  flex-direction: column !important;
  gap: 0.25rem !important;
}
.rc-important-heading {
  font-size: 0.8rem !important;
  font-weight: 900 !important;
  letter-spacing: 0.1em !important;
  color: #111827 !important;
  text-align: center !important;
}
.rc-important-content-row {
  display: flex !important;
  justify-content: space-between !important;
  align-items: center !important;
  gap: 0.85rem !important;
}
.rc-important-p {
  font-size: 0.7rem !important;
  font-weight: 600 !important;
  color: #1F2937 !important;
  line-height: 1.32 !important;
  margin: 0 !important;
  flex: 1 !important;
}
.rc-qr-box {
  background-color: #FEF9C3 !important;
  border: 1.5px solid #CA8A04 !important;
  border-radius: 4px !important;
  padding: 0.3rem 0.5rem !important;
  display: flex !important;
  align-items: center !important;
  gap: 0.5rem !important;
  flex-shrink: 0 !important;
}
.rc-footer-dark {
  background-color: #08090C !important;
  color: #FFFFFF !important;
  padding: 0.55rem 1.35rem 0.45rem !important;
  flex: 0 0 auto !important;
}
.rc-footer-inner {
  display: flex !important;
  justify-content: space-between !important;
  align-items: center !important;
  border-bottom: 1px solid #1E2330 !important;
  padding-bottom: 0.4rem !important;
  margin-bottom: 0.35rem !important;
}
.rc-confirmed-block {
  display: flex !important;
  align-items: center !important;
  gap: 0.65rem !important;
  flex: 1 !important;
}
.rc-assigned-block {
  border-left: 1px solid #232730 !important;
  padding-left: 1.25rem !important;
  text-align: left !important;
}
@media print {
  @page {
    size: 210mm 262.5mm;
    margin: 0 !important;
  }
  html, body {
    width: 210mm !important;
    height: 262.5mm !important;
    max-height: 262.5mm !important;
    margin: 0 !important;
    padding: 0 !important;
    overflow: hidden !important;
    -webkit-print-color-adjust: exact !important;
    print-color-adjust: exact !important;
  }
  .official-receipt-wrapper, #receiptSheet {
    width: 210mm !important;
    min-width: 210mm !important;
    max-width: 210mm !important;
    height: 262.5mm !important;
    min-height: 262.5mm !important;
    max-height: 262.5mm !important;
    aspect-ratio: 1080 / 1350 !important;
    margin: 0 !important;
    padding: 0 !important;
    border: none !important;
    box-shadow: none !important;
  }
}
</style>

<div class="a4-stage" id="rcStage">
<div class="official-receipt-wrapper" id="receiptSheet" data-receipt-id="<?= (int)($receipt['id'] ?? 0) ?>">
  
  <!-- 1. TOP HEADER (Dark Editorial Navy) -->
  <div class="rc-header-dark">
    <div class="rc-header-content">
      <div class="rc-header-brand">
        <img src="<?= asset('images/aavishkar_emblem_clean.png') ?>" alt="Aavishkar Emblem" class="rc-logo-img">
        <div class="rc-header-text">
          <div class="rc-title-main">Aavishkar'27</div>
          <div class="rc-subtitle-gold">GCEK | 2027</div>
          <div class="rc-inst-line">National Level Technical Symposium</div>
          <div class="rc-inst-name">Government College of Engineering, Karad</div>
          <div class="rc-inst-sub">(An Autonomous Institute of Government of Maharashtra)</div>
          <div class="rc-inst-est">Estimated 1960.</div>
        </div>
      </div>
    </div>
    <!-- Top-Right Authentic Logo Watermark (from Canva reference design) -->
    <div class="rc-header-watermark">
      <img src="<?= asset('images/aavishkar_emblem_clean.png') ?>" alt="Aavishkar Watermark" class="rc-header-watermark-img">
    </div>
  </div>

  <!-- Gold Dividing Bar -->
  <div class="rc-divider-gold"></div>

  <!-- 2. RECEIPT IDENTITY SECTION -->
  <div class="rc-id-bar">
    <div class="rc-id-left">
      <div class="rc-tracking-label">O F F I C I A L &nbsp; R E G I S T R A T I O N</div>
      <div class="rc-headline-receipt">RECEIPT</div>
      <div class="rc-thankyou-text">Thank you for becoming part of Aavishkar’27.<br>Your participation is valuable for us.</div>
    </div>
    <div class="rc-id-right">
      <div class="rc-tracking-label">R E C E I P T &nbsp; N O .</div>
      <div class="rc-receipt-no"><?= e($receipt['receipt_number']) ?></div>
      <div class="rc-tracking-label" style="margin-top: 0.35rem;">I S S U E D &nbsp; O N :</div>
      <div class="rc-issued-date"><?= formatDate($receipt['created_at'], 'd F Y, h:i A') ?></div>
    </div>
  </div>

  <!-- 3. WHITE DOCUMENT BODY -->
  <div class="rc-body-white">
    
    <!-- PARTICIPANT DETAILS -->
    <div class="rc-section-title">P A R T I C I P A N T &nbsp; D E T A I L S</div>
    <div class="rc-details-grid">
      <div class="rc-field-col">
        <div class="rc-field-label">FULL NAME:</div>
        <div class="rc-field-value"><?= e($receipt['participant_name']) ?></div>
      </div>
      <div class="rc-field-col">
        <div class="rc-field-label">COLLEGE NAME:</div>
        <div class="rc-field-value"><?= e($receipt['participant_institution']) ?></div>
      </div>
      <div class="rc-field-col">
        <div class="rc-field-label">MOBILE NO.:</div>
        <div class="rc-field-value"><?= e($receipt['participant_mobile']) ?></div>
      </div>
      <div class="rc-field-col">
        <div class="rc-field-label">EVENT PARTICPATED IN::</div>
        <div class="rc-field-value rc-highlight-event"><?= e($trackName) ?> | <?= e($eventName) ?></div>
      </div>
    </div>

    <!-- EVENT DETAILS CARD -->
    <div class="rc-event-box">
      <!-- Dark Event Bar -->
      <div class="rc-event-topbar">
        <div class="rc-event-topbar-left">EVENT DETAILS</div>
        <div class="rc-event-topbar-center"><?= e($trackName) ?></div>
        <div class="rc-event-topbar-right">
          <svg style="width:13px;height:13px;display:inline-block;vertical-align:middle;margin-right:4px;" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M5.05 4.05a7 7 0 119.9 9.9L10 18.9l-4.95-4.95a7 7 0 010-9.9zM10 11a2 2 0 100-4 2 2 0 000 4z" clip-rule="evenodd"></path></svg>
          <span><?= e($eventVenue) ?></span>
        </div>
      </div>

      <!-- Event Info Inner Grid -->
      <div class="rc-event-inner">
        <div class="rc-event-title-block">
          <div class="rc-event-icon-box">
            <svg style="width:24px;height:24px;color:#C6A45B;" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M11.49 3.17c-.38-1.56-2.6-1.56-2.98 0a1.532 1.532 0 01-2.286.948c-1.372-.836-2.942.734-2.106 2.106.54.886.061 2.042-.947 2.287-1.561.379-1.561 2.6 0 2.978a1.532 1.532 0 01.947 2.287c-.836 1.372.734 2.942 2.106 2.106a1.532 1.532 0 012.287.947c.379 1.561 2.6 1.561 2.978 0a1.533 1.533 0 012.287-.947c1.372.836 2.942-.734 2.106-2.106a1.533 1.533 0 01.947-2.287c1.561-.379 1.561-2.6 0-2.978a1.532 1.532 0 01-.947-2.287c.836-1.372-.734-2.942-2.106-2.106a1.532 1.532 0 01-2.287-.947zM10 13a3 3 0 100-6 3 3 0 000 6z" clip-rule="evenodd"></path></svg>
          </div>
          <div>
            <div class="rc-event-name-large"><?= e($eventName) ?></div>
            <div class="rc-event-sub-info">LOCATION: <?= e($eventVenue) ?></div>
            <?php if (!empty($teammates)): ?>
              <div style="font-size: 0.65rem; color: #1E293B; font-weight: 600; margin-top: 1px;">
                <span style="color: #92400E; font-weight: 700;">TEAMMATES:</span> <?= e($teammates) ?>
              </div>
            <?php endif; ?>
            <div class="rc-event-date-stamp">Symposium 2027 • GCE Karad</div>
          </div>
        </div>

        <div class="rc-event-type-block">
          <div class="rc-field-label" style="text-align: center;">PARTICIPATION IN:</div>
          <div class="rc-participation-pill"><?= e($participationType) ?></div>
        </div>

        <div class="rc-event-fee-block">
          <div class="rc-field-label" style="text-align: right;">EVENT FEE:</div>
          <div class="rc-event-fee-val"><?= formatReceiptAmount($receipt['total_amount']) ?></div>
        </div>
      </div>
    </div>

    <!-- If multiple events are included, show compact itemized table -->
    <?php if (count($items) > 1): ?>
      <div style="margin-top: 0.5rem; margin-bottom: 0.75rem;">
        <div style="font-size: 0.72rem; font-weight: 700; text-transform: uppercase; color: #4B5563; margin-bottom: 0.25rem;">All Included Event Registrations:</div>
        <table style="width: 100%; border-collapse: collapse; font-size: 0.78rem; border: 1px solid #E5E7EB;">
          <thead style="background: #F3F4F6;">
            <tr>
              <th style="padding: 4px 8px; text-align: left; border-bottom: 1px solid #D1D5DB;">Reg Code</th>
              <th style="padding: 4px 8px; text-align: left; border-bottom: 1px solid #D1D5DB;">Event Name</th>
              <th style="padding: 4px 8px; text-align: left; border-bottom: 1px solid #D1D5DB;">Category</th>
              <th style="padding: 4px 8px; text-align: right; border-bottom: 1px solid #D1D5DB;">Fee</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($items as $it): ?>
              <tr>
                <td style="padding: 4px 8px; font-family: monospace; font-weight: 600; border-bottom: 1px solid #E5E7EB;"><?= e($it['registration_code']) ?></td>
                <td style="padding: 4px 8px; font-weight: 600; border-bottom: 1px solid #E5E7EB;"><?= e($it['event_name']) ?></td>
                <td style="padding: 4px 8px; color: #6B7280; border-bottom: 1px solid #E5E7EB;"><?= e($it['event_category']) ?></td>
                <td style="padding: 4px 8px; text-align: right; font-weight: 700; border-bottom: 1px solid #E5E7EB;"><?= formatReceiptAmount($it['amount']) ?></td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    <?php endif; ?>

    <!-- PAYMENT DETAILS -->
    <div class="rc-section-title" style="margin-top: 0.85rem;">P A Y M E N T &nbsp; D E T A I L S</div>
    <div class="rc-payment-grid">
      <div class="rc-pay-col">
        <div class="rc-field-label">MODE OF PAYMENT:</div>
        <div class="rc-pay-val"><?= strtoupper(e($receipt['payment_method'])) ?></div>
      </div>
      <div class="rc-pay-col" style="text-align: center;">
        <div class="rc-field-label">PAYMENT STATUS:</div>
        <div class="rc-pay-val rc-status-verified">VERIFIED</div>
      </div>
      <div class="rc-pay-col" style="text-align: right;">
        <div class="rc-field-label">AMOUNT RECEIVED:</div>
        <div class="rc-pay-val rc-amount-received"><?= formatReceiptAmount($receipt['total_amount']) ?></div>
      </div>
    </div>

    <!-- IMPORTANT CALLOUT WITH OFFICIAL QR CODE -->
    <div class="rc-important-banner">
      <div class="rc-important-heading">IMPORTANT</div>
      <div class="rc-important-content-row">
        <p class="rc-important-p">
          After receiving this receipt, please scan the QR code to visit the official Aavishkar’27 website and contact the respective Event Head for further instructions and event-related updates.
        </p>

        <div class="rc-qr-box">
          <div class="rc-qr-cta">
            SCAN THIS QR<br>TO KNOW<br>MORE ABOUT<br>OTHER EVENTS.
          </div>
          <img src="<?= asset('images/aavishkar27.vercel.png') ?>" alt="Aavishkar Website QR" class="rc-qr-image">
        </div>
      </div>
    </div>

  </div>

  <!-- 4. BOTTOM FOOTER CERTIFICATION (Dark Editorial) -->
  <div class="rc-footer-dark">
    <div class="rc-footer-inner">
      <div class="rc-confirmed-block">
        <div class="rc-check-circle">
          <svg viewBox="0 0 20 20" fill="currentColor"><path fill-rule="evenodd" d="M16.707 5.293a1 1 0 010 1.414l-8 8a1 1 0 01-1.414 0l-4-4a1 1 0 011.414-1.414L8 12.586l7.293-7.293a1 1 0 011.414 0z" clip-rule="evenodd"></path></svg>
        </div>
        <div>
          <div class="rc-conf-title">REGISTRATION CONFIRMED</div>
          <div class="rc-conf-sub">Your registration for the selected event has been successfully recorded.<br>Keep this receipt for your records.</div>
        </div>
      </div>

      <div class="rc-assigned-block">
        <div class="rc-assigned-label">RECEIPT ASSIGNED BY:</div>
        <div class="rc-assigned-name"><?= strtoupper(e($receipt['issuer_name'])) ?></div>
        <div class="rc-assigned-role"><?= e($issuerTitle) ?></div>
      </div>
    </div>

    <div class="rc-footer-bottom-brand">
      <img src="<?= asset('images/aavishkar_emblem_clean.png') ?>" alt="Logo" class="rc-footer-logo-img">
      <span class="rc-footer-brand-title">Aavishkar'27</span>
      <span class="rc-footer-brand-sub">GCEK | 2027</span>
    </div>
  </div>

</div>
</div>

<script>
// Auto-scale the 1080x1350 (4:5) document (720x900 CSS base) so that on screens < 720px,
// the entire document scales proportionally to fit in portrait with zero horizontal scroll!
function autoScaleReceipt() {
  const stage = document.getElementById('rcStage');
  const sheet = document.getElementById('receiptSheet');
  if (!stage || !sheet) return;

  const containerWidth = stage.parentElement ? stage.parentElement.clientWidth : (document.documentElement.clientWidth || window.innerWidth);
  const screenWidth = Math.min(document.documentElement.clientWidth || window.innerWidth, containerWidth || window.innerWidth);
  const padding = screenWidth < 480 ? 12 : 24;
  const availableWidth = screenWidth - padding;

  if (availableWidth < 720) {
    const scale = Math.max(0.25, availableWidth / 720);
    sheet.style.transform = `scale(${scale})`;
    sheet.style.transformOrigin = 'top center';
    const scaledHeight = Math.ceil(900 * scale);
    stage.style.height = `${scaledHeight + 20}px`;
    stage.style.width = '100%';
    stage.style.overflow = 'hidden';
    sheet.style.marginBottom = `-${900 - scaledHeight}px`;
  } else {
    sheet.style.transform = 'none';
    stage.style.height = 'auto';
    stage.style.width = 'auto';
    stage.style.overflow = 'visible';
    sheet.style.marginBottom = '0';
  }
}

window.addEventListener('resize', autoScaleReceipt);
window.addEventListener('orientationchange', autoScaleReceipt);
document.addEventListener('DOMContentLoaded', autoScaleReceipt);
setTimeout(autoScaleReceipt, 100);

async function generate1080x1350Canvas() {
  if (!window.AavishkarReceiptShare) {
    throw new Error('Receipt share engine (html-to-image) not loaded');
  }
  return await window.AavishkarReceiptShare.generateCanvasFromDom();
}

function saveAsPdf(triggerBtn) {
  const btn = triggerBtn || document.getElementById('btnSavePdf');
  const filename = '<?= e($cleanRecFile) ?>.pdf';
  return window.AavishkarReceiptShare.savePdfFromDom(filename, btn);
}

function shareReceipt(type, triggerBtn) {
  const btn = triggerBtn || document.getElementById(type === 'pdf' ? 'btnSharePdf' : 'btnShareImg');
  const filename = type === 'pdf' ? '<?= e($cleanRecFile) ?>.pdf' : '<?= e($cleanRecFile) ?>.png';
  const waUrl = <?= json_encode($whatsappUrl) ?>;
  const waText = <?= json_encode($officialWhatsAppText) ?>;
  return window.AavishkarReceiptShare.shareFromDom(type, filename, waText, waUrl, btn);
}

function saveAsImage(triggerBtn) {
  const btn = triggerBtn || document.getElementById('btnSaveImage');
  const filename = '<?= e($cleanRecFile) ?>.png';
  return window.AavishkarReceiptShare.saveImageFromDom(filename, btn);
}
</script>
