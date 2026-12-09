<?php defined('GREENLEDGER') or exit; ?>
<div class="card card-body mx-auto login-card">
    <h2 class="h4 text-center mb-3">Create an account</h2>
    <?php require __DIR__ . '/form_errors_view.php'; ?>

    <form method="post" action="index.php?page=auth&amp;action=register" data-validate novalidate>
        <?= csrf_field() ?>
        <div class="form-group">
            <label for="full_name">Full name *</label>
            <input type="text" id="full_name" name="full_name" class="form-control"
                   value="<?= e($fullName ?? '') ?>" required maxlength="100" autocomplete="name">
        </div>
        <div class="form-group">
            <label for="username">Username *</label>
            <input type="text" id="username" name="username" class="form-control"
                   value="<?= e($username ?? '') ?>" placeholder="4-30 letters, numbers or underscores"
                   required maxlength="30" pattern="[A-Za-z0-9_]{4,30}" autocomplete="username">
        </div>
        <div class="form-group">
            <label for="password">Password *</label>
            <input type="password" id="password" name="password" class="form-control"
                   required minlength="8" maxlength="72" autocomplete="new-password">
            <small class="form-text text-muted">Use 8-72 bytes (ASCII characters count as one byte).</small>
        </div>
        <div class="form-group">
            <label for="password_confirmation">Confirm password *</label>
            <input type="password" id="password_confirmation" name="password_confirmation"
                   class="form-control" required minlength="8" maxlength="72"
                   autocomplete="new-password">
        </div>
        <button type="submit" class="btn btn-success btn-block">Register</button>
    </form>
    <p class="text-muted small mt-3 mb-0">
        New accounts are view-only student accounts. Contact an administrator for staff access.
    </p>
    <p class="text-center mt-3 mb-0">
        Already have an account? <a href="index.php?page=auth">Log in</a>
    </p>
</div>
