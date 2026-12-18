<?php
use App\Core\Auth;
use App\Core\CSRF;

/**
 * Generate application URL
 */
function url(string $path = ''): string {
    // Vercel serverless entrypoint sits in /api/index.php; never emit /api prefix in app URLs
    if (getenv('VERCEL') || !empty($_ENV['VERCEL']) || !empty($_SERVER['VERCEL'])) {
        $baseUrl = '';
    } else {
        // Auto-detect base folder from SCRIPT_NAME if present (e.g. /Aavishkar on XAMPP)
        $scriptDir = dirname($_SERVER['SCRIPT_NAME'] ?? '');
        $scriptDir = str_replace('\\', '/', $scriptDir);
        if ($scriptDir === '/' || $scriptDir === '' || $scriptDir === '.' || $scriptDir === '/api') {
            $baseUrl = '';
        } else {
            $baseUrl = rtrim($scriptDir, '/');
        }
    }

    $path = ltrim($path, '/');
    return ($baseUrl ? $baseUrl . '/' : '/') . $path;
}

/**
 * Generate asset URL
 */
function asset(string $path): string {
    return url('assets/' . ltrim($path, '/'));
}

/**
 * Generate absolute HTTPS/HTTP URL (required by Open Graph / WhatsApp link crawlers)
 */
