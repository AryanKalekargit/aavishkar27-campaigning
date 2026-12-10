<div class="max-w-4xl mx-auto py-1 sm:py-2 pb-24 sm:pb-4">

  <!-- Header -->
  <div class="mb-4 sm:mb-6">
    <div class="text-[10px] font-headline font-bold text-accent-gold uppercase tracking-widest mb-0.5">
      MOBILE OPERATIONAL WORKSTATION
    </div>
    <h1 class="font-headline font-extrabold text-2xl sm:text-3xl text-text-on-dark-heading tracking-tight leading-tight">
      New Campaign Registration
    </h1>
    <p class="text-xs text-text-muted mt-1 leading-relaxed">
      Quick registration on campus: select one or more events, record fee, and instantly generate individual receipts with WhatsApp links.
    </p>
  </div>

  <form action="<?= url('campaigner/registrations/new') ?>" method="POST" id="campRegForm" class="space-y-4 sm:space-y-6">
    <?= csrf_field() ?>

    <!-- STEP 1: PARTICIPANT CREDENTIALS -->
    <div class="bg-surface-card border border-border-dark rounded-xl p-4 sm:p-6 shadow-xl">
      <div class="flex items-center justify-between pb-3 sm:pb-4 border-b border-border-dark mb-4">
        <div class="flex items-center gap-2.5">
          <span class="w-6 h-6 rounded bg-accent-gold/15 text-accent-gold text-xs font-headline font-bold flex items-center justify-center border border-accent-gold/30">1</span>
          <h2 class="font-headline font-bold text-sm sm:text-base text-text-on-dark-heading">Participant Details</h2>
        </div>
        <span class="text-[10px] font-mono text-accent-silver hidden sm:inline-block">Deduplication Hash Active</span>
      </div>

      <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 gap-3.5 sm:gap-4 text-xs">
        <div>
          <label class="block font-headline font-semibold text-text-on-dark-heading uppercase tracking-wider mb-1" for="full_name">
            Full Name <span class="text-rose-400">*</span>
          </label>
          <input type="text" id="full_name" name="full_name" autocapitalize="words" autocomplete="name" class="w-full bg-surface-dark-base border border-border-dark rounded px-3.5 py-3 sm:py-2.5 text-sm sm:text-xs text-text-on-dark-heading placeholder-text-muted focus:border-accent-gold focus:ring-1 focus:ring-accent-gold outline-none" placeholder="e.g. Atharva Santosh Patil" required>
        </div>

        <div>
          <label class="block font-headline font-semibold text-text-on-dark-heading uppercase tracking-wider mb-1" for="mobile">
            Mobile Number (10 digits) <span class="text-rose-400">*</span>
          </label>
          <input type="tel" id="mobile" name="mobile" inputmode="numeric" autocomplete="tel" class="w-full bg-surface-dark-base border border-border-dark rounded px-3.5 py-3 sm:py-2.5 text-sm sm:text-xs text-text-on-dark-heading placeholder-text-muted focus:border-accent-gold focus:ring-1 focus:ring-accent-gold outline-none font-mono" placeholder="9876543210" pattern="[0-9]{10}" maxlength="10" required>
        </div>

        <div>
          <label class="block font-headline font-semibold text-text-on-dark-heading uppercase tracking-wider mb-1" for="email">
            Email Address <span class="text-text-muted font-normal text-[11px] lowercase">(optional)</span>
          </label>
          <input type="email" id="email" name="email" inputmode="email" autocomplete="email" class="w-full bg-surface-dark-base border border-border-dark rounded px-3.5 py-3 sm:py-2.5 text-sm sm:text-xs text-text-on-dark-heading placeholder-text-muted focus:border-accent-gold focus:ring-1 focus:ring-accent-gold outline-none" placeholder="participant@college.edu (optional)">
        </div>

        <div>
          <label class="block font-headline font-semibold text-text-on-dark-heading uppercase tracking-wider mb-1" for="institution">
            College / Institution <span class="text-rose-400">*</span>
          </label>
          <input type="text" id="institution" name="institution" autocapitalize="words" class="w-full bg-surface-dark-base border border-border-dark rounded px-3.5 py-3 sm:py-2.5 text-sm sm:text-xs text-text-on-dark-heading placeholder-text-muted focus:border-accent-gold focus:ring-1 focus:ring-accent-gold outline-none" placeholder="e.g. Govt. College of Engg, Karad" required>
        </div>

        <div>
          <label class="block font-headline font-semibold text-text-on-dark-heading uppercase tracking-wider mb-1" for="department">
            Department / Branch <span class="text-rose-400">*</span>
          </label>
          <input type="text" id="department" name="department" autocapitalize="words" class="w-full bg-surface-dark-base border border-border-dark rounded px-3.5 py-3 sm:py-2.5 text-sm sm:text-xs text-text-on-dark-heading placeholder-text-muted focus:border-accent-gold focus:ring-1 focus:ring-accent-gold outline-none" placeholder="e.g. Computer Science / Mechanical" required>
        </div>

        <div>
          <label class="block font-headline font-semibold text-text-on-dark-heading uppercase tracking-wider mb-1" for="year_of_study">
            Year of Study <span class="text-rose-400">*</span>
          </label>
          <select id="year_of_study" name="year_of_study" class="w-full bg-surface-dark-base border border-border-dark rounded px-3 py-3 sm:py-2.5 text-sm sm:text-xs text-text-on-dark-heading focus:border-accent-gold focus:ring-1 focus:ring-accent-gold outline-none" required>
            <option value="">-- Select Year --</option>
            <option value="First Year (FE)">First Year (FE)</option>
            <option value="Second Year (SE)">Second Year (SE)</option>
            <option value="Third Year (TE)" selected>Third Year (TE)</option>
            <option value="Final Year (BE/B.Tech)">Final Year (BE/B.Tech)</option>
            <option value="Postgraduate (ME/M.Tech/MCA)">Postgraduate (ME/M.Tech/MCA)</option>
            <option value="Polytechnic Diploma">Polytechnic Diploma</option>
          </select>
        </div>
      </div>
    </div>

    <!-- STEP 2: SELECT EVENTS (15 FIXED ORDER EVENTS) -->
    <div class="bg-surface-card border border-border-dark rounded-xl p-4 sm:p-6 shadow-xl">
      <div class="flex items-center justify-between pb-3 sm:pb-4 border-b border-border-dark mb-4 gap-2">
        <div class="flex items-center gap-2.5">
          <span class="w-6 h-6 rounded bg-accent-gold/15 text-accent-gold text-xs font-headline font-bold flex items-center justify-center border border-accent-gold/30">2</span>
          <div>
            <h2 class="font-headline font-bold text-sm sm:text-base text-text-on-dark-heading">Select Events (Tap to Enroll)</h2>
            <p class="text-[11px] text-text-muted">Tap any event card. Distinct receipts and registration IDs generated per event.</p>
          </div>
        </div>

        <div class="flex items-center gap-2">
          <span id="selectedCountBadge" class="px-2.5 py-1 rounded bg-surface-dark-alt text-accent-gold border border-accent-gold/30 font-headline font-bold text-xs uppercase">
            0 Selected
          </span>
          <span id="totalFeeDisplay" class="font-headline font-extrabold text-lg sm:text-xl text-accent-gold">
            ₹0.00
          </span>
        </div>
      </div>

      <!-- Quick Filter Pills for Fast Mobile Selection -->
      <div class="flex items-center gap-2 overflow-x-auto whitespace-nowrap scrollbar-none py-1 mb-3 text-xs" id="eventCatFilterPills">
        <button type="button" onclick="filterEvents('all', this)" class="cat-pill px-3 py-1.5 rounded-full font-headline font-bold text-xs uppercase tracking-wider bg-accent-gold text-surface-dark-base border border-accent-gold transition-all active:scale-95 shadow-sm">
          All (15)
        </button>
        <button type="button" onclick="filterEvents('aakriti', this)" class="cat-pill px-3 py-1.5 rounded-full font-headline font-semibold text-xs uppercase tracking-wider bg-surface-dark-base text-accent-gold border border-accent-gold/40 hover:bg-accent-gold/10 transition-all active:scale-95">
          Aakriti (Technical)
        </button>
        <button type="button" onclick="filterEvents('aarohan', this)" class="cat-pill px-3 py-1.5 rounded-full font-headline font-semibold text-xs uppercase tracking-wider bg-surface-dark-base text-accent-silver border border-accent-silver/40 hover:bg-accent-silver/10 transition-all active:scale-95">
          Aarohan (Non-Tech)
        </button>
        <button type="button" onclick="filterEvents('aavinya', this)" class="cat-pill px-3 py-1.5 rounded-full font-headline font-semibold text-xs uppercase tracking-wider bg-surface-dark-base text-accent-bronze border border-accent-bronze/40 hover:bg-accent-bronze/10 transition-all active:scale-95">
          Aavinya (Open Events)
        </button>
      </div>

      <!-- Events List (Optimized for Mobile Touch) -->
      <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-3" id="eventsCheckboxGrid">
        <?php foreach ($events as $event): ?>
          <?php
            $isTech = stripos($event['category'], 'aakriti') !== false;
            $isNonTech = stripos($event['category'], 'aarohan') !== false;
            $catBadgeColor = $isTech ? 'text-accent-gold border-accent-gold/30 bg-accent-gold/10' : ($isNonTech ? 'text-accent-silver border-accent-silver/30 bg-accent-silver/10' : 'text-accent-bronze border-accent-bronze/30 bg-accent-bronze/10');
            $catSlug = $isTech ? 'aakriti' : ($isNonTech ? 'aarohan' : 'aavinya');
            $minT = (int)($event['min_team'] ?? 1);
            $maxT = (int)($event['max_team'] ?? 1);
            $feeModel = $event['fee_model'] ?? 'per_team';
            $baseFee = (float)$event['fee'];
            // Initial default fee calculation
            $initFee = ($feeModel === 'per_person') ? ($baseFee * $minT) : $baseFee;
          ?>
          <div onclick="toggleCard(this)" data-cat="<?= $catSlug ?>" class="event-pick-card relative flex flex-col justify-between p-3.5 sm:p-4 rounded-lg bg-surface-dark-base border border-border-dark hover:border-accent-gold/50 cursor-pointer transition-all select-none active:scale-[0.99] touch-manipulation">
            <div>
              <div class="flex items-center justify-between mb-2">
                <span class="px-2 py-0.5 rounded text-[10px] font-headline font-semibold uppercase border <?= $catBadgeColor ?>">
                  <?= e($event['category']) ?>
                </span>
                <div class="text-right">
                  <span class="font-headline font-extrabold text-sm sm:text-base text-accent-gold card-price-tag" id="card_price_<?= $event['id'] ?>">
                    <?= formatCurrency($initFee) ?>
                  </span>
                  <?php if ($feeModel === 'per_person' && $maxT > 1): ?>
                    <span class="block text-[9px] text-text-muted font-normal leading-tight">(₹<?= (int)$baseFee ?>/head)</span>
                  <?php elseif ($maxT > 1): ?>
                    <span class="block text-[9px] text-text-muted font-normal leading-tight">(Flat Team Fee)</span>
                  <?php endif; ?>
                </div>
              </div>

              <div class="flex items-start justify-between gap-2">
                <div>
                  <h3 class="font-headline font-bold text-sm sm:text-base text-text-on-dark-heading leading-snug">
                    <?= e($event['name']) ?>
                  </h3>
                  <div class="text-[10px] font-mono text-text-muted mt-0.5">
                    <?= e($event['code']) ?>
                  </div>
                </div>
                <!-- Custom Toggled Checkmark Indicator -->
                <div class="check-indicator w-6 h-6 rounded flex items-center justify-center border border-border-dark bg-surface-dark-alt flex-shrink-0 transition-all mt-0.5">
                  <span class="material-symbols-outlined text-[16px] text-accent-gold opacity-0 check-icon">check</span>
                </div>
              </div>

              <p class="text-[11px] text-text-muted line-clamp-2 leading-relaxed mt-2 mb-3">
                <?= e($event['description']) ?>
              </p>
            </div>

            <div>
              <div class="pt-2 border-t border-border-dark/60 flex items-center justify-between text-[11px] text-text-muted">
                <span class="flex items-center gap-1 truncate max-w-[190px]">
                  <span class="material-symbols-outlined text-[14px] text-accent-gold">location_on</span>
                  <span class="truncate"><?= e($event['venue'] ?? 'Campus') ?></span>
                </span>
                <span class="font-mono text-accent-silver flex-shrink-0">
                  <?php
                    echo $minT === $maxT ? ($minT === 1 ? 'Solo' : $minT . 'P') : $minT . '-' . $maxT . 'P';
                  ?>
                </span>
              </div>

              <!-- DYNAMIC TEAM SIZE & TEAMMATES CUSTOMIZER (Revealed when card is selected) -->
              <div class="team-meta-container hidden mt-3 pt-3 border-t border-border-dark/70" onclick="event.stopPropagation();">
                <?php if ($minT < $maxT): ?>
                  <div class="mb-2.5">
                    <div class="flex items-center justify-between mb-1.5">
                      <label class="text-[10px] font-headline font-bold text-accent-gold uppercase tracking-wider">
                        Team Size / Attendees:
                      </label>
                      <?php if ($feeModel === 'per_person'): ?>
                        <span class="text-[10px] font-mono text-text-muted">₹<?= (int)$baseFee ?> × <span class="calc-multiplier"><?= $minT ?></span></span>
                      <?php else: ?>
                        <span class="text-[10px] font-mono text-emerald-400">Strictly Flat Fee</span>
                      <?php endif; ?>
                    </div>
                    <div class="flex items-center gap-1.5 flex-wrap">
                      <?php for ($s = $minT; $s <= $maxT; $s++): ?>
                        <?php
                          $isDefault = ($s === $minT);
                          $sizePrice = ($feeModel === 'per_person') ? ($s * $baseFee) : $baseFee;
                          $btnText = ($feeModel === 'per_person') ? "{$s}P (₹{$sizePrice})" : "{$s} Members";
                        ?>
                        <button type="button"
                                onclick="selectTeamSize(this, <?= $event['id'] ?>, <?= $s ?>, <?= $baseFee ?>, '<?= $feeModel ?>')"
                                class="team-size-pill px-2.5 py-1 text-[11px] font-headline rounded border transition-all <?= $isDefault ? 'bg-accent-gold text-surface-dark-base font-bold border-accent-gold shadow-sm' : 'bg-surface-dark-alt text-text-on-dark-body font-medium border-border-dark hover:border-accent-gold/50' ?>"
                                data-size="<?= $s ?>">
                          <?= $btnText ?>
                        </button>
                      <?php endfor; ?>
                    </div>
                    <input type="hidden" name="team_sizes[<?= $event['id'] ?>]" id="team_size_input_<?= $event['id'] ?>" value="<?= $minT ?>">
                  </div>
                <?php else: ?>
                  <input type="hidden" name="team_sizes[<?= $event['id'] ?>]" value="<?= $minT ?>">
                <?php endif; ?>

                <?php if ($maxT > 1): ?>
                  <div class="mt-2">
                    <label class="block text-[10px] font-headline font-semibold text-text-muted mb-1">
                      Teammate / Co-participant Name(s) (optional):
                    </label>
                    <input type="text"
                           name="teammates[<?= $event['id'] ?>]"
                           placeholder="e.g. Rahul Patil, Priya Shinde"
                           class="w-full bg-surface-dark-alt border border-border-dark focus:border-accent-gold rounded px-2.5 py-1.5 text-xs text-text-on-dark-heading placeholder-text-muted/60 outline-none font-sans"
                           onclick="event.stopPropagation();">
                  </div>
                <?php endif; ?>
              </div>
            </div>

            <!-- Hidden Input Triggered by Card Tap -->
            <input type="checkbox" name="events[]" value="<?= e($event['id']) ?>" data-fee="<?= $initFee ?>" data-name="<?= e($event['name']) ?>" id="checkbox_ev_<?= $event['id'] ?>" class="event-checkbox sr-only" onclick="event.stopPropagation();">
          </div>
        <?php endforeach; ?>
      </div>
    </div>

    <!-- STEP 3: PAYMENT COLLECTION & DIRECT ISSUANCE -->
    <div class="bg-surface-card border border-border-dark rounded-xl p-4 sm:p-6 shadow-xl">
      <div class="flex flex-col sm:flex-row sm:items-center justify-between pb-3 sm:pb-4 border-b border-border-dark mb-4 gap-1">
        <div class="flex items-center gap-2.5">
          <span class="w-6 h-6 rounded bg-accent-gold/15 text-accent-gold text-xs font-headline font-bold flex items-center justify-center border border-accent-gold/30">3</span>
          <h2 class="font-headline font-bold text-sm sm:text-base text-text-on-dark-heading">Payment Collection</h2>
        </div>
        <span class="text-xs font-headline font-bold text-accent-gold">Campaigner: <?= e($user['full_name']) ?></span>
      </div>

      <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5 sm:gap-4 text-xs mb-4">
        <div>
          <label class="block font-headline font-semibold text-text-on-dark-heading uppercase tracking-wider mb-1" for="payment_method">
            Payment Mode Collected <span class="text-rose-400">*</span>
          </label>
          <select name="payment_method" id="payment_method" class="w-full bg-surface-dark-base border border-border-dark rounded px-3 py-3 sm:py-2.5 text-sm sm:text-xs text-text-on-dark-heading focus:border-accent-gold focus:ring-1 focus:ring-accent-gold outline-none font-headline font-medium" required>
            <option value="Cash" selected>Cash (On-Spot Handover)</option>
            <option value="UPI">UPI (Direct QR Transfer)</option>
            <option value="Demand Draft">Demand Draft (Institute DD)</option>
          </select>
        </div>

        <div>
          <label class="block font-headline font-semibold text-text-on-dark-heading uppercase tracking-wider mb-1" for="payment_reference">
            Transaction / UTR Reference
          </label>
          <input type="text" id="payment_reference" name="payment_reference" class="w-full bg-surface-dark-base border border-border-dark rounded px-3.5 py-3 sm:py-2.5 text-sm sm:text-xs text-text-on-dark-heading placeholder-text-muted focus:border-accent-gold focus:ring-1 focus:ring-accent-gold outline-none font-mono" placeholder="Leave blank to auto-generate desk transaction code">
        </div>
      </div>

      <div class="p-3.5 rounded-lg bg-surface-dark-base border border-border-dark flex items-start gap-3 mb-6">
        <input type="checkbox" name="issue_instant_receipt" value="1" id="issue_instant_receipt" checked class="mt-0.5 w-5 h-5 rounded text-accent-gold bg-surface-card border-border-dark focus:ring-accent-gold cursor-pointer">
        <label for="issue_instant_receipt" class="cursor-pointer">
          <div class="font-headline font-bold text-xs sm:text-sm text-text-on-dark-heading">
            Issue Official Receipt Vouchers Instantly
          </div>
          <div class="text-[11px] text-text-muted leading-relaxed mt-0.5">
            Immediately creates official vouchers with verification QR codes under your authorized account (<strong><?= e($user['full_name']) ?></strong>) and opens the 1-click WhatsApp delivery hub.
          </div>
        </label>
      </div>

      <!-- Desktop Submit Button -->
      <div class="hidden sm:flex justify-end">
        <button type="submit" id="submitRegBtn" class="px-8 py-3.5 bg-accent-gold hover:bg-accent-gold-light text-surface-dark-base font-headline font-bold text-xs uppercase tracking-wider rounded transition-all inline-flex items-center gap-2 shadow-xl shadow-amber-950/30 active:scale-95">
          <span class="material-symbols-outlined text-[18px]">how_to_reg</span>
          <span>Confirm &amp; Generate Receipts</span>
        </button>
      </div>
    </div>

  </form>

  <!-- MOBILE STICKY BOTTOM ACTION STRIP (Floats above mobile bottom nav) -->
  <div class="sm:hidden fixed bottom-[57px] inset-x-0 z-30 bg-[#0E1015]/95 backdrop-blur-md border-t border-border-dark px-4 py-2.5 flex items-center justify-between shadow-2xl">
    <div>
      <span id="mobileSelectedCount" class="text-[11px] text-text-muted block">0 events selected</span>
      <span id="mobileTotalFee" class="font-headline font-extrabold text-base text-accent-gold leading-none">₹0.00</span>
    </div>
    <button type="button" onclick="submitMobileForm()" class="px-5 py-2.5 bg-accent-gold hover:bg-accent-gold-light text-surface-dark-base font-headline font-bold text-xs uppercase tracking-wider rounded inline-flex items-center gap-1.5 shadow-lg shadow-amber-950/40 active:scale-95 transition-all">
      <span class="material-symbols-outlined text-[16px]">how_to_reg</span>
      <span>Generate</span>
    </button>
  </div>

