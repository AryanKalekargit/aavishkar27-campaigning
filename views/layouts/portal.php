<?php
use App\Core\Auth;
$currentUser = Auth::user();
$role = $currentUser['role'] ?? 'guest';
$currentUri = $_SERVER['REQUEST_URI'] ?? '';
?>
<!DOCTYPE html>
<html class="dark" lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= e($title ?? "Aavishkar'27 Portal") ?> — GCE Karad</title>
  <meta name="description" content="Official Aavishkar'27 Campaigning & Institutional Registration Portal — Government College of Engineering, Karad.">
  <meta name="theme-color" content="#08090C">

  <!-- Favicons & App Icons -->
  <link rel="icon" type="image/x-icon" href="<?= url('favicon.ico') ?>">
  <link rel="icon" type="image/png" sizes="32x32" href="<?= asset('images/favicon-32x32.png') ?>">
  <link rel="icon" type="image/png" sizes="16x16" href="<?= asset('images/favicon-16x16.png') ?>">
  <link rel="icon" type="image/png" sizes="512x512" href="<?= asset('images/favicon-512x512.png') ?>">
  <link rel="apple-touch-icon" sizes="180x180" href="<?= asset('images/apple-touch-icon.png') ?>">
  <link rel="manifest" href="<?= asset('site.webmanifest') ?>">

  <!-- Open Graph / Social Share Preview -->
  <meta property="og:type" content="website">
  <meta property="og:site_name" content="Aavishkar'27 — GCE Karad">
  <meta property="og:title" content="<?= e(($title ?? "Aavishkar'27 Portal") . " — GCE Karad") ?>">
  <meta property="og:description" content="Official Aavishkar'27 Campaigning & Institutional Registration Portal — Government College of Engineering, Karad.">
  <meta property="og:image" content="<?= e(full_url('assets/images/og-preview.jpg')) ?>">
  <meta property="og:image:width" content="1200">
  <meta property="og:image:height" content="630">
  <meta name="twitter:card" content="summary_large_image">
  <meta name="twitter:image" content="<?= e(full_url('assets/images/og-preview.jpg')) ?>">

  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&family=League+Spartan:wght@700;800;900&family=Poppins:wght@500;600;700;800&display=swap" rel="stylesheet" crossorigin="anonymous">
  <link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:opsz,wght,FILL,GRAD@20..48,100..700,0..1,-50..200" rel="stylesheet" crossorigin="anonymous">
  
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

  <script>
    window.AAV_BASE_URL = '<?= url() ?>';
  </script>