function full_url(string $path = ''): string {
    $relative = url($path);
    $proto = $_SERVER['HTTP_X_FORWARDED_PROTO']
        ?? ((!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http');
    if (getenv('VERCEL') || !empty($_ENV['VERCEL']) || !empty($_SERVER['VERCEL'])) {
        $proto = 'https';
    }
    $host = $_SERVER['HTTP_X_FORWARDED_HOST']
        ?? $_SERVER['HTTP_HOST']
        ?? getenv('VERCEL_URL')
        ?? '';
    if ($host === '') {
        return $relative;
    }
    return $proto . '://' . $host . $relative;
}

/**
 * Format currency in Indian Rupees format (₹)
 */
function formatCurrency(float $amount): string {
    return '₹' . number_format($amount, 2);
}

/**
 * HTML escape helper
 */
function e(?string $value): string {
    return htmlspecialchars($value ?? '', ENT_QUOTES, 'UTF-8');
}

/**
 * Generate CSRF input
 */
function csrf_field(): string {
    return CSRF::field();
}

/**
 * Get CSRF token
 */
function csrf_token(): string {
    return CSRF::token();
}

/**
 * Set flash message
 */
function flash(string $type, string $message): void {
    Auth::startSession();
    $_SESSION['flash_messages'][] = [
        'type' => $type, // 'success', 'danger', 'warning', 'info'
        'message' => $message
    ];
}

/**
 * Get and clear flash messages
 */
function get_flash(): array {
    Auth::startSession();
    $messages = $_SESSION['flash_messages'] ?? [];
    unset($_SESSION['flash_messages']);
    return $messages;
}

/**
 * Get current authenticated user
 */
function current_user(): ?array {
    return Auth::user();
}

/**
 * Format datetime string
 */
function formatDate(?string $datetime, string $format = 'd M Y, h:i A'): string {
    if (empty($datetime)) {
        return '—';
    }
    $ts = strtotime($datetime);
    return $ts ? date($format, $ts) : '—';
}

/**
 * Generate canonical hash for participant deduping
 */
function canonicalHash(string $email, string $phone): string {
    $normEmail = strtolower(trim($email));
    $normPhone = preg_replace('/[^0-9]/', '', $phone);
    // Use last 10 digits of mobile
    if (strlen($normPhone) > 10) {
        $normPhone = substr($normPhone, -10);
    }
    return hash('sha256', $normEmail . '|' . $normPhone);
}

/**
 * Format team participation format description (Single, Pair, Team)
 */
function formatParticipationType(int $minTeam = 1, int $maxTeam = 1, int $teamSize = 0, string $feeModel = 'per_team', float $baseFee = 0.0): string {
    if ($minTeam <= 1 && $maxTeam <= 1) {
        return 'Solo / Single Participant';
    } elseif ($minTeam === 2 && $maxTeam === 2) {
        return 'Compulsory Pair of 2 Members';
    } elseif ($minTeam === 6 && $maxTeam === 6) {
        return 'Team of 6 Members';
    } elseif ($teamSize > 0) {
        if ($feeModel === 'per_person') {
            $headStr = $baseFee > 0 ? " (₹" . (int)$baseFee . "/head)" : "";
            return "Team of {$teamSize} Members" . $headStr;
        } else {
            return "Team of {$teamSize} Members (Flat Team Entry)";
        }
    } elseif ($minTeam === $maxTeam) {
        return "Team of {$minTeam} Members";
    } else {
        return "Team of {$minTeam} to {$maxTeam} Members";
    }
}

/**
 * Build rich official WhatsApp message for a single event registration voucher
 * Formatted with ZERO bare links to completely prevent unwanted website/maps/social preview cards!
 */
function buildSingleEventWhatsAppMessage(array $data): string {
    $participantName = $data['participant_name'] ?? 'Participant';
    $eventName = $data['event_name'] ?? 'Symposium Challenge';
    $eventCategory = $data['event_category'] ?? 'Technical Arena';
    $regId = $data['registration_code'] ?? 'REG-PENDING';
    $receiptNo = $data['receipt_number'] ?? 'VOUCHER-PENDING';
    $amount = isset($data['amount']) ? formatCurrency((float)$data['amount']) : '₹0.00';
    $paymentMethod = strtoupper($data['payment_method'] ?? 'CASH');
    $issuerName = $data['issuer_name'] ?? 'Authorized Campaigner';
    $venue = !empty($data['venue']) ? $data['venue'] : 'GCE Karad Campus';
    $minTeam = (int)($data['min_team'] ?? 1);
    $maxTeam = (int)($data['max_team'] ?? 1);
    $teamSize = (int)($data['team_size'] ?? 1);
    $teammates = trim((string)($data['teammates'] ?? ''));
    $feeModel = $data['fee_model'] ?? 'per_team';
    $baseFee = (float)($data['base_fee'] ?? 0);
    $participation = formatParticipationType($minTeam, $maxTeam, $teamSize, $feeModel, $baseFee);
    $dateTime = $data['date_time'] ?? 'March 19–21, 2027 • 09:30 AM IST onwards';

    $msg = "*AAVISHKAR'27 — GOVERNMENT COLLEGE OF ENGINEERING, KARAD*\n"
         . "National Level Technical Symposium • Apex Edition\n\n"
         . "Hello *" . $participantName . "*,\n"
         . "🎉 Greetings from Government College of Engineering, Karad! Welcome to Aavishkar'27.\n\n"
         . "Your official registration for *" . $eventName . "* has been confirmed and registered in the symposium ledger!\n\n"
         . "━━━━━━━━━━━━━━━━━━━━━\n"
         . "📋 *REGISTRATION & EVENT DETAILS:*\n"
         . "• *Event Name:* " . $eventName . "\n"
         . "• *Track / Category:* " . $eventCategory . "\n"
         . "• *Registration ID:* " . $regId . "\n"
         . "• *Official Receipt No:* " . $receiptNo . "\n"
         . "• *Participation Format:* " . $participation . "\n";

    if (!empty($teammates)) {
        $msg .= "• *Teammates:* " . $teammates . "\n";
    }

    $msg .= "• *Event Location / Dept:* " . $venue . "\n"
         . "• *Date & Time:* " . $dateTime . "\n"
         . "• *Fee Paid:* " . $amount . " (" . $paymentMethod . ")\n"
         . "• *Issued by:* " . $issuerName . " (Authorized Campaigner)\n\n"
         . "━━━━━━━━━━━━━━━━━━━━━\n"
         . "📄 *OFFICIAL STAMPED RECEIPT VOUCHER (PDF):*\n"
         . "Your official cryptographically stamped receipt voucher is attached with this message as a secure PDF document. Save this PDF on your device for symposium day entry.\n\n"
         . "📍 *COLLEGE CAMPUS VENUE:*\n"
         . "Government College of Engineering, Karad\n"
         . "Vidyanagar, Karad, Maharashtra - 415124\n\n"
         . "━━━━━━━━━━━━━━━━━━━━━\n"
         . "⚠️ *IMPORTANT INSTRUCTIONS FOR PARTICIPANT:*\n"
         . "1. Please keep your attached PDF receipt voucher handy on your phone or carry a printout.\n"
         . "2. Report directly to the *" . $venue . "* desk on symposium day.\n"
         . "3. Carry a valid College Photo Identity Card.\n\n"
         . "📸 *Instagram Updates:* @aavishkar.gcek\n"
         . "🌐 *Official Portal:* aavishkar27.vercel.app\n\n"
         . "Warm regards,\n"
         . "*Organizing Secretariat • Aavishkar'27*\n"
         . "Government College of Engineering, Karad\n"
         . "(Autonomous Institute of Govt. of Maharashtra | Estd. 1960)";

    return $msg;
}

/**
 * Build rich official WhatsApp message for multiple events registered together
 * Formatted with ZERO bare links to completely prevent unwanted website/maps/social preview cards!
 */
function buildMasterWhatsAppMessage(array $submission, array $receipts, string $issuerName, string $hostUrl): string {
    $participantName = $submission['full_name'] ?? 'Participant';
    $institution = $submission['institution'] ?? 'Institute';
    $cleanPhone = preg_replace('/[^0-9]/', '', (string)$submission['mobile']);
    if (strlen($cleanPhone) > 10) $cleanPhone = substr($cleanPhone, -10);

    $lines = [
        "*AAVISHKAR'27 — GOVERNMENT COLLEGE OF ENGINEERING, KARAD*",
        "National Level Technical Symposium • Apex Edition",
        "",
        "Hello *" . $participantName . "*,",
        "🎉 Greetings from Government College of Engineering, Karad! Welcome to Aavishkar'27.",
        "Your registrations for Aavishkar'27 have been successfully recorded and confirmed!",
        "",
        "🏛️ *Institution:* " . $institution,
        "💰 *Total Fee Paid:* " . formatCurrency((float)($submission['total_fee'] ?? 0)) . " (" . strtoupper($submission['payment_method'] ?? 'CASH') . ")",
        "👤 *Issued by:* " . $issuerName . " (Authorized Campaigner)",
        "📅 *Symposium Dates:* March 19–21, 2027 • 09:30 AM IST onwards",
        "",
        "━━━━━━━━━━━━━━━━━━━━━",
        "📋 *OFFICIAL EVENT RECEIPT VOUCHERS (" . count($receipts) . " EVENTS):*"
    ];

    foreach ($receipts as $idx => $r) {
        $firstItem = $r['items'][0] ?? null;
        $evName = $firstItem['event_name'] ?? 'Symposium Challenge';
        $evCategory = $firstItem['event_category'] ?? 'Technical Arena';
        $regId = $firstItem['registration_code'] ?? ('REG-' . $r['receipt_number']);
        $venue = !empty($firstItem['venue']) ? $firstItem['venue'] : 'Campus Arena';
        $minT = (int)($firstItem['min_team'] ?? $r['min_team'] ?? 1);
        $maxT = (int)($firstItem['max_team'] ?? $r['max_team'] ?? 1);
        $teamSize = (int)($firstItem['team_size'] ?? $r['team_size'] ?? 1);
        $teammates = trim((string)($firstItem['teammate_names'] ?? $r['teammate_names'] ?? $r['teammates'] ?? ''));
        $feeModel = $firstItem['fee_model'] ?? $r['fee_model'] ?? 'per_team';
        $baseFee = (float)($firstItem['base_fee'] ?? $r['base_fee'] ?? 0);
        $participation = formatParticipationType($minT, $maxT, $teamSize, $feeModel, $baseFee);

        $lines[] = "";
        $lines[] = ($idx + 1) . ". *" . $evName . "* (" . $evCategory . ")";
        $lines[] = "   🆔 *Reg ID:* " . $regId;
        $lines[] = "   🧾 *Receipt No:* " . $r['receipt_number'];
        $lines[] = "   👥 *Format:* " . $participation;
        if (!empty($teammates)) {
            $lines[] = "   🤝 *Teammates:* " . $teammates;
        }
        $lines[] = "   📍 *Location / Dept:* " . $venue;
        $lines[] = "   💰 *Fee:* " . formatCurrency((float)$r['total_amount']);
        $lines[] = "   📄 *Official Voucher:* Attached as Secure PDF Document";
    }

    $lines[] = "";
    $lines[] = "━━━━━━━━━━━━━━━━━━━━━";
    $lines[] = "📍 *COLLEGE CAMPUS VENUE:*";
    $lines[] = "Government College of Engineering, Karad";
    $lines[] = "Vidyanagar, Karad, Maharashtra - 415124";
    $lines[] = "";
    $lines[] = "━━━━━━━━━━━━━━━━━━━━━";
    $lines[] = "⚠️ *IMPORTANT INSTRUCTIONS:*";
    $lines[] = "1. Please keep your attached PDF receipt vouchers handy on your phone or carry physical printouts.";
    $lines[] = "2. Present these vouchers at the respective event department desks on the symposium days.";
    $lines[] = "3. Carry a valid College Photo Identity Card.";
    $lines[] = "";
    $lines[] = "📸 *Instagram Updates:* @aavishkar.gcek";
    $lines[] = "🌐 *Official Portal:* aavishkar27.vercel.app";
    $lines[] = "";
    $lines[] = "We look forward to having you on campus! Best of luck!";
    $lines[] = "";
    $lines[] = "Warm regards,";
    $lines[] = "*Organizing Secretariat • Aavishkar'27*";
    $lines[] = "Government College of Engineering, Karad";
    $lines[] = "(Autonomous Institute of Govt. of Maharashtra | Estd. 1960)";

    return implode("\n", $lines);
}
