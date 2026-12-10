<?php
// Group events by category
$groupedEvents = [];
foreach ($events as $ev) {
    $cat = $ev['category'];
    $groupedEvents[$cat][] = $ev;
}
?>

<div class="w-full">
  
  <!-- 1. HERO SECTION (Exact Vercel aesthetic) -->
  <section class="relative w-full py-12 md:py-18 flex flex-col items-center text-center overflow-hidden">
    <!-- Crest Watermark with Subtle Gold Glow -->
    <div class="absolute left-1/2 -translate-x-1/2 top-1/2 -translate-y-1/2 w-[340px] h-[340px] sm:w-[500px] sm:h-[500px] pointer-events-none opacity-20 select-none flex items-center justify-center z-0">
      <div class="absolute w-3/4 h-3/4 bg-accent-gold/15 rounded-full blur-3xl"></div>
      <img alt="Aavishkar Crest" class="w-full h-full object-contain filter contrast-125" src="<?= asset('images/aavishkar_logo.png') ?>">
    </div>

    <div class="relative z-10 max-w-4xl mx-auto flex flex-col items-center">
      <!-- Eyebrow Badges -->
      <div class="flex flex-wrap items-center justify-center gap-2 mb-6">
        <div class="inline-flex items-center gap-2 px-3 py-1 rounded bg-surface-dark-alt border border-border-dark">
          <span class="material-symbols-outlined text-accent-gold text-[16px]">account_balance</span>
          <span class="text-[11px] font-bold text-accent-gold uppercase tracking-wider">Govt. College of Engineering, Karad</span>
        </div>
        <div class="inline-flex items-center gap-2 px-3 py-1 rounded bg-surface-dark-alt border border-border-dark">
          <span class="material-symbols-outlined text-accent-silver text-[16px]">verified</span>
          <span class="text-[11px] font-medium text-accent-silver uppercase tracking-wider">Autonomous Institute • Estd. 1960</span>
        </div>
      </div>

      <!-- Main Display Heading -->
      <h1 class="font-headline font-extrabold text-4xl sm:text-6xl md:text-7xl text-text-on-dark-heading tracking-tight leading-[1.08] mb-4">
        AAVISHKAR<span class="text-accent-gold">’27</span>
      </h1>

      <div class="text-sm sm:text-base font-headline font-semibold text-accent-gold tracking-widest uppercase mb-4">
        National Level Technical Symposium • Apex Edition
      </div>

      <!-- Subheading -->
      <p class="text-base sm:text-lg text-text-on-dark-body max-w-2xl leading-relaxed mb-8 font-normal">
        Where India's finest engineering minds converge for breakthrough research, autonomous robotics, strategic conclaves, and high-stakes technological challenges.
      </p>

      <!-- Primary Action CTAs -->
      <div class="flex flex-col sm:flex-row items-center justify-center gap-3 w-full sm:w-auto mb-10">
        <a class="w-full sm:w-auto px-7 py-3.5 bg-accent-gold text-surface-dark-base font-headline font-bold text-xs uppercase tracking-wider rounded hover:bg-accent-gold-light active:scale-95 transition-all inline-flex items-center justify-center gap-2" href="<?= url('login') ?>">
          <span class="material-symbols-outlined text-[18px]">lock</span>
          <span>Staff Portal Login</span>
        </a>
        <a class="w-full sm:w-auto px-7 py-3.5 bg-surface-dark-alt border border-border-dark text-text-on-dark-heading font-headline font-semibold text-xs uppercase tracking-wider rounded hover:border-accent-gold hover:text-accent-gold active:scale-95 transition-all inline-flex items-center justify-center gap-2" href="#verify">
          <span class="material-symbols-outlined text-[18px]">search</span>
          <span>Verify Receipt Voucher</span>
        </a>
        <a class="w-full sm:w-auto px-7 py-3.5 bg-surface-dark-alt border border-border-dark text-text-on-dark-heading font-headline font-semibold text-xs uppercase tracking-wider rounded hover:border-accent-gold hover:text-accent-gold active:scale-95 transition-all inline-flex items-center justify-center gap-2" href="<?= url('Aavishkar\'26 Rulebook.pdf') ?>" target="_blank">
          <span class="material-symbols-outlined text-[18px]">description</span>
          <span>Rulebook (PDF)</span>
        </a>
      </div>

      <!-- Metrics Bar -->
      <div class="grid grid-cols-2 sm:grid-cols-4 gap-2 w-full max-w-3xl p-4 sm:p-5 rounded bg-surface-dark-alt border border-border-dark">
        <div class="flex flex-col items-center justify-center py-2 text-center">
          <span class="font-headline font-bold text-2xl sm:text-3xl text-accent-gold">15</span>
          <span class="text-xs text-text-muted font-medium mt-1">Challenges</span>
        </div>
        <div class="flex flex-col items-center justify-center py-2 border-l border-border-dark text-center">
          <span class="font-headline font-bold text-2xl sm:text-3xl text-text-on-dark-heading">3 Tracks</span>
          <span class="text-xs text-text-muted font-medium mt-1">Specialized Arenas</span>
        </div>
        <div class="flex flex-col items-center justify-center py-2 border-l border-border-dark text-center">
          <span class="font-headline font-bold text-2xl sm:text-3xl text-accent-silver">₹50–₹400</span>
          <span class="text-xs text-text-muted font-medium mt-1">Nominal Entry</span>
        </div>
        <div class="flex flex-col items-center justify-center py-2 border-l border-border-dark text-center">
          <span class="font-headline font-bold text-2xl sm:text-3xl text-accent-gold">3 Roles</span>
          <span class="text-xs text-text-muted font-medium mt-1">Operational Desk</span>
        </div>
      </div>
    </div>
  </section>

  <!-- 2. INSTITUTIONAL REGISTRATION POLICY NOTICE -->
  <section class="max-w-4xl mx-auto mb-14">
    <div class="bg-surface-card border-l-4 border-accent-gold border-y border-r border-border-dark p-5 sm:p-6 rounded-lg flex flex-col sm:flex-row items-start gap-4">
      <div class="w-10 h-10 rounded bg-accent-gold/15 text-accent-gold flex items-center justify-center flex-shrink-0 mt-0.5">
        <span class="material-symbols-outlined text-[24px]">policy</span>
      </div>
      <div class="flex-1">
        <div class="flex items-center gap-2 mb-1">
          <span class="font-headline font-bold text-base text-text-on-dark-heading">Official Registration Architecture</span>
          <span class="px-2 py-0.5 rounded bg-accent-gold/15 text-accent-gold text-[10px] font-bold uppercase tracking-wider border border-accent-gold/30">Managed On-Campus</span>
        </div>
        <p class="text-sm text-text-on-dark-body leading-relaxed mb-3">
          In strict accordance with GCE Karad symposium directives, <strong>public participants do not self-register online</strong>. All registrations, team entries, and fee receipts are issued directly through authorized student campaigners and event handlers.
        </p>
        <div class="flex flex-wrap items-center gap-3 text-xs text-text-muted">
          <span class="flex items-center gap-1 text-accent-silver font-medium">
            <span class="material-symbols-outlined text-[16px] text-accent-gold">how_to_reg</span>
            Campaigner-assisted registration
          </span>
          <span class="text-border-dark">•</span>
          <span class="flex items-center gap-1 text-accent-silver font-medium">
            <span class="material-symbols-outlined text-[16px] text-accent-gold">receipt</span>
            Instant official voucher generation
          </span>
          <span class="text-border-dark">•</span>
          <span class="flex items-center gap-1 text-accent-silver font-medium">
            <span class="material-symbols-outlined text-[16px] text-accent-gold">security</span>
            Cryptographic receipt verification
          </span>
        </div>
      </div>
    </div>
  </section>

  <!-- 3. THE 3 OPERATIONAL ROLES -->
  <section class="max-w-6xl mx-auto mb-16">
    <div class="text-center mb-8">
      <div class="text-[11px] font-headline font-bold text-accent-gold uppercase tracking-widest mb-1">ACCESS BOUNDARIES</div>
      <h2 class="font-headline font-bold text-2xl sm:text-3xl text-text-on-dark-heading tracking-tight">Three Operational Roles</h2>
      <p class="text-sm text-text-muted max-w-xl mx-auto mt-2">
        A single unified source of truth with strict role-based access for symposium campaigning, verification, and governance.
      </p>
    </div>

    <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
      <!-- Role 1: Campaigner -->
      <div class="bg-surface-card border border-border-dark hover:border-accent-gold/50 rounded-lg p-6 flex flex-col justify-between transition-all group">
        <div>
          <div class="flex items-center justify-between mb-4">
            <span class="px-2.5 py-1 rounded bg-accent-gold/15 text-accent-gold text-[10px] font-bold tracking-wider uppercase border border-accent-gold/30">Role 01</span>
            <span class="material-symbols-outlined text-accent-gold text-[22px]">campaign</span>
          </div>
          <h3 class="font-headline font-bold text-xl text-text-on-dark-heading mb-1">Campaigner</h3>
          <p class="text-xs text-accent-gold font-medium mb-3">Campus Outreach &amp; Instant Issuance</p>
          <p class="text-xs text-text-on-dark-body leading-relaxed mb-4">
            Authorized student staff who register participants on-site across colleges, record cash/UPI payments, and immediately generate official receipt vouchers.
          </p>
          <ul class="text-xs text-text-muted space-y-1.5 mb-6">
            <li class="flex items-center gap-2">
              <span class="material-symbols-outlined text-[14px] text-accent-gold">check_circle</span>
              <span>New Participant Registration Form</span>
            </li>
            <li class="flex items-center gap-2">
              <span class="material-symbols-outlined text-[14px] text-accent-gold">check_circle</span>
              <span>Dynamic fee summation per track</span>
            </li>
            <li class="flex items-center gap-2">
              <span class="material-symbols-outlined text-[14px] text-accent-gold">check_circle</span>
              <span>Instant Printable Voucher Generation</span>
            </li>
          </ul>
        </div>
        <a href="<?= url('login') ?>" class="w-full py-2.5 bg-surface-dark-alt border border-border-dark group-hover:border-accent-gold text-accent-gold font-headline font-semibold text-xs uppercase tracking-wider rounded text-center transition-all">
          Campaigner Access →
        </a>
      </div>

      <!-- Role 2: Event Handler -->
      <div class="bg-surface-card border border-border-dark hover:border-accent-silver/50 rounded-lg p-6 flex flex-col justify-between transition-all group">
        <div>
          <div class="flex items-center justify-between mb-4">
            <span class="px-2.5 py-1 rounded bg-accent-silver/15 text-accent-silver text-[10px] font-bold tracking-wider uppercase border border-accent-silver/30">Role 02</span>
            <span class="material-symbols-outlined text-accent-silver text-[22px]">fact_check</span>
          </div>
          <h3 class="font-headline font-bold text-xl text-text-on-dark-heading mb-1">Event Handler</h3>
          <p class="text-xs text-accent-silver font-medium mb-3">Queue Review &amp; Verification</p>
          <p class="text-xs text-text-on-dark-body leading-relaxed mb-4">
            Authorized department coordinators who review entries, run duplicate-registration risk checks, confirm payment reconciliation, and audit participant registers.
          </p>
          <ul class="text-xs text-text-muted space-y-1.5 mb-6">
            <li class="flex items-center gap-2">
              <span class="material-symbols-outlined text-[14px] text-accent-silver">check_circle</span>
              <span>Submission verification workstation</span>
            </li>
            <li class="flex items-center gap-2">
              <span class="material-symbols-outlined text-[14px] text-accent-silver">check_circle</span>
              <span>Canonical SHA-256 duplicate warning</span>
            </li>
            <li class="flex items-center gap-2">
              <span class="material-symbols-outlined text-[14px] text-accent-silver">check_circle</span>
              <span>Track-specific participant registers</span>
            </li>
          </ul>
        </div>
        <a href="<?= url('login') ?>" class="w-full py-2.5 bg-surface-dark-alt border border-border-dark group-hover:border-accent-silver text-accent-silver font-headline font-semibold text-xs uppercase tracking-wider rounded text-center transition-all">
          Handler Access →
        </a>
      </div>

      <!-- Role 3: Administrator -->
      <div class="bg-surface-card border border-border-dark hover:border-accent-bronze/50 rounded-lg p-6 flex flex-col justify-between transition-all group">
        <div>
          <div class="flex items-center justify-between mb-4">
            <span class="px-2.5 py-1 rounded bg-accent-bronze/15 text-accent-bronze text-[10px] font-bold tracking-wider uppercase border border-accent-bronze/30">Role 03</span>
            <span class="material-symbols-outlined text-accent-bronze text-[22px]">admin_panel_settings</span>
          </div>
          <h3 class="font-headline font-bold text-xl text-text-on-dark-heading mb-1">Administrator</h3>
          <p class="text-xs text-accent-bronze font-medium mb-3">Master Governance &amp; Audit Trail</p>
          <p class="text-xs text-text-on-dark-body leading-relaxed mb-4">
            Executive leadership managing event configuration, fee overrides, staff credential assignments, receipt voiding with audit reasons, and symposium exports.
          </p>
          <ul class="text-xs text-text-muted space-y-1.5 mb-6">
            <li class="flex items-center gap-2">
              <span class="material-symbols-outlined text-[14px] text-accent-bronze">check_circle</span>
              <span>15 Events &amp; fee structure control</span>
            </li>
            <li class="flex items-center gap-2">
              <span class="material-symbols-outlined text-[14px] text-accent-bronze">check_circle</span>
              <span>Staff role and credential manager</span>
            </li>
            <li class="flex items-center gap-2">
              <span class="material-symbols-outlined text-[14px] text-accent-bronze">check_circle</span>
              <span>CSV Master Register Exports</span>
            </li>
          </ul>
        </div>
        <a href="<?= url('login') ?>" class="w-full py-2.5 bg-surface-dark-alt border border-border-dark group-hover:border-accent-bronze text-accent-bronze font-headline font-semibold text-xs uppercase tracking-wider rounded text-center transition-all">
          Admin Command →
        </a>
      </div>
    </div>
  </section>

  <!-- 4. ALL 3 TRACKS & 15 EVENTS EXPLORER -->
  <section class="max-w-6xl mx-auto mb-16" id="events-directory">
    <div class="flex flex-col sm:flex-row sm:items-end justify-between mb-6 gap-2">
      <div>
        <div class="text-[11px] font-headline font-bold text-accent-gold uppercase tracking-widest mb-1">EVENT INVENTORY</div>
        <h2 class="font-headline font-bold text-2xl sm:text-3xl text-text-on-dark-heading tracking-tight">Symposium Challenges</h2>
      </div>
      <p class="text-xs text-text-muted">
        Total 15 competitive arenas across engineering, technical coding, non-technical challenges, and robotics.
      </p>
    </div>

    <!-- Category Tabs Filter (Smooth Horizontal Scroll on Mobile) -->
    <div class="flex items-center gap-2 overflow-x-auto whitespace-nowrap scrollbar-none pb-4 mb-8 border-b border-border-dark py-1">
      <button onclick="filterCategory('all', this)" class="category-pill flex-shrink-0 px-4 py-2 rounded-full text-xs font-headline font-bold uppercase tracking-wider bg-accent-gold text-surface-dark-base transition-all active:scale-95 shadow-sm">
        All Arenas (<?= count($events) ?>)
      </button>
      <?php foreach ($groupedEvents as $categoryName => $catEvents): ?>
        <button onclick="filterCategory('<?= md5($categoryName) ?>', this)" class="category-pill flex-shrink-0 px-4 py-2 rounded-full text-xs font-headline font-medium uppercase tracking-wider bg-surface-dark-alt text-text-on-dark-body hover:text-accent-gold border border-border-dark transition-all active:scale-95">
          <?= e($categoryName) ?> (<?= count($catEvents) ?>)
        </button>
      <?php endforeach; ?>
    </div>

    <!-- Events Grid -->
    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-5">
      <?php foreach ($events as $event): ?>
        <div class="event-card-item bg-surface-card border border-border-dark hover:border-accent-gold/40 rounded-lg p-5 flex flex-col justify-between transition-all" data-category="<?= md5($event['category']) ?>">
          <div>
            <div class="flex items-center justify-between mb-3">
              <span class="font-mono text-[11px] text-accent-silver uppercase tracking-wider"><?= e($event['code']) ?></span>
              <span class="font-headline font-bold text-base text-accent-gold bg-accent-gold/10 px-2.5 py-0.5 rounded border border-accent-gold/30">
                <?= formatCurrency((float)($event['fee'] ?? $event['registration_fee'] ?? 0)) ?><?= (($event['fee_model'] ?? '') === 'per_person' && (int)($event['max_team'] ?? 1) > 1) ? '<span class="text-[10px] font-normal text-text-muted">/head</span>' : (((int)($event['max_team'] ?? 1) > 1) ? '<span class="text-[10px] font-normal text-text-muted">/team</span>' : '') ?>
              </span>
            </div>
            <div class="text-[10px] font-headline font-semibold text-accent-gold uppercase tracking-wider mb-1">
              <?= e($event['category']) ?>
            </div>
            <h4 class="font-headline font-bold text-lg text-text-on-dark-heading tracking-tight mb-2">
              <?= e($event['name']) ?>
            </h4>
            <p class="text-xs text-text-on-dark-body leading-relaxed mb-4">
              <?= e($event['description']) ?>
            </p>
          </div>

          <div class="pt-3 border-t border-border-dark/60 text-[11px] text-text-muted flex items-center justify-between">
            <span class="flex items-center gap-1">
              <span class="material-symbols-outlined text-[14px] text-accent-gold">location_on</span>
              <?= e($event['venue'] ?? 'Campus Arena') ?>
            </span>
            <span class="flex items-center gap-1 font-mono">
              <span class="material-symbols-outlined text-[14px] text-accent-silver">groups</span>
              <?php
                $minT = (int)($event['min_team'] ?? $event['min_team_size'] ?? 1);
                $maxT = (int)($event['max_team'] ?? $event['max_team_size'] ?? 1);
                echo $minT === $maxT ? ($minT === 1 ? 'Solo' : $minT . ' Members') : $minT . ' to ' . $maxT . ' Members';
              ?>
            </span>
          </div>
        </div>
      <?php endforeach; ?>
    </div>
  </section>

  <!-- 6. INSTANT RECEIPT VERIFICATION LOOKUP -->
  <section class="max-w-3xl mx-auto mb-16" id="verify">
    <div class="bg-surface-card border border-border-dark rounded-xl p-6 sm:p-8 relative overflow-hidden">
      <div class="absolute top-0 right-0 w-48 h-48 bg-accent-gold/5 rounded-full blur-3xl pointer-events-none"></div>

      <div class="text-center mb-6">
        <div class="inline-flex items-center gap-1.5 text-accent-gold text-xs font-headline font-bold uppercase tracking-wider mb-2">
          <span class="material-symbols-outlined text-[18px]">verified</span>
          <span>Official Verification Desk</span>
        </div>
        <h3 class="font-headline font-bold text-2xl text-text-on-dark-heading tracking-tight">Verify Issued Receipt Voucher</h3>
        <p class="text-xs text-text-muted mt-1 max-w-md mx-auto">
          Enter your receipt voucher number (e.g. A27/AAK/CIVISTA/001) or submission reference code to inspect registration records.
        </p>
      </div>

      <form action="<?= url('status') ?>" method="POST" class="flex flex-col sm:flex-row gap-3">
        <?= csrf_field() ?>
        <div class="flex-1">
          <input type="text" name="reference" class="w-full bg-surface-dark-base border border-border-dark rounded px-4 py-3 text-sm text-text-on-dark-heading placeholder-text-muted focus:border-accent-gold focus:ring-1 focus:ring-accent-gold outline-none transition-all font-mono uppercase" placeholder="e.g. A27/AAK/CIVISTA/001 or AV27-SUB-XXXXXXXX" required>
        </div>
        <button type="submit" class="px-6 py-3 bg-accent-gold hover:bg-accent-gold-light text-surface-dark-base font-headline font-bold text-xs uppercase tracking-wider rounded transition-all inline-flex items-center justify-center gap-2 flex-shrink-0">
          <span class="material-symbols-outlined text-[18px]">search</span>
          <span>Check Status</span>
        </button>
      </form>
    </div>
  </section>

  <!-- 7. FREQUENTLY ASKED QUESTIONS -->
  <section class="max-w-4xl mx-auto mb-16" id="faqs">
    <div class="text-center mb-8">
      <div class="text-[11px] font-headline font-bold text-accent-gold uppercase tracking-widest mb-1">OPERATIONAL CLARITY</div>
      <h3 class="font-headline font-bold text-2xl text-text-on-dark-heading tracking-tight">Frequently Asked Questions</h3>
    </div>

    <div class="space-y-3">
      <div class="bg-surface-card border border-border-dark rounded-lg overflow-hidden">
        <button onclick="toggleFaq(this)" class="w-full px-5 py-4 text-left font-headline font-semibold text-sm text-text-on-dark-heading flex items-center justify-between hover:text-accent-gold transition-colors">
          <span>How do participants register if online self-registration is closed?</span>
          <span class="material-symbols-outlined text-accent-gold text-[20px]">expand_more</span>
        </button>
        <div class="hidden px-5 pb-4 text-xs text-text-on-dark-body leading-relaxed border-t border-border-dark/50 pt-3">
          Participants register directly through authorized student Campaigners visiting participating engineering institutes or at the on-campus registration booths in Government College of Engineering, Karad. Campaigners collect the registration details and fee, and instantly issue an official voucher with a unique receipt code.
        </div>
      </div>

      <div class="bg-surface-card border border-border-dark rounded-lg overflow-hidden">
        <button onclick="toggleFaq(this)" class="w-full px-5 py-4 text-left font-headline font-semibold text-sm text-text-on-dark-heading flex items-center justify-between hover:text-accent-gold transition-colors">
          <span>What formats do official receipt vouchers follow?</span>
          <span class="material-symbols-outlined text-accent-gold text-[20px]">expand_more</span>
        </button>
        <div class="hidden px-5 pb-4 text-xs text-text-on-dark-body leading-relaxed border-t border-border-dark/50 pt-3">
          In accordance with the official Aavishkar’27 Receipt System, vouchers follow the standardized format: <code>A27/[TRACK_CODE]/[EVENT_SLUG]/[SERIAL_NUMBER]</code> (e.g. <code>A27/AAK/CIVISTA/001</code>). Each voucher includes participant credentials, college details, itemized fee breakdown, authorized campaigner name, and an authentic verification QR code.
        </div>
      </div>

      <div class="bg-surface-card border border-border-dark rounded-lg overflow-hidden">
        <button onclick="toggleFaq(this)" class="w-full px-5 py-4 text-left font-headline font-semibold text-sm text-text-on-dark-heading flex items-center justify-between hover:text-accent-gold transition-colors">
          <span>What payment modes are accepted during campaigning?</span>
          <span class="material-symbols-outlined text-accent-gold text-[20px]">expand_more</span>
        </button>
        <div class="hidden px-5 pb-4 text-xs text-text-on-dark-body leading-relaxed border-t border-border-dark/50 pt-3">
          Campaigners accept both Cash (settled against their campaigner ledger) and direct UPI payments to the official GCE Karad Aavishkar bank account (<code>gcekarad.aavishkar@sbi</code>). All transactions are cryptographically recorded in the central payments audit log.
        </div>
      </div>
    </div>
  </section>

</div>

<script>
function filterCategory(category, button) {
  const cards = document.querySelectorAll('.event-card-item');
  const pills = document.querySelectorAll('.category-pill');

  pills.forEach(pill => {
    pill.classList.remove('bg-accent-gold', 'text-surface-dark-base', 'font-bold');
    pill.classList.add('bg-surface-dark-alt', 'text-text-on-dark-body', 'font-medium', 'border', 'border-border-dark');
  });

  button.classList.add('bg-accent-gold', 'text-surface-dark-base', 'font-bold');
  button.classList.remove('bg-surface-dark-alt', 'text-text-on-dark-body', 'font-medium', 'border', 'border-border-dark');

  cards.forEach(card => {
    if (category === 'all' || card.getAttribute('data-category') === category) {
      card.style.display = 'flex';
    } else {
      card.style.display = 'none';
    }
  });
}

function toggleFaq(btn) {
  const content = btn.nextElementSibling;
  const icon = btn.querySelector('.material-symbols-outlined');
  if (content.classList.contains('hidden')) {
    content.classList.remove('hidden');
    icon.innerText = 'expand_less';
  } else {
    content.classList.add('hidden');
    icon.innerText = 'expand_more';
  }
}
</script>
