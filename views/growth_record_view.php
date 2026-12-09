<?php defined('GREENLEDGER') or exit; ?>
<h2 class="h4 mb-3">Growth Records</h2>
<div class="row">
    <?php if ($canEditRecords) : ?>
    <div class="col-lg-3">
        <div class="card card-body mb-3">
            <h3 class="h5">Add measurement</h3>
            <?php require __DIR__ . '/form_errors_view.php'; ?>
            <form method="post" action="index.php?page=growth_record&amp;action=store"
                  data-validate data-confirm="Save this new measurement?" novalidate>
                <?= csrf_field() ?>
                <?php require __DIR__ . '/growth_record_fields_view.php'; ?>
                <button type="submit" class="btn btn-success">Save measurement</button>
            </form>
        </div>
    </div>
    <?php endif; ?>

    <div class="<?= $canEditRecords ? 'col-lg-9' : 'col-12' ?>">
        <div class="card card-body" data-list>
            <h3 class="h5">Measurement list</h3>
            <div class="form-row">
                <div class="col-md-6 mb-2">
                    <input type="search" class="form-control" data-search placeholder="Search..." aria-label="Search">
                </div>
                <div class="col-md-6 mb-2">
                    <select class="form-control" data-filter="plant" aria-label="Filter by plant">
                        <option value="">All plants</option>
                        <?php foreach ($plantList as $item) : ?>
                            <option value="<?= e($item['tag_code']) ?>"><?= e($item['tag_code'] . ' - ' . $item['common_name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>
            <div class="table-responsive">
                <table class="table table-bordered table-hover table-sm">
                    <thead>
                        <tr>
                            <th>Plant</th><th>Date measured</th><th>Height (cm)</th><th>Stem (cm)</th>
                            <th>Recorded by</th><th>Remarks</th>
                            <?php if ($canEditRecords) : ?><th>Actions</th><?php endif; ?>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($records as $row) : ?>
                            <tr data-row data-plant="<?= e($row['tag_code']) ?>">
                                <td><?= e($row['tag_code'] . ' - ' . $row['common_name']) ?></td>
                                <td class="text-nowrap"><?= e($row['measured_on']) ?></td>
                                <td><?= e($row['height_cm']) ?></td>
                                <td><?= e($row['stem_diameter_cm']) ?></td>
                                <td><?= e($row['recorder_name']) ?></td>
                                <td><?= e($row['remarks']) ?></td>
                                <?php if ($canEditRecords) : ?><td class="actions text-nowrap">
                                    <a class="btn btn-primary btn-sm" href="index.php?page=growth_record&amp;action=edit&amp;id=<?= e($row['growth_id']) ?>">Edit</a>
                                    <?php if ($isAdmin) : ?>
                                    <form method="post" action="index.php?page=growth_record&amp;action=destroy" class="d-inline"
                                          data-confirm="Delete this measurement? This cannot be undone.">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="id" value="<?= e($row['growth_id']) ?>">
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
