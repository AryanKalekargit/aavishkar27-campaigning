<div>
  <!-- Header -->
  <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 mb-6">
    <div>
      <div class="text-[10px] font-headline font-bold text-accent-gold uppercase tracking-widest mb-1">DIRECTORY SEARCH</div>
      <h1 class="font-headline font-extrabold text-2xl sm:text-3xl text-text-on-dark-heading tracking-tight">Participant Search</h1>
      <p class="text-xs text-text-muted mt-1">Search registered participants across colleges and view active registrations.</p>
    </div>
  </div>

  <!-- Search Card -->
  <div class="bg-surface-card border border-border-dark rounded-xl p-4 sm:p-5 mb-6 shadow-xl">
    <form action="<?= url('campaigner/participants') ?>" method="GET" class="flex flex-col sm:flex-row gap-3">
      <div class="flex-1 relative">
        <span class="material-symbols-outlined absolute left-3 top-1/2 -translate-y-1/2 text-text-muted text-[18px]">search</span>
        <input type="text" name="search" class="w-full bg-surface-dark-base border border-border-dark rounded pl-9 pr-4 py-2.5 text-xs text-text-on-dark-heading placeholder-text-muted focus:border-accent-gold focus:ring-1 focus:ring-accent-gold outline-none" placeholder="Search by name, phone, email, or institution..." value="<?= e($search ?? '') ?>" required>
      </div>
      <button type="submit" class="px-5 py-2.5 bg-accent-gold hover:bg-accent-gold-light text-surface-dark-base rounded font-headline font-bold text-xs uppercase tracking-wider transition-colors inline-flex items-center justify-center gap-1.5 shadow-md">
        <span class="material-symbols-outlined text-[16px]">search</span>
        <span>Search</span>
      </button>
      <?php if (!empty($search)): ?>
        <a href="<?= url('campaigner/participants') ?>" class="px-4 py-2.5 bg-surface-dark-alt border border-border-dark text-text-muted hover:text-text-on-dark-heading rounded text-xs inline-flex items-center justify-center transition-colors">
          Clear
        </a>
      <?php endif; ?>
    </form>
  </div>

  <!-- Search Results -->
  <?php if (empty($search)): ?>
    <div class="bg-surface-card border border-border-dark rounded-xl p-12 text-center text-text-muted text-xs shadow-xl">
      <span class="material-symbols-outlined text-[36px] text-text-muted mb-2 block">person_search</span>
      Enter a participant's name, phone, or college above to look up their records.
    </div>
  <?php elseif (empty($participants)): ?>
    <div class="bg-surface-card border border-border-dark rounded-xl p-12 text-center text-text-muted text-xs shadow-xl">
      <span class="material-symbols-outlined text-[36px] text-text-muted mb-2 block">search_off</span>
      No participant found matching "<strong class="text-text-on-dark-heading"><?= e($search) ?></strong>".
    </div>
  <?php else: ?>
    <!-- 1. MOBILE RESPONSIVE CARDS VIEW -->
    <div class="sm:hidden space-y-3">
      <?php foreach ($participants as $p): ?>
        <?php
          $cleanPhone = preg_replace('/[^0-9]/', '', (string)($p['mobile'] ?? ''));
          if (strlen($cleanPhone) > 10) $cleanPhone = substr($cleanPhone, -10);
        ?>
        <div class="bg-surface-card border border-border-dark rounded-xl p-4 space-y-3 shadow-lg">
          <div class="flex items-start justify-between gap-2">
            <div>
              <div class="font-headline font-bold text-sm text-text-on-dark-heading"><?= e($p['full_name']) ?></div>
              <div class="text-[11px] text-text-muted mt-0.5"><?= e($p['institution']) ?></div>
            </div>
            <span class="px-2 py-0.5 rounded text-[10px] font-bold font-mono bg-accent-gold/15 text-accent-gold border border-accent-gold/30">
              <?= (int)$p['approved_events_count'] ?> Event(s)
            </span>
          </div>

          <div class="text-xs text-text-on-dark-body space-y-1 bg-surface-dark-base p-2.5 rounded border border-border-dark/60">
            <div><span class="text-text-muted text-[10px] uppercase">Dept:</span> <?= e($p['department'] ?? '—') ?> (Year: <?= e($p['year_of_study'] ?? '—') ?>)</div>
            <div><span class="text-text-muted text-[10px] uppercase">Contact:</span> +91 <?= e($p['mobile']) ?></div>
            <div class="truncate"><span class="text-text-muted text-[10px] uppercase">Email:</span> <?= e($p['email']) ?></div>
          </div>

          <!-- Quick Actions -->
          <div class="grid grid-cols-2 gap-2 pt-1 border-t border-border-dark/50">
            <?php if (!empty($cleanPhone)): ?>
              <a href="tel:+91<?= e($cleanPhone) ?>" class="py-2 px-3 rounded bg-surface-dark-alt border border-border-dark text-text-on-dark-heading hover:text-accent-gold text-xs font-headline font-semibold uppercase tracking-wider inline-flex items-center justify-center gap-1.5 transition-colors">
                <span class="material-symbols-outlined text-[15px]">call</span>
                <span>Call</span>
              </a>
              <a href="https://api.whatsapp.com/send?phone=91<?= e($cleanPhone) ?>" target="_blank" class="py-2 px-3 rounded bg-emerald-600/20 text-emerald-400 border border-emerald-600/30 text-xs font-headline font-bold uppercase tracking-wider inline-flex items-center justify-center gap-1.5 transition-colors">
                <span class="material-symbols-outlined text-[15px]">chat</span>
                <span>WhatsApp</span>
              </a>
            <?php endif; ?>
          </div>
        </div>
      <?php endforeach; ?>
    </div>

    <!-- 2. DESKTOP TABLE VIEW -->
    <div class="hidden sm:block bg-surface-card border border-border-dark rounded-xl overflow-hidden shadow-xl">
      <div class="overflow-x-auto">
        <table class="w-full text-left border-collapse text-xs">
          <thead>
            <tr class="bg-surface-dark-alt/60 border-b border-border-dark text-[10px] font-headline font-bold uppercase tracking-wider text-text-muted">
              <th class="p-3.5">Participant</th>
              <th class="p-3.5">Institution</th>
              <th class="p-3.5">Department</th>
              <th class="p-3.5">Contact</th>
              <th class="p-3.5 text-center">Approved Events</th>
              <th class="p-3.5">Created</th>
            </tr>
          </thead>
          <tbody class="divide-y divide-border-dark/60 font-body">
            <?php foreach ($participants as $p): ?>
              <tr class="hover:bg-surface-dark-alt/40 transition-colors">
                <td class="p-3.5 font-headline font-bold text-text-on-dark-heading"><?= e($p['full_name']) ?></td>
                <td class="p-3.5 text-text-on-dark-body"><?= e($p['institution']) ?></td>
                <td class="p-3.5 text-text-muted"><?= e($p['department']) ?> (<?= e($p['year_of_study']) ?>)</td>
                <td class="p-3.5 font-mono text-[11px] text-accent-silver"><?= e($p['mobile']) ?><br><?= e($p['email']) ?></td>
                <td class="p-3.5 text-center">
                  <span class="px-2.5 py-0.5 rounded text-[11px] font-bold font-mono bg-accent-gold/15 text-accent-gold border border-accent-gold/30">
                    <?= (int)$p['approved_events_count'] ?>
                  </span>
                </td>
                <td class="p-3.5 text-text-muted text-[11px]"><?= formatDate($p['created_at'], 'd M Y') ?></td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </div>
  <?php endif; ?>
</div>
