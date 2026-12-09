<?php defined('GREENLEDGER') or exit; ?>
<div class="form-group">
    <label for="location_name">Location name *</label>
    <input type="text" id="location_name" name="location_name" class="form-control"
           value="<?= e($values['location_name'] ?? '') ?>" placeholder="e.g. Library Garden" required maxlength="100">
</div>
<div class="form-group">
    <label for="description">Description</label>
    <input type="text" id="description" name="description" class="form-control"
           value="<?= e($values['description'] ?? '') ?>" placeholder="Optional" maxlength="255">
</div>
