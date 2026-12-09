<?php defined('GREENLEDGER') or exit; ?>
<div class="card card-body mx-auto edit-card">
    <h2 class="h4">Edit maintenance record</h2>
    <?php require __DIR__ . '/form_errors_view.php'; ?>
    <form method="post" action="index.php?page=maintenance&amp;action=update"
          data-validate data-confirm="Save the changes to this maintenance record?" novalidate>
        <?= csrf_field() ?>
        <input type="hidden" name="id" value="<?= e($id) ?>">
        <?php require __DIR__ . '/maintenance_fields_view.php'; ?>
        <button type="submit" class="btn btn-success">Update</button>
        <a href="index.php?page=maintenance" class="btn btn-secondary">Cancel</a>
    </form>
</div>
