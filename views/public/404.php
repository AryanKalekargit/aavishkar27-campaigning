<div style="max-width: 520px; margin: 4rem auto; text-align: center;">
  <div style="font-size: 3rem; font-weight: 800; color: var(--gold-primary); line-height: 1; margin-bottom: 0.75rem;">404</div>
  <h2 style="margin-bottom: 0.75rem;">PAGE NOT FOUND</h2>
  <p style="margin-bottom: 2rem;">
    The requested endpoint <code><?= e($path ?? '') ?></code> was not found on this operational portal.
  </p>
  <div style="display: flex; gap: 1rem; justify-content: center;">
    <a href="<?= url('register') ?>" class="btn btn-gold">Public Registration</a>
    <a href="<?= url('login') ?>" class="btn btn-surface">Staff Login</a>
  </div>
</div>
