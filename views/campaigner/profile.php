<div class="max-w-xl mx-auto py-2">
  
  <div class="mb-6">
    <div class="text-[10px] font-headline font-bold text-accent-gold uppercase tracking-widest mb-1">ACCOUNT PROFILE</div>
    <h1 class="font-headline font-extrabold text-2xl sm:text-3xl text-text-on-dark-heading tracking-tight">Campaigner Credentials</h1>
    <p class="text-xs text-text-muted mt-1">Operational identity and receipt issuing credentials for Aavishkar’27.</p>
  </div>

  <div class="bg-surface-card border border-border-dark rounded-xl overflow-hidden shadow-xl">
    <div class="p-4 sm:p-5 border-b border-border-dark flex items-center justify-between">
      <div class="font-headline font-bold text-sm text-text-on-dark-heading uppercase tracking-wider">Authenticated Identity</div>
      <span class="px-2.5 py-0.5 rounded bg-accent-gold/15 text-accent-gold text-[10px] font-bold uppercase tracking-wider border border-accent-gold/30">
        <?= strtoupper(e($user['role'])) ?>
      </span>
    </div>
    <div class="p-5 sm:p-6 space-y-6">
      <div class="flex items-center gap-4">
        <div class="w-16 h-16 rounded-xl bg-surface-dark-alt border-2 border-accent-gold flex items-center justify-center font-headline font-extrabold text-2xl text-accent-gold shadow-md">
          <?= strtoupper(substr($user['username'] ?? 'U', 0, 1)) ?>
        </div>
        <div class="min-w-0 flex-1">
          <h2 class="font-headline font-bold text-lg sm:text-xl text-text-on-dark-heading truncate"><?= e($user['full_name']) ?></h2>
          <div class="text-xs text-accent-silver truncate"><?= e($user['email']) ?></div>
          <div class="text-xs font-mono text-text-muted mt-0.5">Username: @<?= e($user['username']) ?></div>
        </div>
      </div>

      <div class="grid grid-cols-2 gap-3 sm:gap-4 border-t border-border-dark/60 pt-5">
        <div class="bg-surface-dark-base p-4 rounded-lg border border-border-dark">
          <div class="text-[10px] font-headline font-bold text-text-muted uppercase tracking-wider">Receipts Issued</div>
          <div class="font-headline font-extrabold text-2xl sm:text-3xl text-accent-gold mt-1">
            <?= number_format($stats['receipts_issued']) ?>
          </div>
        </div>

        <div class="bg-surface-dark-base p-4 rounded-lg border border-border-dark">
          <div class="text-[10px] font-headline font-bold text-text-muted uppercase tracking-wider">Revenue Handled</div>
          <div class="font-headline font-extrabold text-xl sm:text-2xl text-text-on-dark-heading mt-1">
            <?= formatCurrency($stats['total_amount']) ?>
          </div>
        </div>
      </div>

      <div class="border-t border-border-dark/60 pt-5 flex items-center justify-between">
        <span class="text-xs text-text-muted">GCE Karad • Autonomous Institute</span>
        <a href="<?= url('logout') ?>" class="px-4 py-2 rounded bg-rose-500/10 hover:bg-rose-500/20 text-rose-400 border border-rose-500/30 text-xs font-headline font-bold uppercase tracking-wider inline-flex items-center gap-1.5 transition-colors">
          <span class="material-symbols-outlined text-[16px]">logout</span>
          <span>Sign Out</span>
        </a>
      </div>
    </div>
  </div>

</div>
