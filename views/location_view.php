<?php defined('GREENLEDGER') or exit; ?>
<h2 class="h4 mb-3">Locations</h2>
<div class="row">
    <?php if ($canEditRecords) : ?>
    <div class="col-lg-4">
        <div class="card card-body mb-3">
            <h3 class="h5">Add location</h3>
            <?php require __DIR__ . '/form_errors_view.php'; ?>
            <form method="post" action="index.php?page=location&amp;action=store"
                  data-validate data-confirm="Save this new location?" novalidate>
                <?= csrf_field() ?>
                <?php require __DIR__ . '/location_fields_view.php'; ?>
                <button type="submit" class="btn btn-success">Save location</button>
            </form>
        </div>
    </div>
    <?php endif; ?>

    <div class="<?= $canEditRecords ? 'col-lg-8' : 'col-12' ?>">
        <div class="card card-body" data-list>
            <h3 class="h5">Location list</h3>
            <div class="form-row">
                <div class="col-md-6 mb-2">
                    <input type="search" class="form-control" data-search placeholder="Search..." aria-label="Search">
                </div>
                <div class="col-md-6 mb-2">
                    <select class="form-control" data-filter="usage" aria-label="Filter by use">
                        <option value="">All locations</option>
                        <option>With plants</option>
                        <option>Without plants</option>
                    </select>
                </div>
            </div>
            <div class="table-responsive">
                <table class="table table-bordered table-hover table-sm">
                    <thead><tr><th>Location</th><th>Description</th><th>Plants</th>
                        <?php if ($canEditRecords) : ?><th>Actions</th><?php endif; ?></tr></thead>
                    <tbody>
                        <?php foreach ($records as $row) : ?>
                            <tr data-row data-usage="<?= $row['plant_count'] > 0 ? 'With plants' : 'Without plants' ?>">
                                <td><?= e($row['location_name']) ?></td>
                                <td><?= e($row['description']) ?></td>
                                <td><?= e($row['plant_count']) ?></td>
                                <?php if ($canEditRecords) : ?><td class="actions text-nowrap">
                                    <a class="btn btn-primary btn-sm" href="index.php?page=location&amp;action=edit&amp;id=<?= e($row['location_id']) ?>">Edit</a>
                                    <?php if ($isAdmin) : ?>
                                    <form method="post" action="index.php?page=location&amp;action=destroy" class="d-inline"
                                          data-confirm="Delete location <?= e($row['location_name']) ?>? This cannot be undone.">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="id" value="<?= e($row['location_id']) ?>">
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
