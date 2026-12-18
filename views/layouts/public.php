<?php
$pageTitle = $title ?? "Aavishkar'27 Campaigning Portal — GCE Karad";
$metaDesc = $metaDescription ?? "Official Aavishkar'27 Campaigning & Institutional Registration Portal for Government College of Engineering, Karad. Register across 15 technical & non-technical challenges or verify official receipts.";
$ogImage = full_url('assets/images/og-preview.jpg');
$ogUrl = full_url(ltrim(parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/', '/'));
?>
<!DOCTYPE html>
<html class="dark" lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= e($pageTitle) ?></title>
  <meta name="description" content="<?= e($metaDesc) ?>">
  <meta name="theme-color" content="#08090C">

  <!-- Favicons & App Icons -->
  <link rel="icon" type="image/x-icon" href="<?= url('favicon.ico') ?>">
  <link rel="icon" type="image/png" sizes="32x32" href="<?= asset('images/favicon-32x32.png') ?>">
  <link rel="icon" type="image/png" sizes="16x16" href="<?= asset('images/favicon-16x16.png') ?>">
  <link rel="icon" type="image/png" sizes="512x512" href="<?= asset('images/favicon-512x512.png') ?>">
  <link rel="apple-touch-icon" sizes="180x180" href="<?= asset('images/apple-touch-icon.png') ?>">
  <link rel="manifest" href="<?= asset('site.webmanifest') ?>">

  <!-- Open Graph / WhatsApp / LinkedIn / Social Share Preview -->
  <meta property="og:type" content="website">
  <meta property="og:site_name" content="Aavishkar'27 — GCE Karad">
  <meta property="og:title" content="<?= e($pageTitle) ?>">
  <meta property="og:description" content="<?= e($metaDesc) ?>">
  <meta property="og:url" content="<?= e($ogUrl) ?>">
  <meta property="og:image" content="<?= e($ogImage) ?>">
  <meta property="og:image:secure_url" content="<?= e($ogImage) ?>">
  <meta property="og:image:type" content="image/jpeg">
  <meta property="og:image:width" content="1200">
  <meta property="og:image:height" content="630">
  <meta property="og:image:alt" content="Aavishkar'27 — Official Campaigning & Registration Portal, Government College of Engineering, Karad">

  <!-- Twitter / X Preview Card -->
  <meta name="twitter:card" content="summary_large_image">
  <meta name="twitter:title" content="<?= e($pageTitle) ?>">
  <meta name="twitter:description" content="<?= e($metaDesc) ?>">
  <meta name="twitter:image" content="<?= e($ogImage) ?>">
  <meta name="twitter:image:alt" content="Aavishkar'27 — Official Campaigning & Registration Portal, GCE Karad">
  
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&family=Poppins:wght@500;600;700;800&display=swap" rel="stylesheet">
  <link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:opsz,wght,FILL,GRAD@20..48,100..700,0..1,-50..200" rel="stylesheet">
  
  <!-- Tailwind CSS with Official Vercel Palette -->
  <script src="https://cdn.tailwindcss.com?plugins=forms,container-queries"></script>
  <script id="tailwind-config">
    tailwind.config = {
      darkMode: "class",
      theme: {
        extend: {
          colors: {
            "surface-dark-base": "#08090C",
            "surface-dark-alt": "#171D29",
            "surface-card": "#171A23",
            "surface-light": "#F5F4F0",
            "accent-gold": "#C6A45B",
            "accent-gold-light": "#E5C884",
            "accent-silver": "#B7BEC8",
            "accent-bronze": "#9B6947",
            "text-on-dark-heading": "#FFFFFF",
            "text-on-dark-body": "#B9BEC9",
            "text-muted": "#7E8594",
            "border-dark": "#343943"
          },
          fontFamily: {
            headline: ["Poppins", "sans-serif"],
            body: ["Inter", "sans-serif"]
          }
        }
      }
    };
  </script>

  <link rel="stylesheet" href="<?= asset('css/main.css') ?>">

  <style>
    /* Invisible Scrollbars across all browsers */
    html, body, *, *::before, *::after {
      scrollbar-width: none !important;
      -ms-overflow-style: none !important;
    }
    ::-webkit-scrollbar {
      display: none !important;
      width: 0px !important;
      height: 0px !important;
      background: transparent !important;
    }

    .tech-grid-bg {
      background-image: 
        radial-gradient(rgba(198, 164, 91, 0.08) 1px, transparent 1px),
        linear-gradient(to bottom, rgba(8, 9, 12, 0.6), rgba(8, 9, 12, 0.98));
      background-size: 24px 24px, 100% 100%;
    }

    /* Universal Form Control Dark Architecture (Overrides Tailwind Forms Plugin defaults) */
    input[type='text'],
    input[type='email'],
    input[type='password'],
    input[type='number'],
    input[type='tel'],
    input[type='search'],
    input[type='url'],
    input[type='date'],
    input[type='time'],
    input[type='datetime-local'],
    textarea,
    select,
    .form-control {
      background-color: #171D29 !important;
      color: #FFFFFF !important;
      border: 1px solid #343943 !important;
      border-radius: 5px !important;
      padding: 0.65rem 0.9rem !important;
      font-size: 0.9rem !important;
      font-family: 'Poppins', sans-serif !important;
      box-shadow: none !important;
      outline: none !important;
      transition: border-color 0.15s ease-in-out, box-shadow 0.15s ease-in-out, background-color 0.15s ease-in-out !important;
    }

    input[type='text']:focus,
    input[type='email']:focus,
    input[type='password']:focus,
    input[type='number']:focus,
    input[type='tel']:focus,
    input[type='search']:focus,
    input[type='url']:focus,
    input[type='date']:focus,
    input[type='time']:focus,
    input[type='datetime-local']:focus,
    textarea:focus,
    select:focus,
    .form-control:focus {
      background-color: #0E1015 !important;
      border-color: #C6A45B !important;
      box-shadow: 0 0 0 1px #C6A45B !important;
      color: #FFFFFF !important;
      outline: none !important;
    }

    input::placeholder,
    textarea::placeholder,
    .form-control::placeholder {
      color: #7E8594 !important;
      opacity: 1 !important;
    }

    select, select.form-control {
      cursor: pointer !important;
      background-image: url("data:image/svg+xml,%3csvg xmlns='http://www.w3.org/2000/svg' fill='none' viewBox='0 0 20 20'%3e%3cpath stroke='%23C6A45B' stroke-linecap='round' stroke-linejoin='round' stroke-width='1.5' d='M6 8l4 4 4-4'/%3e%3c/svg%3e") !important;
      background-position: right 0.75rem center !important;
      background-repeat: no-repeat !important;
      background-size: 1.25em 1.25em !important;
      padding-right: 2.25rem !important;
      -webkit-appearance: none !important;
      -moz-appearance: none !important;
      appearance: none !important;
    }

    select option,
    select.form-control option {
      background-color: #171D29 !important;
      color: #FFFFFF !important;
      padding: 0.5rem !important;
    }

    input:-webkit-autofill,
    input:-webkit-autofill:hover, 
    input:-webkit-autofill:focus, 
    input:-webkit-autofill:active {
      -webkit-box-shadow: 0 0 0 40px #171D29 inset !important;
      -webkit-text-fill-color: #FFFFFF !important;
      caret-color: #FFFFFF !important;
      transition: background-color 5000s ease-in-out 0s !important;
    }

    /* Mobile First: prevent iOS Safari input auto-zoom by enforcing 16px font-size */
    @media (max-width: 640px) {
      input[type='text'],
      input[type='email'],
      input[type='password'],
      input[type='number'],
      input[type='tel'],
      input[type='search'],
      input[type='url'],
      input[type='date'],
      input[type='time'],
      input[type='datetime-local'],
      textarea,
      select,
      .form-control {
        font-size: 16px !important;
      }
    }
  </style>
</head>
<body class="bg-surface-dark-base text-text-on-dark-body min-h-screen flex flex-col antialiased selection:bg-accent-gold selection:text-surface-dark-base tech-grid-bg">

  <!-- GLOBAL FIXED HEADER (Exact replica of aavishkar27.vercel.app header) -->
  <header class="fixed top-0 w-full z-50 bg-[#08090C]/90 backdrop-blur-xl border-b border-border-dark/80">
    <div class="max-w-7xl mx-auto h-16 px-4 sm:px-6 flex items-center justify-between">
      <a href="<?= url() ?>" class="flex items-center gap-3 min-w-0 group">
        <img alt="Aavishkar Logo" class="h-9 w-auto object-contain transition-transform group-hover:scale-105" src="<?= asset('images/aavishkar_logo.png') ?>">
        <div class="flex flex-col">
          <span class="font-headline font-bold text-base text-text-on-dark-heading tracking-tight leading-none">Aavishkar'27</span>
          <span class="text-[10px] text-accent-gold font-medium uppercase tracking-wider leading-none mt-1">GCE Karad • Apex Edition</span>
        </div>
      </a>

      <!-- Desktop Header Navigation -->
      <nav class="hidden md:flex items-center gap-2">
        <a href="<?= url() ?>" class="px-3.5 py-1.5 rounded text-sm font-headline font-semibold text-accent-gold bg-surface-dark-alt border border-accent-gold/40 transition-colors">Portal Home</a>
        <a href="<?= url('verify-receipt') ?>" class="px-3.5 py-1.5 rounded text-sm font-headline font-medium text-text-on-dark-heading hover:text-accent-gold hover:bg-surface-card transition-colors flex items-center gap-1.5">
          <span class="material-symbols-outlined text-[18px]">verified</span>
          <span>Verify Receipt</span>
        </a>
        <a href="<?= url('login') ?>" class="ml-2 px-4 py-1.5 rounded text-sm font-headline font-bold bg-accent-gold text-surface-dark-base hover:bg-accent-gold-light transition-colors flex items-center gap-1.5">
          <span class="material-symbols-outlined text-[18px]">lock</span>
          <span>Staff Login</span>
        </a>
      </nav>

      <!-- Mobile Top Controls -->
      <div class="flex items-center gap-2 md:hidden">
        <a href="<?= url('verify-receipt') ?>" class="px-2.5 py-1 text-xs font-semibold rounded bg-surface-dark-alt text-text-on-dark-heading border border-border-dark">Verify</a>
        <a href="<?= url('login') ?>" class="px-3 py-1 text-xs font-bold rounded bg-accent-gold text-surface-dark-base">Staff Login</a>
      </div>
    </div>
  </header>

  <!-- Flash Messages & Main Container -->
  <main class="flex-1 pt-24 pb-16 px-4 sm:px-6 max-w-7xl mx-auto w-full">
    <?php foreach (get_flash() as $flash): ?>
      <div class="mb-6 p-4 rounded border <?= $flash['type'] === 'success' ? 'bg-emerald-950/40 border-emerald-500/40 text-emerald-200' : ($flash['type'] === 'danger' ? 'bg-rose-950/40 border-rose-500/40 text-rose-200' : 'bg-amber-950/40 border-amber-500/40 text-amber-200') ?> flex items-center gap-3">
        <span class="material-symbols-outlined text-[20px]"><?= $flash['type'] === 'success' ? 'check_circle' : 'info' ?></span>
        <div><?= $flash['message'] ?></div>
      </div>
    <?php endforeach; ?>

    <?= $content ?>
  </main>

  <!-- Institutional Global Footer (Exact replica of aavishkar27.vercel.app footer) -->
  <footer class="w-full bg-surface-dark-alt px-5 py-10 border-t border-border-dark">
    <div class="max-w-7xl mx-auto flex flex-col md:flex-row justify-between items-start gap-8">
      <div class="flex flex-col gap-3 max-w-sm">
        <div class="flex items-center gap-2.5">
          <img alt="Aavishkar Logo" class="h-8 w-auto object-contain" src="<?= asset('images/aavishkar_logo.png') ?>">
          <span class="font-headline font-bold text-lg text-text-on-dark-heading">Aavishkar'27</span>
        </div>
        <p class="text-xs text-text-muted leading-relaxed">
          Government College of Engineering, Karad (Autonomous Institute of Government of Maharashtra, Established 1960). Vidyanagar, Karad, Maharashtra — 415124.
        </p>
        <span class="text-[11px] font-mono text-accent-gold">Apex National Technical Confluence</span>
      </div>

      <div class="grid grid-cols-2 sm:grid-cols-3 gap-6 sm:gap-10 text-xs">
        <div class="flex flex-col gap-2">
          <span class="font-headline font-bold text-text-on-dark-heading uppercase tracking-wider">Tracks</span>
          <span class="text-text-muted">Aakriti (Technical)</span>
          <span class="text-text-muted">Aarohan (Non-Technical)</span>
          <span class="text-text-muted">Aavinya (Open Events)</span>
        </div>
        <div class="flex flex-col gap-2">
          <span class="font-headline font-bold text-text-on-dark-heading uppercase tracking-wider">Campaign Desk</span>
          <a class="text-text-muted hover:text-accent-gold transition-colors" href="<?= url('verify-receipt') ?>">Verify Receipt</a>
          <a class="text-text-muted hover:text-accent-gold transition-colors" href="<?= url('Aavishkar\'26 Rulebook.pdf') ?>" target="_blank">Download Rulebook</a>
          <a class="text-text-muted hover:text-accent-gold transition-colors" href="<?= url('login') ?>">Staff Access</a>
        </div>
        <div class="flex flex-col gap-2">
          <span class="font-headline font-bold text-text-on-dark-heading uppercase tracking-wider">Institutional</span>
          <span class="text-text-muted">GCEK Karad</span>
          <span class="text-text-muted">Autonomous Institute</span>
          <span class="text-text-muted">Estd. 1960</span>
        </div>
      </div>
    </div>

    <div class="max-w-7xl mx-auto mt-8 pt-4 border-t border-border-dark flex flex-col sm:flex-row items-center justify-between text-xs text-text-muted gap-2">
      <p>© 2026–2027 Aavishkar Secretariat, GCE Karad. All rights reserved.</p>
      <p class="font-mono text-[11px] text-accent-gold">Official Campaigning & Registration Operations Portal</p>
    </div>
  </footer>

  <script src="<?= asset('js/app.js') ?>"></script>
</body>
</html>
