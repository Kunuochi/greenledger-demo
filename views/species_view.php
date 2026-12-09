<?php defined('GREENLEDGER') or exit; ?>
<h2 class="h4 mb-3">Species</h2>
<div class="row">
    <?php if ($canEditRecords) : ?>
    <div class="col-lg-4">
        <div class="card card-body mb-3">
            <h3 class="h5">Add species</h3>
            <?php require __DIR__ . '/form_errors_view.php'; ?>
            <form method="post" action="index.php?page=species&amp;action=store"
                  data-validate data-confirm="Save this new species?" novalidate>
                <?= csrf_field() ?>
                <?php require __DIR__ . '/species_fields_view.php'; ?>
                <button type="submit" class="btn btn-success">Save species</button>
            </form>
        </div>
    </div>
    <?php endif; ?>

    <div class="<?= $canEditRecords ? 'col-lg-8' : 'col-12' ?>">
        <div class="card card-body" data-list>
            <h3 class="h5">Species list</h3>
            <div class="form-row">
                <div class="col-md-6 mb-2">
                    <input type="search" class="form-control" data-search placeholder="Search..." aria-label="Search">
                </div>
                <div class="col-md-6 mb-2">
                    <select class="form-control" data-filter="category" aria-label="Filter by category">
                        <option value="">All categories</option>
                        <?php foreach ($categoryList as $item) : ?>
                            <option><?= e($item['category_name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>
            <div class="table-responsive">
                <table class="table table-bordered table-hover table-sm">
                    <thead>
                        <tr><th>Common name</th><th>Scientific name</th><th>Category</th><th>Plants</th>
                            <?php if ($canEditRecords) : ?><th>Actions</th><?php endif; ?></tr>
                    </thead>
                    <tbody>
                        <?php foreach ($records as $row) : ?>
                            <tr data-row data-category="<?= e($row['category_name']) ?>">
                                <td><?= e($row['common_name']) ?></td>
                                <td><em><?= e($row['scientific_name']) ?></em></td>
                                <td><?= e($row['category_name']) ?></td>
                                <td><?= e($row['plant_count']) ?></td>
                                <?php if ($canEditRecords) : ?><td class="actions text-nowrap">
                                    <a class="btn btn-primary btn-sm" href="index.php?page=species&amp;action=edit&amp;id=<?= e($row['species_id']) ?>">Edit</a>
                                    <?php if ($isAdmin) : ?>
                                    <form method="post" action="index.php?page=species&amp;action=destroy" class="d-inline"
                                          data-confirm="Delete species <?= e($row['common_name']) ?>? This cannot be undone.">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="id" value="<?= e($row['species_id']) ?>">
                                        <button type="submit" class="btn btn-danger btn-sm">Delete</button>
                                    </form>
                                    <?php endif; ?>
                                </td><?php endif; ?>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <p class="text-muted" data-empty hidden>No matching records.</p>
        </div>
    </div>
</div>
