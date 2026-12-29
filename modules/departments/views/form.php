<?php
/**
 * Departments - Create/edit form
 *
 * @var array $department
 * @var array $parent_options
 * @var array $users
 * @var array $members
 */
$department = $department ?? array();
$parent_options = $parent_options ?? array();
$users = $users ?? array();
$members = $members ?? array();
$department_id = (int) ($department['id'] ?? 0);
?>

<div class="d-flex justify-content-between align-items-center mb-3">
    <h1 class="h3 mb-0"><i class="bi bi-diagram-3 me-2"></i><?= e($page_title) ?></h1>
    <a href="<?= url('index.php?module=departments') ?>" class="btn btn-outline-secondary">
        <i class="bi bi-arrow-left me-1"></i> <?= e(lang('back', 'Back')) ?>
    </a>
</div>

<form method="post" action="<?= url('index.php?module=departments&action=save') ?>">
    <?= csrf_field() ?>
    <input type="hidden" name="department_id" value="<?= $department_id ?>">

    <div class="row">
        <div class="col-lg-8">
            <div class="card mb-4">
                <div class="card-header"><h5 class="mb-0"><?= e(lang('mb_basic_info', 'Basic information')) ?></h5></div>
                <div class="card-body">
                    <div class="row mb-3">
                        <label class="col-sm-3 col-form-label"><?= e(lang('mb_name_en', 'Name (English)')) ?> <span class="text-danger">*</span></label>
                        <div class="col-sm-9">
                            <input type="text" class="form-control" name="name_en" id="name_en" value="<?= e($department['name_en']) ?>" required>
                        </div>
                    </div>
                    <div class="row mb-3">
                        <label class="col-sm-3 col-form-label"><?= e(lang('mb_name_ar', 'Name (Arabic)')) ?></label>
                        <div class="col-sm-9">
                            <input type="text" class="form-control" name="name_ar" value="<?= e($department['name_ar']) ?>" dir="rtl">
                        </div>
                    </div>
                    <div class="row mb-3">
                        <label class="col-sm-3 col-form-label"><?= e(lang('departments.code', 'Code')) ?></label>
                        <div class="col-sm-9">
                            <div class="input-group" style="max-width: 160px;">
                                <input type="text" class="form-control font-monospace text-uppercase" name="code" id="code"
                                       value="<?= e($department['code']) ?>" maxlength="3" pattern="[A-Za-z0-9]{3}"
                                       title="<?= e(lang('departments.code_help', '3 letters derived from the English name.')) ?>">
                                <button type="button" class="btn btn-outline-secondary" id="code_refresh" title="<?= e(lang('refresh', 'Refresh')) ?>">
                                    <i class="bi bi-arrow-repeat"></i>
                                </button>
                            </div>
                            <div class="form-text"><?= e(lang('departments.code_help', '3 letters derived from the English name.')) ?></div>
                        </div>
                    </div>
                    <div class="row mb-3">
                        <label class="col-sm-3 col-form-label"><?= e(lang('departments.parent', 'Parent department')) ?></label>
                        <div class="col-sm-9">
                            <select class="form-select select2-single" name="parent_id" id="parent_id">
                                <option value=""><?= e(lang('departments.no_parent', '- No parent (top level) -')) ?></option>
                                <?php foreach ($parent_options as $option): ?>
                                    <option value="<?= (int) $option['id'] ?>" <?= (int) ($department['parent_id'] ?? 0) === (int) $option['id'] ? 'selected' : '' ?>>
                                        <?= e(of_localized($option)) ?> (<?= e($option['code'] ?: '---') ?>)
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>
                    <div class="form-check form-switch">
                        <input class="form-check-input" type="checkbox" name="is_active" id="is_active" value="1" <?= !empty($department['is_active']) ? 'checked' : '' ?>>
                        <label class="form-check-label" for="is_active"><?= e(lang('active', 'Active')) ?></label>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-lg-4">
            <div class="card mb-4">
                <div class="card-header"><h5 class="mb-0"><?= e(lang('permissions.members', 'Members')) ?></h5></div>
                <div class="card-body">
                    <select class="form-select select2-multi" name="members[]" multiple>
                        <?php foreach ($users as $u): ?>
                            <option value="<?= (int) $u['id'] ?>" <?= in_array((int) $u['id'], $members, true) ? 'selected' : '' ?>>
                                <?= e($u['full_name']) ?> (<?= e($u['level']) ?>)
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>

            <div class="card mb-4">
                <div class="card-body d-grid gap-2">
                    <button type="submit" class="btn btn-primary"><i class="bi bi-save me-1"></i><?= e(lang('save', 'Save')) ?></button>
                    <a href="<?= url('index.php?module=departments') ?>" class="btn btn-outline-secondary"><?= e(lang('cancel', 'Cancel')) ?></a>
                </div>
            </div>
        </div>
    </div>
</form>

<script>
/**
 * Derive a 3-letter code from the English name (mirrors of_department_code()).
 */
function deriveDepartmentCode(name) {
    const words = String(name || '').toUpperCase().split(/[^A-Z0-9]+/).filter(Boolean);
    let code = '';
    for (const w of words) {
        code += w[0];
        if (code.length >= 3) break;
    }
    if (words.length) {
        const first = words[0].replace(/[^A-Z0-9]/g, '');
        for (let i = 1; code.length < 3 && i < first.length; i++) {
            code += first[i];
        }
    }
    code = code.replace(/[^A-Z0-9]/g, '').substring(0, 3);
    return code.padEnd(3, 'X');
}

(function () {
    const nameInput = document.getElementById('name_en');
    const codeInput = document.getElementById('code');
    if (!nameInput || !codeInput) return;

    // Auto-fill while the code still matches the auto value (never overwrite a manual code).
    nameInput.addEventListener('input', function () {
        const auto = deriveDepartmentCode(nameInput.value);
        if (codeInput.value === '' || codeInput.dataset.auto === '1') {
            codeInput.value = auto;
            codeInput.dataset.auto = '1';
        }
    });

    codeInput.addEventListener('input', function () {
        codeInput.dataset.auto = '0';
        codeInput.value = codeInput.value.toUpperCase().replace(/[^A-Z0-9]/g, '').substring(0, 3);
    });

    document.getElementById('code_refresh').addEventListener('click', function () {
        codeInput.value = deriveDepartmentCode(nameInput.value);
        codeInput.dataset.auto = '1';
    });
})();
</script>
