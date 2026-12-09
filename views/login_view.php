<?php defined('GREENLEDGER') or exit; ?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

</head>
<body>
    <div class="card card-body mx-auto login-card">
    <h2 class="h4 text-center mb-3">Log in</h2>
    <?php require __DIR__ . '/form_errors_view.php'; ?>

    <form method="post" action="index.php?page=auth&amp;action=login" data-validate novalidate>
        <?= csrf_field() ?>
        <div class="form-group">
            <label for="username">Username *</label>
                <input type="text" id="username" name="username" class="form-control"
                value="<?= e($username ?? '') ?>" placeholder="Enter username" required maxlength="30"
                   pattern="[A-Za-z0-9_]{4,30}" autocomplete="username"
                   data-message="Use 4-30 letters, numbers or underscores.">
        </div>
            <div class="form-group">
                <label for="password">Password *</label>
                    <input type="password" id="password" name="password" class="form-control"
                   placeholder="Enter password" required autocomplete="current-password">
            </div>
            <button type="submit" class="btn btn-success btn-block">Log in</button>
        </form>
            <p class="text-center mt-3 mb-0">
                Need an account? <a href="register.php">Register</a>
            </p>
    </div>
</body>
</html>