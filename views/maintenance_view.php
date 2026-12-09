<?php defined('GREENLEDGER') or exit; ?>
<h2 class="h4 mb-3">Maintenance</h2>
<div class="row">
    <?php if ($canEditRecords) : ?>
    <div class="col-lg-3">
        <div class="card card-body mb-3">
            <h3 class="h5">Add maintenance</h3>
            <?php require __DIR__ . '/form_errors_view.php'; ?>
            <form method="post" action="index.php?page=maintenance&amp;action=store"
                  data-validate data-confirm="Save this new maintenance record?" novalidate>
                <?= csrf_field() ?>
                <?php require __DIR__ . '/maintenance_fields_view.php'; ?>
                <button type="submit" class="btn btn-success">Save record</button>
            </form>
        </div>
    </div>
    <?php endif; ?>

    <div class="<?= $canEditRecords ? 'col-lg-9' : 'col-12' ?>">
        <div class="card card-body" data-list>
            <h3 class="h5">Maintenance list</h3>
            <div class="form-row">
                <div class="col-md-4 mb-2">
                    <input type="search" class="form-control" data-search placeholder="Search..." aria-label="Search">
                </div>
                <div class="col-md-4 mb-2">
                    <select class="form-control" data-filter="type" aria-label="Filter by type">
                        <option value="">All types</option>
                        <?php foreach ($typeList as $item) : ?>
                            <option><?= e($item['type_name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-4 mb-2">
                    <select class="form-control" data-filter="status" aria-label="Filter by status">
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
                            <th>Plant</th><th>Type</th><th>Assigned to</th><th>Scheduled</th>
                            <th>Status</th><th>Completed</th><th>Notes</th>
                            <?php if ($canEditRecords) : ?><th>Actions</th><?php endif; ?>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($records as $row) : ?>
                            <tr data-row data-type="<?= e($row['type_name']) ?>" data-status="<?= e($row['status']) ?>">
                                <td><?= e($row['tag_code'] . ' - ' . $row['common_name']) ?></td>
                                <td><?= e($row['type_name']) ?></td>
                                <td><?= e($row['assigned_name']) ?></td>
                                <td class="text-nowrap"><?= e($row['scheduled_date']) ?></td>
                                <td>
                                    <?= e($row['status']) ?>
                                    <?php if ($row['is_overdue']) : ?>
                                        <span class="badge badge-danger">Overdue</span>
                                    <?php endif; ?>
                                </td>
                                <td class="text-nowrap"><?= e($row['completed_date']) ?></td>
                                <td><?= e($row['notes']) ?></td>
                                <?php if ($canEditRecords) : ?><td class="actions text-nowrap">
                                    <a class="btn btn-primary btn-sm" href="index.php?page=maintenance&amp;action=edit&amp;id=<?= e($row['maintenance_id']) ?>">Edit</a>
                                    <?php if ($isAdmin) : ?>
                                    <form method="post" action="index.php?page=maintenance&amp;action=destroy" class="d-inline"
                                          data-confirm="Delete this maintenance record? This cannot be undone.">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="id" value="<?= e($row['maintenance_id']) ?>">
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
