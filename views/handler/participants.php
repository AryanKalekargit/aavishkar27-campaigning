<div>
  <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 1rem; margin-bottom: 1.5rem;">
    <div>
      <div class="label-tracking" style="color: var(--gold-primary); margin-bottom: 0.25rem;">CANONICAL MASTER REGISTER</div>
      <h1>Central Participant Register</h1>
      <p>Single source of truth for all confirmed symposium attendees (Campaigner + Online).</p>
    </div>
    <div style="display: flex; gap: 0.75rem;">
      <a href="<?= url('export/participants') ?>" class="btn btn-surface btn-sm">
        <svg style="width:14px;height:14px;" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M3 17a1 1 0 011-1h12a1 1 0 110 2H4a1 1 0 01-1-1zm3.293-7.707a1 1 0 011.414 0L9 10.586V3a1 1 0 112 0v7.586l1.293-1.293a1 1 0 111.414 1.414l-3 3a1 1 0 01-1.414 0l-3-3a1 1 0 010-1.414z" clip-rule="evenodd"></path></svg>
        Export Register (CSV)
      </a>
    </div>
  </div>

  <!-- Filter & Search Controls -->
  <div class="panel" style="margin-bottom: 1.5rem;">
    <div class="panel-body" style="padding: 1.25rem;">
      <form action="<?= url('handler/participants') ?>" method="GET" style="display: grid; grid-template-columns: repeat(auto-fit, minmax(180px, 1fr)); gap: 1rem; align-items: flex-end;">
        <div>
          <label class="form-label">Search Keyword</label>
          <input type="text" name="search" class="form-control" placeholder="Reg ID, name, receipt, phone..." value="<?= e($filters['search'] ?? '') ?>">
        </div>

        <div>
          <label class="form-label">Symposium Event</label>
          <select name="event_id" class="form-control">
            <option value="">-- All Events --</option>
            <?php foreach ($events as $ev): ?>
              <option value="<?= e($ev['id']) ?>" <?= ($filters['event_id'] ?? '') == $ev['id'] ? 'selected' : '' ?>><?= e($ev['name']) ?></option>
            <?php endforeach; ?>
          </select>
        </div>

        <div>
          <label class="form-label">Registration Route</label>
          <select name="route" class="form-control">
            <option value="">-- All Routes --</option>
            <option value="campaigner" <?= ($filters['route'] ?? '') === 'campaigner' ? 'selected' : '' ?>>Campaigner-Assisted</option>
            <option value="online" <?= ($filters['route'] ?? '') === 'online' ? 'selected' : '' ?>>Online Self-Service</option>
          </select>
        </div>

        <div>
          <label class="form-label">Institution</label>
          <input type="text" name="institution" class="form-control" placeholder="Filter by college..." value="<?= e($filters['institution'] ?? '') ?>">
        </div>

        <div>
          <label class="form-label">Sort Order</label>
          <select name="sort" class="form-control">
            <option value="date_desc" <?= ($filters['sort'] ?? '') === 'date_desc' ? 'selected' : '' ?>>Newest First</option>
            <option value="date_asc" <?= ($filters['sort'] ?? '') === 'date_asc' ? 'selected' : '' ?>>Oldest First</option>
            <option value="name_asc" <?= ($filters['sort'] ?? '') === 'name_asc' ? 'selected' : '' ?>>Participant Name (A-Z)</option>
            <option value="event_asc" <?= ($filters['sort'] ?? '') === 'event_asc' ? 'selected' : '' ?>>Event Name</option>
          </select>
        </div>

        <div style="display: flex; gap: 0.5rem;">
          <button type="submit" class="btn btn-gold btn-sm" style="flex: 1;">Apply</button>
          <a href="<?= url('handler/participants') ?>" class="btn btn-surface btn-sm">Reset</a>
        </div>
      </form>
    </div>
  </div>

  <!-- Master Register Table -->
  <div class="panel">
    <div class="panel-header">
      <div class="panel-title">
        <span>Approved Event Entries</span>
        <span class="badge-tag gold"><?= number_format($totalCount) ?> Total Rows</span>
      </div>
    </div>
    <div class="panel-body" style="padding: 0;">
      <?php if (empty($registrations)): ?>
        <div style="padding: 3.5rem; text-align: center; color: var(--text-muted);">
          No registered entries match your search criteria.
        </div>
      <?php else: ?>
        <div class="table-responsive">
          <table class="table-custom">
            <thead>
              <tr>
                <th>Registration Code</th>
                <th>Participant</th>
                <th>Institution & Branch</th>
                <th>Contact</th>
                <th>Event</th>
                <th>Route</th>
                <th>Receipt No</th>
                <th>Officer / Issuer</th>
                <th>Enrolled Date</th>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($registrations as $r): ?>
                <tr>
                  <td style="font-family: monospace; color: var(--gold-primary); font-weight: 700;"><?= e($r['registration_code']) ?></td>
                  <td style="font-weight: 700; color: #FFF;"><?= e($r['participant_name']) ?></td>
                  <td style="font-size: 0.85rem;">
                    <div><?= e($r['institution']) ?></div>
                    <div style="font-size: 0.75rem; color: var(--silver-metallic);"><?= e($r['department']) ?> (<?= e($r['year_of_study']) ?>)</div>
                  </td>
                  <td style="font-size: 0.8rem; font-family: monospace; color: var(--text-supporting);">
                    <?= e($r['mobile']) ?><br><?= e($r['email']) ?>
                  </td>
                  <td>
                    <div style="font-weight: 600; color: #FFF;"><?= e($r['event_name']) ?></div>
                    <div style="font-size: 0.75rem; color: var(--silver-metallic);"><?= e($r['event_category']) ?></div>
                  </td>
                  <td>
                    <span class="badge-tag <?= $r['route'] === 'campaigner' ? 'gold' : 'neutral' ?>">
                      <?= ucfirst(e($r['route'])) ?>
                    </span>
                  </td>
                  <td>
                    <?php if (!empty($r['receipt_number'])): ?>
                      <a href="<?= url('handler/receipts/' . $r['receipt_id']) ?>" style="font-family: monospace; color: var(--gold-primary); text-decoration: none; font-weight: 600;">
                        <?= e($r['receipt_number']) ?>
                      </a>
                    <?php else: ?>
                      <span style="color: var(--text-muted);">—</span>
                    <?php endif; ?>
                  </td>
                  <td style="font-size: 0.82rem; color: var(--text-supporting);"><?= e($r['handler_or_campaigner_name'] ?? 'System') ?></td>
                  <td style="font-size: 0.82rem; color: var(--text-muted);"><?= formatDate($r['created_at'], 'd M Y') ?></td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>

        <!-- Pagination -->
        <?php if ($totalPages > 1): ?>
          <div class="panel-footer">
            <div style="font-size: 0.85rem; color: var(--text-muted);">
              Page <?= $page ?> of <?= $totalPages ?> (<?= $totalCount ?> entries)
            </div>
            <div style="display: flex; gap: 0.5rem;">
              <?php if ($page > 1): ?>
                <a href="<?= url('handler/participants') ?>?p=<?= $page - 1 ?>&search=<?= urlencode($filters['search'] ?? '') ?>&event_id=<?= urlencode($filters['event_id'] ?? '') ?>&route=<?= urlencode($filters['route'] ?? '') ?>" class="btn btn-surface btn-sm">Previous</a>
              <?php endif; ?>
              <?php if ($page < $totalPages): ?>
                <a href="<?= url('handler/participants') ?>?p=<?= $page + 1 ?>&search=<?= urlencode($filters['search'] ?? '') ?>&event_id=<?= urlencode($filters['event_id'] ?? '') ?>&route=<?= urlencode($filters['route'] ?? '') ?>" class="btn btn-surface btn-sm">Next</a>
              <?php endif; ?>
            </div>
          </div>
        <?php endif; ?>
      <?php endif; ?>
    </div>
  </div>
</div>
