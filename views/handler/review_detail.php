<div style="max-width: 960px; margin: 0 auto;">
  
  <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 1rem; margin-bottom: 2rem;">
    <div>
      <div class="label-tracking" style="color: var(--gold-primary); margin-bottom: 0.25rem;">VERIFICATION DESK</div>
      <h1>Review Submission</h1>
      <p style="font-family: monospace; color: var(--silver-metallic);"><?= e($sub['reference_code']) ?></p>
    </div>
    <div style="display: flex; gap: 0.75rem;">
      <a href="<?= url('handler/pending') ?>" class="btn btn-surface btn-sm">Back to Queue</a>
    </div>
  </div>

  <!-- Duplicate Alert Banner if flagged -->
  <?php if ($sub['duplicate_flag']): ?>
    <div class="alert-box danger" style="margin-bottom: 1.5rem;">
      <svg style="width:24px;height:24px;flex-shrink:0;" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M8.257 3.099c.765-1.36 2.722-1.36 3.486 0l5.58 9.92c.75 1.334-.213 2.98-1.742 2.98H4.42c-1.53 0-2.493-1.646-1.743-2.98l5.58-9.92zM11 13a1 1 0 11-2 0 1 1 0 012 0zm-1-8a1 1 0 00-1 1v3a1 1 0 002 0V6a1 1 0 00-1-1z" clip-rule="evenodd"></path></svg>
      <div>
        <div style="font-weight: 700; font-size: 1rem;">Duplicate Registration Warning Flagged</div>
        <div><?= e($sub['duplicate_details'] ?: 'This participant or mobile/email already has entries recorded for selected events.') ?></div>
      </div>
    </div>
  <?php endif; ?>

  <div class="grid grid-cols-1 lg:grid-cols-3 gap-6 items-start">
    
    <!-- Left Column: Participant, Events, and Payment Details -->
    <div class="lg:col-span-2 space-y-6">
      <!-- Section 1: Participant Information -->
      <div class="panel">
        <div class="panel-header">
          <div class="panel-title">Participant Dossier</div>
          <span class="label-tracking">Candidate ID #<?= e($sub['participant_id']) ?></span>
        </div>
        <div class="panel-body">
          <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <div>
              <div class="label-tracking">Full Name</div>
              <div style="font-size: 1.15rem; font-weight: 700; color: #FFF;"><?= e($sub['full_name']) ?></div>
            </div>
            <div>
              <div class="label-tracking">Institution</div>
              <div style="font-weight: 600; color: #FFF;"><?= e($sub['institution']) ?></div>
            </div>
            <div>
              <div class="label-tracking">Department & Year</div>
              <div style="color: var(--text-supporting);"><?= e($sub['department']) ?> • <?= e($sub['year_of_study']) ?></div>
            </div>
            <div>
              <div class="label-tracking">Direct Contacts</div>
              <div style="color: var(--silver-metallic); font-family: monospace;"><?= e($sub['mobile']) ?></div>
              <div style="color: var(--silver-metallic);"><?= e($sub['email']) ?></div>
            </div>
          </div>
        </div>
      </div>

      <!-- Section 2: Selected Events & Authorized Fee Calculation -->
      <div class="panel">
        <div class="panel-header">
          <div class="panel-title">Selected Events & Authorized Fee Calculation</div>
          <span class="badge-tag gold"><?= count($sub['events']) ?> Events</span>
        </div>
        <div class="panel-body" style="padding: 0;">
          <table class="table-custom">
            <thead>
              <tr>
                <th>Event Code</th>
                <th>Title & Category</th>
                <th>Venue</th>
                <th style="text-align: right;">Fee (INR)</th>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($sub['events'] as $ev): ?>
                <tr>
                  <td style="font-family: monospace; color: var(--gold-primary); font-weight: 700;"><?= e($ev['event_code']) ?></td>
                  <td>
                    <div style="font-weight: 700; color: #FFF;"><?= e($ev['event_name']) ?></div>
                    <div style="font-size: 0.78rem; color: var(--silver-metallic);"><?= e($ev['category']) ?></div>
                  </td>
                  <td style="font-size: 0.82rem; color: var(--text-muted);"><?= e($ev['venue'] ?? 'Campus') ?></td>
                  <td style="text-align: right; font-weight: 700; color: #FFF;"><?= formatCurrency($ev['fee_snapshot']) ?></td>
                </tr>
              <?php endforeach; ?>
            </tbody>
            <tfoot>
              <tr>
                <td colspan="3" style="text-align: right; font-weight: 700; color: var(--silver-metallic); padding: 1rem 1.25rem;">Server-Recalculated Total Fee:</td>
                <td style="text-align: right; font-size: 1.25rem; font-weight: 800; color: var(--gold-primary); padding: 1rem 1.25rem;">
                  <?= formatCurrency($sub['total_fee']) ?>
                </td>
              </tr>
            </tfoot>
          </table>
        </div>
      </div>

      <!-- Section 3: Existing Registrations for this Participant -->
      <?php if (!empty($existingRegistrations)): ?>
        <div class="panel">
          <div class="panel-header">
            <div class="panel-title">Previous Symposium Registrations (Same Participant)</div>
          </div>
          <div class="panel-body" style="padding: 0;">
            <table class="table-custom">
              <thead>
                <tr>
                  <th>Reg ID</th>
                  <th>Event</th>
                  <th>Receipt No</th>
                  <th>Status</th>
                </tr>
              </thead>
              <tbody>
                <?php foreach ($existingRegistrations as $er): ?>
                  <tr>
                    <td style="font-family: monospace; color: var(--gold-primary);"><?= e($er['registration_code']) ?></td>
                    <td style="font-weight: 600; color: #FFF;"><?= e($er['event_name']) ?></td>
                    <td style="font-family: monospace;"><?= e($er['receipt_number'] ?? 'N/A') ?></td>
                    <td><span class="badge-tag <?= $er['status'] === 'approved' ? 'approved' : 'neutral' ?>"><?= ucfirst(e($er['status'])) ?></span></td>
                  </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
          </div>
        </div>
      <?php endif; ?>

    </div>

    <!-- Right Column: Payment Evidence & Operational Action Controls -->
    <div class="lg:col-span-1 space-y-6">
      
      <!-- Payment Evidence Details -->
      <div class="panel">
        <div class="panel-header">
          <div class="panel-title">Payment Evidence</div>
          <span class="badge-tag <?= $sub['payment_status'] === 'verified' ? 'approved' : 'pending' ?>">
            <?= ucfirst(e($sub['payment_status'])) ?>
          </span>
        </div>
        <div class="panel-body">
          <div style="margin-bottom: 1rem;">
            <div class="label-tracking">Claimed Mode & UTR</div>
            <div style="font-size: 1.1rem; font-weight: 700; color: var(--gold-primary); font-family: monospace; margin-top: 0.25rem;">
              <?= e($sub['payment_reference']) ?>
            </div>
            <div style="font-size: 0.85rem; color: #FFF; margin-top: 0.2rem;">Method: <?= e($sub['payment_method']) ?></div>
            <div style="font-size: 0.8rem; color: var(--text-muted); margin-top: 0.2rem;">Submitted: <?= formatDate($sub['created_at']) ?></div>
          </div>

          <?php if (!empty($sub['payment_proof_file'])): ?>
            <div style="margin-top: 1.25rem; border-top: 1px solid var(--border-structural); padding-top: 1rem;">
              <div class="label-tracking" style="margin-bottom: 0.5rem;">Uploaded Proof Document</div>
              <a href="<?= url('uploads/payment_proofs/' . $sub['payment_proof_file']) ?>" target="_blank" class="btn btn-surface btn-block btn-sm">
                <svg style="width:16px;height:16px;" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M4 4a2 2 0 012-2h4.586A2 2 0 0112 2.586L15.414 6A2 2 0 0116 7.414V16a2 2 0 01-2 2H6a2 2 0 01-2-2V4zm2 6a1 1 0 011-1h6a1 1 0 110 2H7a1 1 0 01-1-1zm1 3a1 1 0 100 2h6a1 1 0 100-2H7z" clip-rule="evenodd"></path></svg>
                Open Proof Attachment
              </a>
            </div>
          <?php endif; ?>
        </div>
      </div>

      <!-- Action Panel: Approve or Reject -->
      <?php if ($sub['review_status'] === 'pending'): ?>
        <div class="panel" style="border: 1px solid var(--gold-primary);">
          <div class="panel-header" style="background-color: var(--surface-secondary);">
            <div class="panel-title" style="color: var(--gold-primary);">Verification Decision</div>
          </div>
          <div class="panel-body">
            
            <!-- APPROVE ACTION -->
            <form action="<?= url('handler/pending/' . $sub['id'] . '/approve') ?>" method="POST" onsubmit="return confirm('Confirm approval of submission <?= e($sub['reference_code']) ?>? This will generate official receipt and activate event registrations in the master register.');">
              <?= csrf_field() ?>
              <button type="submit" class="btn btn-gold btn-block" style="margin-bottom: 1rem;">
                <svg style="width:18px;height:18px;" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M16.707 5.293a1 1 0 010 1.414l-8 8a1 1 0 01-1.414 0l-4-4a1 1 0 011.414-1.414L8 12.586l7.293-7.293a1 1 0 011.414 0z" clip-rule="evenodd"></path></svg>
                Approve & Issue Receipt
              </button>
            </form>

            <!-- FLAG DUPLICATE -->
            <?php if (!$sub['duplicate_flag']): ?>
              <form action="<?= url('handler/pending/' . $sub['id'] . '/duplicate') ?>" method="POST" style="margin-bottom: 1rem;">
                <?= csrf_field() ?>
                <input type="hidden" name="duplicate_notes" value="Flagged for manual investigation by Handler">
                <button type="submit" class="btn btn-surface btn-block btn-sm">
                  Flag as Duplicate
                </button>
              </form>
            <?php endif; ?>

            <!-- REJECT ACTION (WITH MANDATORY REASON) -->
            <div style="border-top: 1px solid var(--border-structural); padding-top: 1rem;">
              <div class="label-tracking" style="color: var(--danger); margin-bottom: 0.5rem;">Reject Submission</div>
              <form action="<?= url('handler/pending/' . $sub['id'] . '/reject') ?>" method="POST" onsubmit="return confirm('Are you sure you want to reject this submission? A reason will be recorded and visible to the participant.');">
                <?= csrf_field() ?>
                <div class="form-group" style="margin-bottom: 0.75rem;">
                  <textarea name="rejection_reason" class="form-control" placeholder="Specify mandatory rejection reason (e.g. Invalid UTR, transaction not reflected, wrong amount)..." required style="min-height: 80px; font-size: 0.85rem;"></textarea>
                </div>
                <button type="submit" class="btn btn-danger btn-block btn-sm">
                  Reject with Reason
                </button>
              </form>
            </div>

          </div>
        </div>
      <?php else: ?>
        <div class="panel">
          <div class="panel-body" style="text-align: center; padding: 1.5rem;">
            <div class="label-tracking" style="margin-bottom: 0.5rem;">Review Concluded</div>
            <div style="font-size: 1.1rem; font-weight: 700; color: #FFF;">
              Decision: <span class="badge-tag <?= $sub['review_status'] === 'approved' ? 'approved' : 'rejected' ?>"><?= strtoupper(e($sub['review_status'])) ?></span>
            </div>
            <?php if (!empty($sub['reviewed_by'])): ?>
              <div style="font-size: 0.82rem; color: var(--text-muted); margin-top: 0.5rem;">
                Audited by <strong><?= e($sub['reviewer_name'] ?? 'Authorized Officer') ?></strong> on <?= formatDate($sub['reviewed_at']) ?>
              </div>
            <?php endif; ?>

            <?php if ($sub['review_status'] === 'approved' && !empty($sub['receipt'])): ?>
              <div style="margin-top: 1rem;">
                <a href="<?= url('handler/receipts/' . $sub['receipt']['id']) ?>" class="btn btn-gold btn-block btn-sm">
                  View Issued Receipt
                </a>
              </div>
            <?php endif; ?>
          </div>
        </div>
      <?php endif; ?>

    </div>

  </div>
</div>