</head>
<body class="bg-surface-dark-base text-text-on-dark-body min-h-screen flex antialiased selection:bg-accent-gold selection:text-surface-dark-base tech-grid-bg">

  <!-- Desktop Fixed Sidebar -->
  <aside class="hidden lg:flex flex-col w-64 bg-[#121316] border-r border-border-dark fixed inset-y-0 left-0 z-40">
    
    <!-- Sidebar Brand Header -->
    <div class="h-16 px-5 border-b border-border-dark flex items-center gap-3">
      <img src="<?= asset('images/aavishkar_logo.png') ?>" alt="Aavishkar Logo" class="h-9 w-auto object-contain">
      <div class="flex flex-col min-w-0">
        <span class="font-headline font-bold text-sm text-text-on-dark-heading tracking-tight leading-tight">Aavishkar'27</span>
        <span class="text-[10px] text-accent-gold font-medium uppercase tracking-wider">Ops Portal</span>
      </div>
    </div>

    <!-- User Role Badge -->
    <div class="px-5 py-3 bg-surface-dark-alt/50 border-b border-border-dark flex items-center justify-between">
      <div class="flex items-center gap-2 min-w-0">
        <span class="w-2 h-2 flex-shrink-0 rounded-full <?= $role === 'admin' ? 'bg-accent-bronze' : ($role === 'handler' ? 'bg-accent-silver' : 'bg-accent-gold') ?>"></span>
        <span class="text-xs font-headline font-bold uppercase tracking-wider text-text-on-dark-heading truncate">
          <?= e($currentUser['role_name'] ?? ucfirst((string)$role)) ?>
        </span>
      </div>
      <span class="text-[10px] font-mono text-text-muted">GCEK Karad</span>
    </div>

    <!-- Navigation Items -->
    <nav class="flex-1 px-3 py-4 space-y-1 overflow-y-auto">
      <?php if ($role === 'campaigner'): ?>
        <div class="px-3 py-1.5 text-[10px] font-headline font-bold text-text-muted uppercase tracking-wider">Campaign Desk</div>
        
        <a href="<?= url('campaigner/dashboard') ?>" class="flex items-center gap-3 px-3 py-2 rounded text-xs font-headline font-medium <?= strpos($currentUri, 'campaigner/dashboard') !== false ? 'bg-surface-dark-alt text-accent-gold font-bold border-l-2 border-accent-gold' : 'text-text-on-dark-body hover:bg-surface-card hover:text-text-on-dark-heading' ?> transition-colors">
          <span class="material-symbols-outlined text-[18px]">dashboard</span>
          <span>Dashboard</span>
        </a>

        <a href="<?= url('campaigner/registrations/new') ?>" class="flex items-center gap-3 px-3 py-2 rounded text-xs font-headline font-bold bg-accent-gold/10 text-accent-gold border border-accent-gold/30 hover:bg-accent-gold hover:text-surface-dark-base transition-all my-1.5">
          <span class="material-symbols-outlined text-[18px]">person_add</span>
          <span>+ New Registration</span>
        </a>

        <a href="<?= url('campaigner/registrations') ?>" class="flex items-center gap-3 px-3 py-2 rounded text-xs font-headline font-medium <?= strpos($currentUri, 'campaigner/registrations') !== false && strpos($currentUri, 'new') === false ? 'bg-surface-dark-alt text-accent-gold font-bold border-l-2 border-accent-gold' : 'text-text-on-dark-body hover:bg-surface-card hover:text-text-on-dark-heading' ?> transition-colors">
          <span class="material-symbols-outlined text-[18px]">format_list_bulleted</span>
          <span>Registrations Log</span>
        </a>

        <a href="<?= url('campaigner/receipts') ?>" class="flex items-center gap-3 px-3 py-2 rounded text-xs font-headline font-medium <?= strpos($currentUri, 'campaigner/receipts') !== false ? 'bg-surface-dark-alt text-accent-gold font-bold border-l-2 border-accent-gold' : 'text-text-on-dark-body hover:bg-surface-card hover:text-text-on-dark-heading' ?> transition-colors">
          <span class="material-symbols-outlined text-[18px]">receipt_long</span>
          <span>Issued Receipts</span>
        </a>

        <a href="<?= url('campaigner/participants') ?>" class="flex items-center gap-3 px-3 py-2 rounded text-xs font-headline font-medium <?= strpos($currentUri, 'campaigner/participants') !== false ? 'bg-surface-dark-alt text-accent-gold font-bold border-l-2 border-accent-gold' : 'text-text-on-dark-body hover:bg-surface-card hover:text-text-on-dark-heading' ?> transition-colors">
          <span class="material-symbols-outlined text-[18px]">badge</span>
          <span>Search Directory</span>
        </a>

        <a href="<?= url('campaigner/profile') ?>" class="flex items-center gap-3 px-3 py-2 rounded text-xs font-headline font-medium <?= strpos($currentUri, 'campaigner/profile') !== false ? 'bg-surface-dark-alt text-accent-gold font-bold border-l-2 border-accent-gold' : 'text-text-on-dark-body hover:bg-surface-card hover:text-text-on-dark-heading' ?> transition-colors">
          <span class="material-symbols-outlined text-[18px]">account_circle</span>
          <span>My Profile</span>
        </a>
      <?php endif; ?>

      <?php if ($role === 'handler'): ?>
        <div class="px-3 py-1.5 text-[10px] font-headline font-bold text-text-muted uppercase tracking-wider">Event Operations</div>

        <a href="<?= url('handler/dashboard') ?>" class="flex items-center gap-3 px-3 py-2 rounded text-xs font-headline font-medium <?= strpos($currentUri, 'handler/dashboard') !== false ? 'bg-surface-dark-alt text-accent-silver font-bold border-l-2 border-accent-silver' : 'text-text-on-dark-body hover:bg-surface-card hover:text-text-on-dark-heading' ?> transition-colors">
          <span class="material-symbols-outlined text-[18px]">dashboard</span>
          <span>Dashboard</span>
        </a>

        <a href="<?= url('handler/pending') ?>" class="flex items-center gap-3 px-3 py-2 rounded text-xs font-headline font-bold bg-accent-silver/10 text-accent-silver border border-accent-silver/30 hover:bg-accent-silver hover:text-surface-dark-base transition-all my-1.5">
          <span class="material-symbols-outlined text-[18px]">pending_actions</span>
          <span>Review Queue</span>
        </a>

        <a href="<?= url('handler/participants') ?>" class="flex items-center gap-3 px-3 py-2 rounded text-xs font-headline font-medium <?= strpos($currentUri, 'handler/participants') !== false ? 'bg-surface-dark-alt text-accent-silver font-bold border-l-2 border-accent-silver' : 'text-text-on-dark-body hover:bg-surface-card hover:text-text-on-dark-heading' ?> transition-colors">
          <span class="material-symbols-outlined text-[18px]">how_to_reg</span>
          <span>Approved Register</span>
        </a>

        <a href="<?= url('handler/receipts') ?>" class="flex items-center gap-3 px-3 py-2 rounded text-xs font-headline font-medium <?= strpos($currentUri, 'handler/receipts') !== false ? 'bg-surface-dark-alt text-accent-silver font-bold border-l-2 border-accent-silver' : 'text-text-on-dark-body hover:bg-surface-card hover:text-text-on-dark-heading' ?> transition-colors">
          <span class="material-symbols-outlined text-[18px]">receipt</span>
          <span>Receipts Ledger</span>
        </a>

        <a href="<?= url('handler/audit') ?>" class="flex items-center gap-3 px-3 py-2 rounded text-xs font-headline font-medium <?= strpos($currentUri, 'handler/audit') !== false ? 'bg-surface-dark-alt text-accent-silver font-bold border-l-2 border-accent-silver' : 'text-text-on-dark-body hover:bg-surface-card hover:text-text-on-dark-heading' ?> transition-colors">
          <span class="material-symbols-outlined text-[18px]">history</span>
          <span>Audit Log</span>
        </a>
      <?php endif; ?>

      <?php if ($role === 'admin'): ?>
        <div class="px-3 py-1.5 text-[10px] font-headline font-bold text-text-muted uppercase tracking-wider">Master Governance</div>

        <a href="<?= url('admin/dashboard') ?>" class="flex items-center gap-3 px-3 py-2 rounded text-xs font-headline font-medium <?= strpos($currentUri, 'admin/dashboard') !== false ? 'bg-surface-dark-alt text-accent-gold font-bold border-l-2 border-accent-gold' : 'text-text-on-dark-body hover:bg-surface-card hover:text-text-on-dark-heading' ?> transition-colors">
          <span class="material-symbols-outlined text-[18px]">dashboard</span>
          <span>Dashboard</span>
        </a>

        <a href="<?= url('admin/events') ?>" class="flex items-center gap-3 px-3 py-2 rounded text-xs font-headline font-medium <?= strpos($currentUri, 'admin/events') !== false ? 'bg-surface-dark-alt text-accent-gold font-bold border-l-2 border-accent-gold' : 'text-text-on-dark-body hover:bg-surface-card hover:text-text-on-dark-heading' ?> transition-colors">
          <span class="material-symbols-outlined text-[18px]">category</span>
          <span>Events Control</span>
        </a>

        <a href="<?= url('admin/fees') ?>" class="flex items-center gap-3 px-3 py-2 rounded text-xs font-headline font-medium <?= strpos($currentUri, 'admin/fees') !== false ? 'bg-surface-dark-alt text-accent-gold font-bold border-l-2 border-accent-gold' : 'text-text-on-dark-body hover:bg-surface-card hover:text-text-on-dark-heading' ?> transition-colors">
          <span class="material-symbols-outlined text-[18px]">payments</span>
          <span>Fee Configuration</span>
        </a>

        <a href="<?= url('admin/registrations') ?>" class="flex items-center gap-3 px-3 py-2 rounded text-xs font-headline font-medium <?= strpos($currentUri, 'admin/registrations') !== false ? 'bg-surface-dark-alt text-accent-gold font-bold border-l-2 border-accent-gold' : 'text-text-on-dark-body hover:bg-surface-card hover:text-text-on-dark-heading' ?> transition-colors">
          <span class="material-symbols-outlined text-[18px]">group</span>
          <span>Master Register</span>
        </a>

        <a href="<?= url('admin/payments') ?>" class="flex items-center gap-3 px-3 py-2 rounded text-xs font-headline font-medium <?= strpos($currentUri, 'admin/payments') !== false ? 'bg-surface-dark-alt text-accent-gold font-bold border-l-2 border-accent-gold' : 'text-text-on-dark-body hover:bg-surface-card hover:text-text-on-dark-heading' ?> transition-colors">
          <span class="material-symbols-outlined text-[18px]">account_balance_wallet</span>
          <span>Payments Ledger</span>
        </a>

        <a href="<?= url('admin/receipts') ?>" class="flex items-center gap-3 px-3 py-2 rounded text-xs font-headline font-medium <?= strpos($currentUri, 'admin/receipts') !== false ? 'bg-surface-dark-alt text-accent-gold font-bold border-l-2 border-accent-gold' : 'text-text-on-dark-body hover:bg-surface-card hover:text-text-on-dark-heading' ?> transition-colors">
          <span class="material-symbols-outlined text-[18px]">receipt_long</span>
          <span>All Receipts</span>
        </a>

        <a href="<?= url('admin/users') ?>" class="flex items-center gap-3 px-3 py-2 rounded text-xs font-headline font-medium <?= (strpos($currentUri, 'admin/users') !== false || strpos($currentUri, 'admin/roles') !== false) ? 'bg-surface-dark-alt text-accent-gold font-bold border-l-2 border-accent-gold' : 'text-text-on-dark-body hover:bg-surface-card hover:text-text-on-dark-heading' ?> transition-colors">
          <span class="material-symbols-outlined text-[18px]">manage_accounts</span>
          <span>Roles &amp; Staff</span>
        </a>

        <a href="<?= url('admin/audit') ?>" class="flex items-center gap-3 px-3 py-2 rounded text-xs font-headline font-medium <?= strpos($currentUri, 'admin/audit') !== false ? 'bg-surface-dark-alt text-accent-gold font-bold border-l-2 border-accent-gold' : 'text-text-on-dark-body hover:bg-surface-card hover:text-text-on-dark-heading' ?> transition-colors">
          <span class="material-symbols-outlined text-[18px]">security</span>
          <span>Audit Trail</span>
        </a>

        <a href="<?= url('admin/settings') ?>" class="flex items-center gap-3 px-3 py-2 rounded text-xs font-headline font-medium <?= strpos($currentUri, 'admin/settings') !== false ? 'bg-surface-dark-alt text-accent-gold font-bold border-l-2 border-accent-gold' : 'text-text-on-dark-body hover:bg-surface-card hover:text-text-on-dark-heading' ?> transition-colors">
          <span class="material-symbols-outlined text-[18px]">settings</span>
          <span>System Settings</span>
        </a>
      <?php endif; ?>
    </nav>

    <!-- Sidebar User Footer -->
    <div class="p-4 border-t border-border-dark bg-[#0E0F12] flex items-center justify-between">
      <div class="flex items-center gap-2.5 min-w-0">
        <div class="w-8 h-8 rounded bg-surface-dark-alt border border-border-dark flex items-center justify-center font-headline font-bold text-xs text-accent-gold">
          <?= strtoupper(substr($currentUser['name'] ?? 'U', 0, 1)) ?>
        </div>
        <div class="flex flex-col min-w-0">
          <span class="text-xs font-headline font-bold text-text-on-dark-heading truncate">
            <?= e($currentUser['name'] ?? 'Staff') ?>
          </span>
          <span class="text-[10px] text-text-muted truncate">
            @<?= e($currentUser['username'] ?? 'user') ?>
          </span>
        </div>
      </div>
      <a href="<?= url('logout') ?>" class="text-text-muted hover:text-rose-400 transition-colors p-1" title="Sign Out">
        <span class="material-symbols-outlined text-[18px]">logout</span>
      </a>
    </div>
  </aside>

  <!-- Main Content Workspace Wrapper -->
  <div class="flex-1 flex flex-col min-w-0 lg:pl-64">
    
    <!-- Top Bar -->
    <header class="h-16 bg-[#08090C]/90 backdrop-blur-md border-b border-border-dark sticky top-0 z-30 px-4 sm:px-6 flex items-center justify-between">
      <div class="flex items-center gap-3">
        <!-- Mobile Drawer Toggle -->
        <button type="button" onclick="document.getElementById('mobile-portal-sidebar').classList.toggle('hidden')" class="lg:hidden p-2 text-text-on-dark-body hover:text-accent-gold">
          <span class="material-symbols-outlined text-[24px]">menu</span>
        </button>

        <div>
          <h1 class="font-headline font-bold text-base sm:text-lg text-text-on-dark-heading leading-tight">
            <?= e($title ?? "Aavishkar'27 Portal") ?>
          </h1>
          <div class="text-[10px] font-mono text-accent-gold uppercase tracking-wider hidden sm:block">
            Government College of Engineering, Karad • Operational Desk
          </div>
        </div>
      </div>

      <!-- Top Right Controls -->
      <div class="flex items-center gap-2 sm:gap-3">
        <a href="<?= url() ?>" target="_blank" class="px-3 py-1.5 rounded text-xs font-headline font-medium text-text-on-dark-body hover:text-accent-gold hover:bg-surface-card border border-border-dark transition-colors hidden sm:inline-flex items-center gap-1.5">
          <span class="material-symbols-outlined text-[16px]">open_in_new</span>
          <span>Public Showcase</span>
        </a>

        <div class="h-6 w-px bg-border-dark hidden sm:block"></div>

        <div class="flex items-center gap-2">
          <span class="px-2.5 py-1 rounded bg-accent-gold/15 text-accent-gold text-[10px] font-bold uppercase tracking-wider border border-accent-gold/30">
            <?= strtoupper($role) ?>
          </span>
          <a href="<?= url('logout') ?>" class="p-1.5 rounded hover:bg-surface-card text-text-muted hover:text-rose-400 transition-colors" title="Logout">
            <span class="material-symbols-outlined text-[20px]">logout</span>
          </a>
        </div>
      </div>
    </header>

    <!-- Mobile Drawer Sidebar (Hidden by default) -->
    <div id="mobile-portal-sidebar" class="hidden lg:hidden fixed inset-0 z-50 bg-black/80 backdrop-blur-sm" onclick="this.classList.add('hidden')">
      <div class="w-64 bg-[#121316] h-full flex flex-col p-4 space-y-3" onclick="event.stopPropagation()">
        <div class="flex items-center justify-between pb-3 border-b border-border-dark">
          <div class="flex items-center gap-2">
            <img src="<?= asset('images/aavishkar_logo.png') ?>" alt="Logo" class="h-7 w-auto">
            <span class="font-headline font-bold text-sm text-text-on-dark-heading">Aavishkar'27</span>
          </div>
          <button type="button" onclick="document.getElementById('mobile-portal-sidebar').classList.add('hidden')" class="p-1 text-text-muted hover:text-accent-gold">
            <span class="material-symbols-outlined text-[20px]">close</span>
          </button>
        </div>

        <nav class="flex-1 space-y-1 overflow-y-auto text-xs">
          <?php if ($role === 'campaigner'): ?>
            <a href="<?= url('campaigner/dashboard') ?>" class="block px-3 py-2 rounded hover:bg-surface-card text-text-on-dark-body">Dashboard</a>
            <a href="<?= url('campaigner/registrations/new') ?>" class="block px-3 py-2 rounded bg-accent-gold/10 text-accent-gold font-bold">+ New Registration</a>
            <a href="<?= url('campaigner/registrations') ?>" class="block px-3 py-2 rounded hover:bg-surface-card text-text-on-dark-body">Registrations Log</a>
            <a href="<?= url('campaigner/receipts') ?>" class="block px-3 py-2 rounded hover:bg-surface-card text-text-on-dark-body">Issued Receipts</a>
            <a href="<?= url('campaigner/participants') ?>" class="block px-3 py-2 rounded hover:bg-surface-card text-text-on-dark-body">Search Directory</a>
            <a href="<?= url('campaigner/profile') ?>" class="block px-3 py-2 rounded hover:bg-surface-card text-text-on-dark-body">My Profile</a>
          <?php elseif ($role === 'handler'): ?>
            <a href="<?= url('handler/dashboard') ?>" class="block px-3 py-2 rounded hover:bg-surface-card text-text-on-dark-body">Dashboard</a>
            <a href="<?= url('handler/pending') ?>" class="block px-3 py-2 rounded bg-accent-silver/10 text-accent-silver font-bold">Review Queue</a>
            <a href="<?= url('handler/participants') ?>" class="block px-3 py-2 rounded hover:bg-surface-card text-text-on-dark-body">Approved Register</a>
            <a href="<?= url('handler/receipts') ?>" class="block px-3 py-2 rounded hover:bg-surface-card text-text-on-dark-body">Receipts Ledger</a>
            <a href="<?= url('handler/audit') ?>" class="block px-3 py-2 rounded hover:bg-surface-card text-text-on-dark-body">Audit Log</a>
          <?php elseif ($role === 'admin'): ?>
            <a href="<?= url('admin/dashboard') ?>" class="block px-3 py-2 rounded hover:bg-surface-card text-text-on-dark-body">Dashboard</a>
            <a href="<?= url('admin/events') ?>" class="block px-3 py-2 rounded hover:bg-surface-card text-text-on-dark-body">Events Control</a>
            <a href="<?= url('admin/fees') ?>" class="block px-3 py-2 rounded hover:bg-surface-card text-text-on-dark-body">Fees</a>
            <a href="<?= url('admin/registrations') ?>" class="block px-3 py-2 rounded hover:bg-surface-card text-text-on-dark-body">Master Register</a>
            <a href="<?= url('admin/payments') ?>" class="block px-3 py-2 rounded hover:bg-surface-card text-text-on-dark-body">Payments</a>
            <a href="<?= url('admin/receipts') ?>" class="block px-3 py-2 rounded hover:bg-surface-card text-text-on-dark-body">Receipts</a>
            <a href="<?= url('admin/users') ?>" class="block px-3 py-2 rounded hover:bg-surface-card text-text-on-dark-body">Staff &amp; Roles</a>
            <a href="<?= url('admin/audit') ?>" class="block px-3 py-2 rounded hover:bg-surface-card text-text-on-dark-body">Audit Trail</a>
            <a href="<?= url('admin/settings') ?>" class="block px-3 py-2 rounded hover:bg-surface-card text-text-on-dark-body">Settings</a>
          <?php endif; ?>
          <a href="<?= url('logout') ?>" class="block px-3 py-2 rounded text-rose-400 font-bold mt-4 pt-3 border-t border-border-dark">Logout</a>
        </nav>
      </div>
    </div>

    <!-- Main Content Body -->
    <main class="flex-1 p-3.5 sm:p-6 lg:p-8 max-w-7xl w-full pb-28 lg:pb-12">
      <?php foreach (get_flash() as $flash): ?>
        <div class="mb-6 p-4 rounded border <?= $flash['type'] === 'success' ? 'bg-emerald-950/40 border-emerald-500/40 text-emerald-200' : ($flash['type'] === 'danger' ? 'bg-rose-950/40 border-rose-500/40 text-rose-200' : 'bg-amber-950/40 border-amber-500/40 text-amber-200') ?> flex items-center gap-3">
          <span class="material-symbols-outlined text-[20px]"><?= $flash['type'] === 'success' ? 'check_circle' : 'info' ?></span>
          <div class="text-sm"><?= $flash['message'] ?></div>
        </div>
      <?php endforeach; ?>

      <?= $content ?>
    </main>

    <!-- MOBILE ERGONOMIC THUMB NAVIGATION (Fixed Bottom for Mobile-First Operations) -->
    <nav class="lg:hidden fixed bottom-0 inset-x-0 z-40 bg-[#0E1015]/95 backdrop-blur-lg border-t border-border-dark px-2 py-1.5 flex items-center justify-around shadow-2xl" style="padding-bottom: max(0.5rem, env(safe-area-inset-bottom));">
      <?php if ($role === 'campaigner'): ?>
        <!-- 1. Overview -->
        <a href="<?= url('campaigner/dashboard') ?>" class="flex flex-col items-center justify-center py-1 px-2 rounded min-w-[54px] <?= strpos($currentUri, 'campaigner/dashboard') !== false ? 'text-accent-gold' : 'text-text-muted hover:text-text-on-dark-body' ?>">
          <span class="material-symbols-outlined text-[20px]">dashboard</span>
          <span class="text-[10px] font-headline font-semibold mt-0.5">Overview</span>
        </a>

        <!-- 2. Logs -->
        <a href="<?= url('campaigner/registrations') ?>" class="flex flex-col items-center justify-center py-1 px-2 rounded min-w-[54px] <?= strpos($currentUri, 'campaigner/registrations') !== false && strpos($currentUri, 'new') === false ? 'text-accent-gold' : 'text-text-muted hover:text-text-on-dark-body' ?>">
          <span class="material-symbols-outlined text-[20px]">format_list_bulleted</span>
          <span class="text-[10px] font-headline font-semibold mt-0.5">Entries</span>
        </a>

        <!-- 3. Prominent Elevated Quick Action: + REGISTER -->
        <a href="<?= url('campaigner/registrations/new') ?>" class="flex flex-col items-center justify-center -mt-5 group" title="New Participant Registration">
          <div class="w-12 h-12 rounded-full bg-accent-gold hover:bg-accent-gold-light text-surface-dark-base flex items-center justify-center shadow-lg shadow-amber-950/60 border-2 border-[#0E1015] transition-transform active:scale-95">
            <span class="material-symbols-outlined text-[26px] font-bold">person_add</span>
          </div>
          <span class="text-[10px] font-headline font-bold text-accent-gold mt-1">Register</span>
        </a>

        <!-- 4. Receipts -->
        <a href="<?= url('campaigner/receipts') ?>" class="flex flex-col items-center justify-center py-1 px-2 rounded min-w-[54px] <?= strpos($currentUri, 'campaigner/receipts') !== false ? 'text-accent-gold' : 'text-text-muted hover:text-text-on-dark-body' ?>">
          <span class="material-symbols-outlined text-[20px]">receipt_long</span>
          <span class="text-[10px] font-headline font-semibold mt-0.5">Receipts</span>
        </a>

        <!-- 5. Search Directory -->
        <a href="<?= url('campaigner/participants') ?>" class="flex flex-col items-center justify-center py-1 px-2 rounded min-w-[54px] <?= strpos($currentUri, 'campaigner/participants') !== false ? 'text-accent-gold' : 'text-text-muted hover:text-text-on-dark-body' ?>">
          <span class="material-symbols-outlined text-[20px]">badge</span>
          <span class="text-[10px] font-headline font-semibold mt-0.5">Directory</span>
        </a>

      <?php elseif ($role === 'handler'): ?>
        <a href="<?= url('handler/dashboard') ?>" class="flex flex-col items-center justify-center py-1 px-2 rounded min-w-[54px] <?= strpos($currentUri, 'handler/dashboard') !== false ? 'text-accent-silver' : 'text-text-muted' ?>">
          <span class="material-symbols-outlined text-[20px]">dashboard</span>
          <span class="text-[10px] font-headline font-semibold mt-0.5">Overview</span>
        </a>
        <a href="<?= url('handler/pending') ?>" class="flex flex-col items-center justify-center py-1 px-2 rounded min-w-[54px] <?= strpos($currentUri, 'handler/pending') !== false ? 'text-accent-silver' : 'text-text-muted' ?>">
          <span class="material-symbols-outlined text-[20px]">hourglass_top</span>
          <span class="text-[10px] font-headline font-semibold mt-0.5">Queue</span>
        </a>
        <a href="<?= url('handler/participants') ?>" class="flex flex-col items-center justify-center py-1 px-2 rounded min-w-[54px] <?= strpos($currentUri, 'handler/participants') !== false ? 'text-accent-silver' : 'text-text-muted' ?>">
          <span class="material-symbols-outlined text-[20px]">verified</span>
          <span class="text-[10px] font-headline font-semibold mt-0.5">Register</span>
        </a>
        <a href="<?= url('handler/receipts') ?>" class="flex flex-col items-center justify-center py-1 px-2 rounded min-w-[54px] <?= strpos($currentUri, 'handler/receipts') !== false ? 'text-accent-silver' : 'text-text-muted' ?>">
          <span class="material-symbols-outlined text-[20px]">receipt_long</span>
          <span class="text-[10px] font-headline font-semibold mt-0.5">Receipts</span>
        </a>

      <?php elseif ($role === 'admin'): ?>
        <a href="<?= url('admin/dashboard') ?>" class="flex flex-col items-center justify-center py-1 px-2 rounded min-w-[54px] <?= strpos($currentUri, 'admin/dashboard') !== false ? 'text-accent-gold' : 'text-text-muted' ?>">
          <span class="material-symbols-outlined text-[20px]">dashboard</span>
          <span class="text-[10px] font-headline font-semibold mt-0.5">Overview</span>
        </a>
        <a href="<?= url('admin/registrations') ?>" class="flex flex-col items-center justify-center py-1 px-2 rounded min-w-[54px] <?= strpos($currentUri, 'admin/registrations') !== false ? 'text-accent-gold' : 'text-text-muted' ?>">
          <span class="material-symbols-outlined text-[20px]">groups</span>
          <span class="text-[10px] font-headline font-semibold mt-0.5">Master</span>
        </a>
        <a href="<?= url('admin/events') ?>" class="flex flex-col items-center justify-center py-1 px-2 rounded min-w-[54px] <?= strpos($currentUri, 'admin/events') !== false ? 'text-accent-gold' : 'text-text-muted' ?>">
          <span class="material-symbols-outlined text-[20px]">category</span>
          <span class="text-[10px] font-headline font-semibold mt-0.5">Events</span>
        </a>
        <a href="<?= url('admin/users') ?>" class="flex flex-col items-center justify-center py-1 px-2 rounded min-w-[54px] <?= (strpos($currentUri, 'admin/users') !== false || strpos($currentUri, 'admin/roles') !== false) ? 'text-accent-gold' : 'text-text-muted' ?>">
          <span class="material-symbols-outlined text-[20px]">manage_accounts</span>
          <span class="text-[10px] font-headline font-semibold mt-0.5">Roles</span>
        </a>
        <a href="<?= url('admin/settings') ?>" class="flex flex-col items-center justify-center py-1 px-2 rounded min-w-[54px] <?= strpos($currentUri, 'admin/settings') !== false ? 'text-accent-gold' : 'text-text-muted' ?>">
          <span class="material-symbols-outlined text-[20px]">settings</span>
          <span class="text-[10px] font-headline font-semibold mt-0.5">Settings</span>
        </a>
      <?php endif; ?>
    </nav>

  </div>

  <script src="<?= asset('js/html-to-image.js') ?>"></script>
  <script src="<?= asset('js/jspdf.umd.min.js') ?>"></script>
  <script src="<?= asset('js/receipt-share.js') ?>?v=<?= time() ?>"></script>
  <script src="<?= asset('js/app.js') ?>"></script>
</body>
</html>
