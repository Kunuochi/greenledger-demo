<?php defined('GREENLEDGER') or exit; ?>
<div class="form-group">
    <label for="plant_id">Plant *</label>
    <select id="plant_id" name="plant_id" class="form-control" required>
        <option value="">Select plant</option>
        <?php foreach ($plantList as $item) : ?>
            <option value="<?= e($item['plant_id']) ?>" data-planted="<?= e($item['date_planted']) ?>"
                <?= ($values['plant_id'] ?? '') == $item['plant_id'] ? 'selected' : '' ?>>
                <?= e($item['tag_code'] . ' - ' . $item['common_name']) ?>
            </option>
        <?php endforeach; ?>
    </select>
</div>
<div class="form-group">
    <label for="type_id">Maintenance type *</label>
    <select id="type_id" name="type_id" class="form-control" required>
        <option value="">Select type</option>
        <?php foreach ($typeList as $item) : ?>
            <option value="<?= e($item['type_id']) ?>"
                <?= ($values['type_id'] ?? '') == $item['type_id'] ? 'selected' : '' ?>><?= e($item['type_name']) ?></option>
        <?php endforeach; ?>
    </select>
</div>
<div class="form-group">
    <label for="assigned_to">Assigned to *</label>
    <select id="assigned_to" name="assigned_to" class="form-control" required>
        <option value="">Select person</option>
        <?php foreach ($userList as $item) : ?>
            <option value="<?= e($item['user_id']) ?>"
                <?= ($values['assigned_to'] ?? '') == $item['user_id'] ? 'selected' : '' ?>><?= e($item['full_name']) ?></option>
        <?php endforeach; ?>
    </select>
</div>
<div class="form-group">
    <label for="scheduled_date">Scheduled date *</label>
    <input type="date" id="scheduled_date" name="scheduled_date" class="form-control"
           value="<?= e($values['scheduled_date'] ?? '') ?>" required data-after-planted
           min="1900-01-01" max="<?= date('Y-m-d', strtotime('+5 years')) ?>">
</div>
<div class="form-group">
    <label for="status">Status *</label>
    <select id="status" name="status" class="form-control" required>
        <?php foreach ($statusList as $status) : ?>
            <option <?= ($values['status'] ?? 'Pending') === $status ? 'selected' : '' ?>><?= e($status) ?></option>
        <?php endforeach; ?>
    </select>
</div>
<div class="form-group">
    <label for="completed_date">Completed date (required if Completed)</label>
    <input type="date" id="completed_date" name="completed_date" class="form-control"
           value="<?= e($values['completed_date'] ?? '') ?>" data-after-planted
           min="1900-01-01" max="<?= date('Y-m-d') ?>">
</div>
<div class="form-group">
    <label for="notes">Notes</label>
    <input type="text" id="notes" name="notes" class="form-control"
           value="<?= e($values['notes'] ?? '') ?>" placeholder="Optional notes" maxlength="255">
</div>
