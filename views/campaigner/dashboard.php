<div>
  <!-- Header with Greeting & Action CTA -->
  <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 mb-6">
    <div>
      <div class="text-[10px] font-headline font-bold text-accent-gold uppercase tracking-widest mb-1">
        CAMPUS CAMPAIGNING HUB
      </div>
      <h1 class="font-headline font-extrabold text-2xl sm:text-3xl text-text-on-dark-heading tracking-tight">
        Welcome, <?= e($user['full_name']) ?>
      </h1>
      <p class="text-xs text-text-muted mt-1">
        Authorized Campaigner (@<?= e($user['username']) ?>) • Government College of Engineering, Karad
      </p>
    </div>

    <div class="flex items-center gap-2">
      <a href="<?= url('campaigner/registrations/new') ?>" class="px-5 py-2.5 bg-accent-gold hover:bg-accent-gold-light text-surface-dark-base rounded font-headline font-bold text-xs uppercase tracking-wider inline-flex items-center gap-1.5 transition-colors shadow-lg shadow-amber-950/40">
        <span class="material-symbols-outlined text-[18px]">person_add</span>
        <span>+ New Registration</span>
      </a>
    </div>
  </div>

  <!-- Live Metric Cards -->
  <div class="grid grid-cols-2 lg:grid-cols-4 gap-4 mb-8">
    <div class="bg-surface-card border border-border-dark p-5 rounded-xl">
      <div class="text-[10px] font-headline font-bold uppercase tracking-wider text-text-muted mb-1">Registrations Enrolled</div>
      <div class="font-headline font-extrabold text-2xl sm:text-3xl text-accent-gold"><?= number_format($metrics['total_created']) ?></div>
      <div class="text-[11px] text-text-muted mt-1">Participant event entries</div>
    </div>

    <div class="bg-surface-card border border-border-dark p-5 rounded-xl">
      <div class="text-[10px] font-headline font-bold uppercase tracking-wider text-text-muted mb-1">Confirmed &amp; Active</div>
      <div class="font-headline font-extrabold text-2xl sm:text-3xl text-emerald-400"><?= number_format($metrics['total_approved']) ?></div>
      <div class="text-[11px] text-text-muted mt-1">Confirmed symposium attendees</div>
    </div>

    <div class="bg-surface-card border border-border-dark p-5 rounded-xl">
      <div class="text-[10px] font-headline font-bold uppercase tracking-wider text-text-muted mb-1">Total Fee Collected</div>
      <div class="font-headline font-extrabold text-2xl sm:text-3xl text-text-on-dark-heading"><?= formatCurrency($metrics['total_collected']) ?></div>
      <div class="text-[11px] text-text-muted mt-1">Cash / UPI on-spot revenue</div>
    </div>

    <div class="bg-surface-card border border-border-dark p-5 rounded-xl">
      <div class="text-[10px] font-headline font-bold uppercase tracking-wider text-text-muted mb-1">Receipts Issued</div>
      <div class="font-headline font-extrabold text-2xl sm:text-3xl text-accent-silver"><?= number_format($metrics['total_receipts']) ?></div>
      <div class="text-[11px] text-text-muted mt-1">Official vouchers assigned</div>
    </div>
  </div>

  <!-- Main Modules Grid -->
  <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
    
    <!-- Left 2 Cols: Recent Registrations -->
    <div class="lg:col-span-2 bg-surface-card border border-border-dark rounded-xl overflow-hidden shadow-xl">
      <div class="p-4 sm:p-5 border-b border-border-dark flex items-center justify-between">
        <div class="flex items-center gap-2">
          <span class="material-symbols-outlined text-accent-gold text-[20px]">format_list_bulleted</span>
          <h2 class="font-headline font-bold text-sm text-text-on-dark-heading uppercase tracking-wider">Recent Registrations</h2>
        </div>
        <a href="<?= url('campaigner/registrations') ?>" class="text-xs text-accent-gold hover:underline">View All</a>
      </div>

      <?php if (empty($recentRegs)): ?>
        <div class="p-10 text-center text-text-muted text-xs">
          No registrations recorded yet. Click <strong>+ New Registration</strong> to register your first participant!
        </div>
      <?php else: ?>
        <!-- Mobile Card List for Recent Registrations -->
        <div class="sm:hidden divide-y divide-border-dark/60">
          <?php foreach ($recentRegs as $r): ?>
            <div class="p-4 space-y-2">
              <div class="flex items-center justify-between">
                <span class="font-mono font-bold text-accent-gold text-xs"><?= e($r['registration_code']) ?></span>
                <span class="px-2 py-0.5 rounded text-[9px] font-bold uppercase bg-emerald-500/10 text-emerald-400 border border-emerald-500/30">
                  <?= e($r['status']) ?>
                </span>
              </div>
              <div>
                <div class="font-headline font-semibold text-text-on-dark-heading text-xs"><?= e($r['participant_name']) ?></div>
                <div class="text-[11px] text-text-muted mt-0.5"><?= e($r['event_name']) ?></div>
              </div>
              <div class="flex items-center justify-between pt-1">
                <span class="font-bold text-text-on-dark-heading text-xs"><?= formatCurrency($r['fee_snapshot']) ?></span>
                <a href="<?= url('campaigner/registrations') ?>" class="text-[11px] text-accent-gold hover:underline">Details &rarr;</a>
              </div>
            </div>
          <?php endforeach; ?>
        </div>

        <!-- Desktop Table View -->
        <div class="hidden sm:block overflow-x-auto">
          <table class="w-full text-left border-collapse text-xs">
            <thead>
              <tr class="bg-surface-dark-alt/60 border-b border-border-dark text-[10px] font-headline font-bold uppercase tracking-wider text-text-muted">
                <th class="p-3">Reg Code</th>
                <th class="p-3">Participant</th>
                <th class="p-3">Event</th>
                <th class="p-3">Fee</th>
                <th class="p-3">Status</th>
              </tr>
            </thead>
            <tbody class="divide-y divide-border-dark/60 font-body">
              <?php foreach ($recentRegs as $r): ?>
                <tr class="hover:bg-surface-dark-alt/40 transition-colors">
                  <td class="p-3 font-mono font-bold text-accent-gold">
                    <?= e($r['registration_code']) ?>
                  </td>
                  <td class="p-3 font-headline font-semibold text-text-on-dark-heading">
                    <?= e($r['participant_name']) ?>
                  </td>
                  <td class="p-3 text-text-muted">
                    <?= e($r['event_name']) ?>
                  </td>
                  <td class="p-3 font-bold text-text-on-dark-heading">
                    <?= formatCurrency($r['fee_snapshot']) ?>
                  </td>
                  <td class="p-3">
                    <span class="px-2 py-0.5 rounded text-[10px] font-bold uppercase bg-emerald-500/10 text-emerald-400 border border-emerald-500/30">
                      <?= e($r['status']) ?>
                    </span>
                  </td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      <?php endif; ?>
    </div>

    <!-- Right Col: Quick Actions & Recent Receipts -->
    <div class="space-y-6">
      <!-- Quick Action Card -->
      <div class="bg-surface-card border border-border-dark rounded-xl p-5 shadow-xl">
        <h3 class="font-headline font-bold text-sm text-text-on-dark-heading uppercase tracking-wider mb-3">
          Campaigner Actions
        </h3>
        <div class="space-y-2 text-xs">
          <a href="<?= url('campaigner/registrations/new') ?>" class="w-full p-3 rounded-lg bg-accent-gold/10 hover:bg-accent-gold hover:text-surface-dark-base text-accent-gold border border-accent-gold/30 font-headline font-bold flex items-center justify-between transition-all">
            <span>+ Enroll Participant</span>
            <span class="material-symbols-outlined text-[18px]">arrow_forward</span>
          </a>
          <a href="<?= url('campaigner/receipts') ?>" class="w-full p-3 rounded-lg bg-surface-dark-alt hover:bg-surface-dark-base text-text-on-dark-heading border border-border-dark font-headline font-medium flex items-center justify-between transition-all">
            <span>View Issued Receipts</span>
            <span class="material-symbols-outlined text-[18px]">receipt_long</span>
          </a>
          <a href="<?= url('campaigner/participants') ?>" class="w-full p-3 rounded-lg bg-surface-dark-alt hover:bg-surface-dark-base text-text-on-dark-heading border border-border-dark font-headline font-medium flex items-center justify-between transition-all">
            <span>Search Participant Directory</span>
            <span class="material-symbols-outlined text-[18px]">badge</span>
          </a>
        </div>
      </div>

      <!-- Recently Issued Receipts list -->
      <div class="bg-surface-card border border-border-dark rounded-xl p-5 shadow-xl">
        <div class="flex items-center justify-between mb-3">
          <h3 class="font-headline font-bold text-sm text-text-on-dark-heading uppercase tracking-wider">
            Latest Receipts
          </h3>
          <a href="<?= url('campaigner/receipts') ?>" class="text-[11px] text-accent-gold hover:underline">All</a>
        </div>

        <?php if (empty($recentReceipts)): ?>
          <div class="text-xs text-text-muted py-4 text-center">
            No receipts issued yet.
          </div>
        <?php else: ?>
          <div class="space-y-2">
            <?php foreach ($recentReceipts as $rec): ?>
              <div class="p-2.5 rounded bg-surface-dark-base border border-border-dark flex items-center justify-between text-xs">
                <div>
                  <div class="font-mono font-bold text-accent-gold"><?= e($rec['receipt_number']) ?></div>
                  <div class="text-text-on-dark-heading font-medium"><?= e($rec['participant_name']) ?></div>
                </div>
                <div class="text-right">
                  <div class="font-bold text-text-on-dark-heading"><?= formatCurrency($rec['total_amount']) ?></div>
                  <a href="<?= url('receipt/' . $rec['id'] . '/print') ?>" target="_blank" class="text-[11px] text-accent-silver hover:text-accent-gold flex items-center gap-0.5 justify-end mt-0.5">
                    <span>Print</span>
                    <span class="material-symbols-outlined text-[14px]">open_in_new</span>
                  </a>
                </div>
              </div>
            <?php endforeach; ?>
          </div>
        <?php endif; ?>
      </div>
    </div>

  </div>
</div>
