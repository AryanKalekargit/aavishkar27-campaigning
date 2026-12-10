<div class="max-w-md mx-auto py-8">
  
  <!-- Header Branding -->
  <div class="text-center mb-8">
    <div class="w-16 h-16 mx-auto mb-4 p-2 rounded-xl bg-surface-dark-alt border border-border-dark flex items-center justify-center">
      <img src="<?= asset('images/aavishkar_logo.png') ?>" alt="Aavishkar'27" class="h-10 w-auto object-contain">
    </div>
    <div class="text-[10px] font-headline font-bold text-accent-gold uppercase tracking-widest mb-1">
      AUTHENTICATED ACCESS CONTROL
    </div>
    <h2 class="font-headline font-extrabold text-2xl sm:text-3xl text-text-on-dark-heading tracking-tight">
      Aavishkar’27 Portal
    </h2>
    <p class="text-xs text-text-muted mt-1">
      Government College of Engineering, Karad • Operations System
    </p>
  </div>

  <!-- Login Card -->
  <div class="bg-surface-card border border-border-dark rounded-xl p-6 sm:p-8 relative overflow-hidden mb-6 shadow-2xl">
    <div class="absolute top-0 inset-x-0 h-1 bg-gradient-to-r from-accent-bronze via-accent-gold to-accent-silver"></div>

    <form action="<?= url('login') ?>" method="POST" class="space-y-4">
      <?= csrf_field() ?>

      <div>
        <label class="block text-xs font-headline font-semibold text-text-on-dark-heading uppercase tracking-wider mb-1.5" for="username">
          Username or Staff Email
        </label>
        <div class="relative">
          <span class="material-symbols-outlined absolute left-3.5 top-1/2 -translate-y-1/2 text-text-muted text-[18px]">person</span>
          <input type="text" id="username" name="username" autocomplete="username" class="w-full bg-surface-dark-base border border-border-dark rounded pl-10 pr-4 py-2.5 text-sm text-text-on-dark-heading placeholder-text-muted focus:border-accent-gold focus:ring-1 focus:ring-accent-gold outline-none transition-all" placeholder="e.g. campaigning_01 or admin" required autofocus>
        </div>
      </div>

      <div>
        <div class="flex items-center justify-between mb-1.5">
          <label class="block text-xs font-headline font-semibold text-text-on-dark-heading uppercase tracking-wider" for="password">
            Password
          </label>
          <span class="text-[11px] text-accent-gold font-mono">Manual Entry Required</span>
        </div>
        <div class="relative">
          <span class="material-symbols-outlined absolute left-3.5 top-1/2 -translate-y-1/2 text-text-muted text-[18px]">lock</span>
          <input type="password" id="password" name="password" autocomplete="current-password" class="w-full bg-surface-dark-base border border-border-dark rounded pl-10 pr-10 py-2.5 text-sm text-text-on-dark-heading placeholder-text-muted focus:border-accent-gold focus:ring-1 focus:ring-accent-gold outline-none transition-all" placeholder="Enter your account password" required>
          <button type="button" onclick="togglePasswordVisibility()" class="absolute right-3 top-1/2 -translate-y-1/2 text-text-muted hover:text-accent-gold transition-colors" title="Show / Hide Password" aria-label="Show or hide password">
            <span id="pwEyeIcon" class="material-symbols-outlined text-[18px]">visibility</span>
          </button>
        </div>
      </div>

      <button type="submit" class="w-full py-3 bg-accent-gold hover:bg-accent-gold-light text-surface-dark-base font-headline font-bold text-xs uppercase tracking-wider rounded transition-all inline-flex items-center justify-center gap-2 mt-2">
        <span class="material-symbols-outlined text-[18px]">login</span>
        <span>Authenticate &amp; Access</span>
      </button>
    </form>
  </div>

  <!-- Quick Username Selector (Fills ONLY username — password must always be entered manually) -->
  <?php if (!empty($operators)): ?>
    <div class="bg-surface-dark-alt border border-border-dark rounded-lg p-4 text-xs">
      <div class="font-headline font-semibold text-accent-gold uppercase tracking-wider text-[11px] mb-2.5 flex items-center justify-between">
        <span>Authorized Staff Directory:</span>
        <span class="text-[10px] text-text-muted">Tap to fill username only</span>
      </div>
      <div class="grid grid-cols-2 sm:grid-cols-3 gap-2">
        <?php foreach ($operators as $op): ?>
          <?php $isAdminOp = (($op['base_portal'] ?? $op['role']) === 'admin'); ?>
          <button type="button" onclick="fillUsername(<?= htmlspecialchars(json_encode($op['username']), ENT_QUOTES) ?>)" class="p-2 rounded bg-surface-card border border-border-dark <?= $isAdminOp ? 'hover:border-accent-bronze' : 'hover:border-accent-gold' ?> text-left transition-all cursor-pointer">
            <div class="font-bold text-text-on-dark-heading text-[11px] truncate"><?= e($op['full_name']) ?></div>
            <div class="text-[10px] <?= $isAdminOp ? 'text-accent-bronze' : 'text-accent-gold' ?> font-mono truncate"><?= e($op['username']) ?></div>
          </button>
        <?php endforeach; ?>
      </div>
    </div>
  <?php endif; ?>

  <div class="text-center mt-6">
    <a href="<?= url() ?>" class="inline-flex items-center gap-1.5 text-xs text-text-muted hover:text-accent-gold transition-colors font-headline">
      <span class="material-symbols-outlined text-[16px]">arrow_back</span>
      <span>Back to Symposium Showcase</span>
    </a>
  </div>

</div>

<script>
function fillUsername(username) {
  var userInput = document.getElementById('username');
  var passInput = document.getElementById('password');
  userInput.value = username;
  passInput.value = '';
  passInput.focus();
}

function togglePasswordVisibility() {
  var passInput = document.getElementById('password');
  var icon = document.getElementById('pwEyeIcon');
  if (passInput.type === 'password') {
    passInput.type = 'text';
    icon.textContent = 'visibility_off';
  } else {
    passInput.type = 'password';
    icon.textContent = 'visibility';
  }
}
</script>
