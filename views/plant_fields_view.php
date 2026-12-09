<?php defined('GREENLEDGER') or exit; ?>
<div class="form-group">
    <label for="tag_code">Tag code *</label>
    <input type="text" id="tag_code" name="tag_code" class="form-control"
           value="<?= e($values['tag_code'] ?? '') ?>" placeholder="GL-0001" required maxlength="7"
           pattern="[Gg][Ll]-[0-9]{4}" data-message="Use the format GL-0001.">
</div>
<div class="form-group">
    <label for="species_id">Species *</label>
    <select id="species_id" name="species_id" class="form-control" required>
        <option value="">Select species</option>
        <?php foreach ($speciesList as $item) : ?>
            <option value="<?= e($item['species_id']) ?>"
                <?= ($values['species_id'] ?? '') == $item['species_id'] ? 'selected' : '' ?>>
                <?= e($item['common_name'] . ' (' . $item['scientific_name'] . ')') ?>
            </option>
        <?php endforeach; ?>
    </select>
</div>
<div class="form-group">
    <label for="location_id">Location *</label>
    <select id="location_id" name="location_id" class="form-control" required>
        <option value="">Select location</option>
        <?php foreach ($locationList as $item) : ?>
            <option value="<?= e($item['location_id']) ?>"
                <?= ($values['location_id'] ?? '') == $item['location_id'] ? 'selected' : '' ?>>
                <?= e($item['location_name']) ?>
            </option>
        <?php endforeach; ?>
    </select>
</div>
<div class="form-group">
    <label for="date_planted">Date planted *</label>
    <input type="date" id="date_planted" name="date_planted" class="form-control"
           value="<?= e($values['date_planted'] ?? '') ?>" required
           min="1900-01-01" max="<?= date('Y-m-d') ?>">
</div>
<div class="form-group">
    <label for="health_status">Health status *</label>
    <select id="health_status" name="health_status" class="form-control" required>
        <?php foreach ($statusList as $status) : ?>
            <option <?= ($values['health_status'] ?? 'Healthy') === $status ? 'selected' : '' ?>><?= e($status) ?></option>
        <?php endforeach; ?>
    </select>
</div>
<div class="form-group">
    <label for="remarks">Remarks</label>
    <input type="text" id="remarks" name="remarks" class="form-control"
           value="<?= e($values['remarks'] ?? '') ?>" placeholder="Optional notes" maxlength="255">
</div>