</div>

<script>
function filterEvents(category, btnEl) {
  document.querySelectorAll('#eventCatFilterPills .cat-pill').forEach(b => {
    b.classList.remove('bg-accent-gold', 'text-surface-dark-base', 'font-bold');
    b.classList.add('bg-surface-dark-base', 'font-semibold');
  });
  btnEl.classList.remove('bg-surface-dark-base', 'font-semibold');
  btnEl.classList.add('bg-accent-gold', 'text-surface-dark-base', 'font-bold');

  const cards = document.querySelectorAll('.event-pick-card');
  cards.forEach(card => {
    const cardCat = card.getAttribute('data-cat') || '';
    if (category === 'all' || cardCat === category) {
      card.style.display = '';
    } else {
      card.style.display = 'none';
    }
  });
}

function toggleCard(cardEl) {
  const checkbox = cardEl.querySelector('.event-checkbox');
  checkbox.checked = !checkbox.checked;
  updateCardVisual(cardEl, checkbox.checked);
  updateTotal();
}

function updateCardVisual(cardEl, isChecked) {
  const checkIndicator = cardEl.querySelector('.check-indicator');
  const checkIcon = cardEl.querySelector('.check-icon');
  const metaContainer = cardEl.querySelector('.team-meta-container');

  if (isChecked) {
    cardEl.classList.add('border-accent-gold', 'bg-accent-gold/10', 'ring-1', 'ring-accent-gold');
    cardEl.classList.remove('border-border-dark', 'bg-surface-dark-base');
    checkIndicator.classList.add('bg-accent-gold', 'border-accent-gold');
    checkIndicator.classList.remove('bg-surface-dark-alt', 'border-border-dark');
    checkIcon.classList.remove('opacity-0');
    checkIcon.classList.add('text-surface-dark-base');
    if (metaContainer) metaContainer.classList.remove('hidden');
  } else {
    cardEl.classList.remove('border-accent-gold', 'bg-accent-gold/10', 'ring-1', 'ring-accent-gold');
    cardEl.classList.add('border-border-dark', 'bg-surface-dark-base');
    checkIndicator.classList.remove('bg-accent-gold', 'border-accent-gold');
    checkIndicator.classList.add('bg-surface-dark-alt', 'border-border-dark');
    checkIcon.classList.add('opacity-0');
    checkIcon.classList.remove('text-surface-dark-base');
    if (metaContainer) metaContainer.classList.add('hidden');
  }
}

