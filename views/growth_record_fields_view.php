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
    <label for="measured_on">Date measured *</label>
    <input type="date" id="measured_on" name="measured_on" class="form-control"
           value="<?= e($values['measured_on'] ?? date('Y-m-d')) ?>" required data-after-planted
           min="1900-01-01" max="<?= date('Y-m-d') ?>">
</div>
<div class="form-group">
    <label for="height_cm">Height in cm *</label>
    <input type="number" id="height_cm" name="height_cm" class="form-control"
           value="<?= e($values['height_cm'] ?? '') ?>" placeholder="e.g. 125.50" required
           min="0.01" max="99999.99" step="0.01">
</div>
<div class="form-group">
    <label for="stem_diameter_cm">Stem diameter in cm</label>
    <input type="number" id="stem_diameter_cm" name="stem_diameter_cm" class="form-control"
           value="<?= e($values['stem_diameter_cm'] ?? '') ?>" placeholder="Optional"
           min="0.01" max="9999.99" step="0.01">
</div>
<div class="form-group">
    <label for="remarks">Remarks</label>
    <input type="text" id="remarks" name="remarks" class="form-control"
           value="<?= e($values['remarks'] ?? '') ?>" placeholder="Optional notes" maxlength="255">
</div>
