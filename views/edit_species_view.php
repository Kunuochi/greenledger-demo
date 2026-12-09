<?php defined('GREENLEDGER') or exit; ?>
<div class="card card-body mx-auto edit-card">
    <h2 class="h4">Edit species</h2>
    <?php require __DIR__ . '/form_errors_view.php'; ?>
    <form method="post" action="index.php?page=species&amp;action=update"
          data-validate data-confirm="Save the changes to this species?" novalidate>
        <?= csrf_field() ?>
        <input type="hidden" name="id" value="<?= e($id) ?>">
        <?php require __DIR__ . '/species_fields_view.php'; ?>
        <button type="submit" class="btn btn-success">Update</button>
        <a href="index.php?page=species" class="btn btn-secondary">Cancel</a>
    </form>
</div>
