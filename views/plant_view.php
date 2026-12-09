<?php defined('GREENLEDGER') or exit; ?>
<h2 class="h4 mb-3">Plant Inventory</h2>
<div class="row">
    <?php if ($canEditRecords) : ?>
    <div class="col-lg-3">
        <div class="card card-body mb-3">
            <h3 class="h5">Add plant</h3>
            <?php require __DIR__ . '/form_errors_view.php'; ?>
            <form method="post" action="index.php?page=plant&amp;action=store"
                  data-validate data-confirm="Save this new plant?" novalidate>
                <?= csrf_field() ?>
                <?php require __DIR__ . '/plant_fields_view.php'; ?>
                <button type="submit" class="btn btn-success">Save plant</button>
            </form>
        </div>
    </div>
    <?php endif; ?>

    <div class="<?= $canEditRecords ? 'col-lg-9' : 'col-12' ?>">
        <div class="card card-body" data-list>
            <h3 class="h5">Plant list</h3>
            <div class="form-row">
                <div class="col-md-3 mb-2">
                    <input type="search" class="form-control" data-search placeholder="Search..." aria-label="Search">
                </div>
                <div class="col-md-3 mb-2">
                    <select class="form-control" data-filter="category" aria-label="Filter by category">
                        <option value="">All categories</option>
                        <?php foreach ($categoryList as $item) : ?>
                            <option><?= e($item['category_name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-3 mb-2">
                    <select class="form-control" data-filter="location" aria-label="Filter by location">
                        <option value="">All locations</option>
                        <?php foreach ($locationList as $item) : ?>
                            <option><?= e($item['location_name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-3 mb-2">
                    <select class="form-control" data-filter="status" aria-label="Filter by health status">
                        <option value="">All statuses</option>
                        <?php foreach ($statusList as $status) : ?>
                            <option><?= e($status) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>

            <div class="table-responsive">
                <table class="table table-bordered table-hover table-sm">
                    <thead>
                        <tr>
                            <th>Tag</th><th>Plant</th><th>Category</th><th>Location</th>
                            <th>Planted</th><th>Latest height</th><th>Status</th>
                            <?php if ($canEditRecords) : ?><th>Actions</th><?php endif; ?>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($records as $row) : ?>
                            <tr data-row data-category="<?= e($row['category_name']) ?>"
                                data-location="<?= e($row['location_name']) ?>"
                                data-status="<?= e($row['health_status']) ?>">
                                <td class="text-nowrap"><?= e($row['tag_code']) ?></td>
                                <td><?= e($row['common_name']) ?><br><em class="text-muted"><?= e($row['scientific_name']) ?></em></td>
                                <td><?= e($row['category_name']) ?></td>
                                <td><?= e($row['location_name']) ?></td>
                                <td class="text-nowrap"><?= e($row['date_planted']) ?></td>
                                <td><?= $row['latest_height_cm'] === null ? 'No data' : e($row['latest_height_cm']) . ' cm' ?></td>
                                <td><?= e($row['health_status']) ?></td>
                                <?php if ($canEditRecords) : ?><td class="actions text-nowrap">
                                    <a class="btn btn-primary btn-sm" href="index.php?page=plant&amp;action=edit&amp;id=<?= e($row['plant_id']) ?>">Edit</a>
                                    <?php if ($isAdmin) : ?>
                                    <form method="post" action="index.php?page=plant&amp;action=destroy" class="d-inline"
                                          data-confirm="Delete plant <?= e($row['tag_code']) ?>? This cannot be undone.">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="id" value="<?= e($row['plant_id']) ?>">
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
