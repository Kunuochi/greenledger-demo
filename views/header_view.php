<?php defined('GREENLEDGER') or exit; ?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>GreenLedger</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@4.5.2/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="assets/css/style.css?v=4">
</head>
<body>

<header class="topbar">
    <div class="app-container d-flex flex-wrap justify-content-between align-items-center">
        <div>
            <h1>GreenLedger</h1>
            <small>Campus Tree and Plant Inventory and Maintenance Management System</small>
        </div>
        <?php if (!empty($_SESSION['user_id'])) : ?>
            <form method="post" action="index.php?page=auth&amp;action=logout" class="mt-2 mt-md-0">
                <?= csrf_field() ?>
                <span class="mr-2">
                    <?= e($_SESSION['full_name']) ?>
                    (<?php
                    $roleLabels = ['admin' => 'Administrator', 'user' => 'Ground Staff', 'student' => 'Student'];
                    echo e($roleLabels[$_SESSION['role'] ?? ''] ?? 'Account');
                    ?>)
                </span>
                <button type="submit" class="btn btn-light btn-sm">Log out</button>
            </form>
        <?php endif; ?>
    </div>
</header>

<?php if (!empty($_SESSION['user_id'])) : ?>
    <nav class="main-nav">
        <div class="app-container nav nav-pills">
            <?php
            $menu = [
                'dashboard'     => 'Dashboard',
                'plant'         => 'Plant Inventory',
                'maintenance'   => 'Maintenance',
                'growth_record' => 'Growth Records',
                'species'       => 'Species',
                'location'      => 'Locations',
            ];
            foreach ($menu as $key => $title) : ?>
                <a class="nav-link <?= ($currentPage ?? '') === $key ? 'active' : '' ?>"
                   href="index.php?page=<?= e($key) ?>"><?= e($title) ?></a>
            <?php endforeach; ?>
        </div>
    </nav>
<?php endif; ?>

<?php if (!empty($flash)) : ?>
    <div class="toast-box alert alert-<?= e($flash['type']) ?>" role="alert" id="flashMessage">
        <span><?= e($flash['message']) ?></span>
        <button type="button" class="close ml-3" aria-label="Close" data-close>&times;</button>
    </div>
<?php endif; ?>

<main class="app-container py-4">