function selectTeamSize(btnEl, eventId, size, baseFee, feeModel) {
  const container = btnEl.closest('.team-meta-container');
  if (container) {
    container.querySelectorAll('.team-size-pill').forEach(b => {
      b.classList.remove('bg-accent-gold', 'text-surface-dark-base', 'font-bold', 'border-accent-gold', 'shadow-sm');
      b.classList.add('bg-surface-dark-alt', 'text-text-on-dark-body', 'font-medium', 'border-border-dark');
    });
  }
  btnEl.classList.remove('bg-surface-dark-alt', 'text-text-on-dark-body', 'font-medium', 'border-border-dark');
  btnEl.classList.add('bg-accent-gold', 'text-surface-dark-base', 'font-bold', 'border-accent-gold', 'shadow-sm');

  // Update hidden input
  const inputEl = document.getElementById('team_size_input_' + eventId);
  if (inputEl) inputEl.value = size;

  // Calculate new fee for this card
  let newFee = (feeModel === 'per_person') ? (baseFee * size) : baseFee;

  // Update price tag
  const priceTag = document.getElementById('card_price_' + eventId);
  if (priceTag) priceTag.innerText = '₹' + newFee.toFixed(2);

  // Update multiplier if per_person
  if (container) {
    const mult = container.querySelector('.calc-multiplier');
    if (mult) mult.innerText = size;
  }

  // Update checkbox data-fee
  const cb = document.getElementById('checkbox_ev_' + eventId);
  if (cb) {
    cb.setAttribute('data-fee', newFee);
  }

  updateTotal();
}

