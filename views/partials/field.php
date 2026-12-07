<?php
$id = ($prefix ?? 'f') . '-' . $name;
$value = $this->old($name, $default ?? '');
$error = $this->error($name);
$required = $required ?? true;
$type = $type ?? 'text';
$attrs = 'id="' . e($id) . '" name="' . e($name) . '"'
    . ($required ? ' required' : '')
    . (isset($autocomplete) ? ' autocomplete="' . e($autocomplete) . '"' : '')
    . (isset($placeholder) ? ' placeholder="' . e($placeholder) . '"' : '')
    . (isset($maxlength) ? ' maxlength="' . (int) $maxlength . '"' : '')
    . ($error ? ' aria-invalid="true" aria-describedby="' . e($id) . '-error"' : '');
?>
<div class="field<?= $error ? ' has-error' : '' ?><?= isset($span) ? ' ' . e($span) : '' ?>">
    <label for="<?= e($id) ?>"><?= e($label) ?><?php if (!$required): ?> <span class="field__opt">optional</span><?php endif; ?></label>
    <?php if ($type === 'textarea'): ?>
        <textarea <?= $attrs ?> rows="<?= (int) ($rows ?? 4) ?>"<?= isset($counter) ? ' data-counter' : '' ?>><?= e($value) ?></textarea>
        <?php if (isset($counter)): ?><p class="field__count" data-counter-out aria-hidden="true">0 / <?= (int) $maxlength ?></p><?php endif; ?>
    <?php else: ?>
        <input <?= $attrs ?> type="<?= e($type) ?>" value="<?= e($value) ?>"<?= isset($inputmode) ? ' inputmode="' . e($inputmode) . '"' : '' ?>>
    <?php endif; ?>
    <?php if ($error): ?><p class="field__error" id="<?= e($id) ?>-error"><?= e($error) ?></p><?php endif; ?>
</div>
