<div style="max-width: 800px; margin: 0 auto;">
  
  <div style="margin-bottom: 2rem;">
    <div class="label-tracking" style="color: var(--gold-primary); margin-bottom: 0.25rem;">SYSTEM CONFIGURATION</div>
    <h1>Portal Settings & Payment Info</h1>
    <p>Manage symposium payment collection accounts, registration windows, and institutional metadata.</p>
  </div>

  <div class="panel">
    <div class="panel-header">
      <div class="panel-title">Institutional Symposium Parameters</div>
    </div>
    <div class="panel-body">
      <form action="<?= url('admin/settings') ?>" method="POST">
        <?= csrf_field() ?>

        <div class="form-group" style="margin-bottom: 1.5rem; background-color: var(--surface-secondary); padding: 1rem 1.25rem; border-radius: 4px; border: 1px solid var(--border-structural);">
          <label style="display: flex; gap: 0.75rem; align-items: center; cursor: pointer; margin: 0;">
            <input type="checkbox" name="registration_open" value="1" <?= ($settings['registration_open'] ?? '1') === '1' ? 'checked' : '' ?> style="width: 18px; height: 18px;">
            <div>
              <div style="font-weight: 700; color: #FFF;">Public Self-Service Registration Window Active</div>
              <div style="font-size: 0.8rem; color: var(--silver-metallic);">When enabled, external students can submit self-service registrations at <code>/register</code>.</div>
            </div>
          </label>
        </div>

        <div class="form-label" style="color: var(--gold-primary); margin-bottom: 0.75rem;">Official Banking & UPI Treasury Destination</div>

        <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1.25rem; margin-bottom: 1.5rem;">
          <div class="form-group">
            <label class="form-label" for="upi_id">Institutional UPI VPA <span class="req">*</span></label>
            <input type="text" id="upi_id" name="upi_id" class="form-control" value="<?= e($settings['upi_id'] ?? 'gcekarad.aavishkar@sbi') ?>" required>
          </div>

          <div class="form-group">
            <label class="form-label" for="bank_account_name">Account Beneficiary Name <span class="req">*</span></label>
            <input type="text" id="bank_account_name" name="bank_account_name" class="form-control" value="<?= e($settings['bank_account_name'] ?? 'AAVISHKAR GCE KARAD') ?>" required>
          </div>

          <div class="form-group">
            <label class="form-label" for="bank_account_no">Bank Account Number <span class="req">*</span></label>
            <input type="text" id="bank_account_no" name="bank_account_no" class="form-control" value="<?= e($settings['bank_account_no'] ?? '39820192831') ?>" required>
          </div>

          <div class="form-group">
            <label class="form-label" for="bank_ifsc">Bank IFSC Code <span class="req">*</span></label>
            <input type="text" id="bank_ifsc" name="bank_ifsc" class="form-control" value="<?= e($settings['bank_ifsc'] ?? 'SBIN0001968') ?>" required>
          </div>

          <div class="form-group" style="grid-column: 1 / -1;">
            <label class="form-label" for="bank_name">Bank Name & Branch Details</label>
            <input type="text" id="bank_name" name="bank_name" class="form-control" value="<?= e($settings['bank_name'] ?? 'State Bank of India, Karad Treasury Branch') ?>" required>
          </div>
        </div>

        <div class="form-label" style="color: var(--gold-primary); margin-bottom: 0.75rem;">Event Dates & Helpdesk Credentials</div>

        <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1.25rem;">
          <div class="form-group">
            <label class="form-label" for="symposium_dates">Symposium Calendar Dates</label>
            <input type="text" id="symposium_dates" name="symposium_dates" class="form-control" value="<?= e($settings['symposium_dates'] ?? 'March 19 - 21, 2027') ?>" required>
          </div>

          <div class="form-group">
            <label class="form-label" for="contact_email">Support & Inquiry Email</label>
            <input type="email" id="contact_email" name="contact_email" class="form-control" value="<?= e($settings['contact_email'] ?? 'aavishkar27@gcekarad.ac.in') ?>" required>
          </div>

          <div class="form-group" style="grid-column: 1 / -1;">
            <label class="form-label" for="contact_phone">Official Helpline Desk Phone</label>
            <input type="text" id="contact_phone" name="contact_phone" class="form-control" value="<?= e($settings['contact_phone'] ?? '+91 2164 272414') ?>" required>
          </div>
        </div>

        <div style="margin-top: 1.75rem; display: flex; justify-content: flex-end;">
          <button type="submit" class="btn btn-gold">
            Update Portal Settings
          </button>
        </div>
      </form>
    </div>
  </div>

</div>