function updateTotal() {
  const checkboxes = document.querySelectorAll('.event-checkbox');
  const countBadge = document.getElementById('selectedCountBadge');
  const feeDisplay = document.getElementById('totalFeeDisplay');
  const mobileCount = document.getElementById('mobileSelectedCount');
  const mobileFee = document.getElementById('mobileTotalFee');

  let count = 0;
  let total = 0;

  checkboxes.forEach(cb => {
    if (cb.checked) {
      count++;
      total += parseFloat(cb.getAttribute('data-fee') || 0);
    }
  });

  const countStr = count + ' Selected';
  const feeStr = '₹' + total.toFixed(2);

  if (countBadge) countBadge.innerText = countStr;
  if (feeDisplay) feeDisplay.innerText = feeStr;
  if (mobileCount) mobileCount.innerText = count + ' event' + (count === 1 ? '' : 's') + ' selected';
  if (mobileFee) mobileFee.innerText = feeStr;
}

function submitMobileForm() {
  const form = document.getElementById('campRegForm');
  // Check if at least one event is selected
  const checkedEvents = document.querySelectorAll('.event-checkbox:checked');
  if (checkedEvents.length === 0) {
    alert('Please select at least one event to register the participant.');
    document.getElementById('eventsCheckboxGrid').scrollIntoView({ behavior: 'smooth' });
    return;
  }
  form.requestSubmit();
}

document.addEventListener('DOMContentLoaded', function() {
  updateTotal();
});
</script>
