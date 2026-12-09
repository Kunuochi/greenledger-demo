<?php defined('GREENLEDGER') or exit; ?>
<div class="form-group">
    <label for="category_id">Category *</label>
    <select id="category_id" name="category_id" class="form-control" required>
        <option value="">Select category</option>
        <?php foreach ($categoryList as $item) : ?>
            <option value="<?= e($item['category_id']) ?>"
                <?= ($values['category_id'] ?? '') == $item['category_id'] ? 'selected' : '' ?>><?= e($item['category_name']) ?></option>
        <?php endforeach; ?>
    </select>
</div>
<div class="form-group">
    <label for="common_name">Common name *</label>
    <input type="text" id="common_name" name="common_name" class="form-control"
           value="<?= e($values['common_name'] ?? '') ?>" placeholder="e.g. Narra" required maxlength="100">
</div>
<div class="form-group">
    <label for="scientific_name">Scientific name *</label>
    <input type="text" id="scientific_name" name="scientific_name" class="form-control"
           value="<?= e($values['scientific_name'] ?? '') ?>" placeholder="e.g. Pterocarpus indicus" required maxlength="150">
</div>
