<?php
/**
 * Permissions - Profile create/edit
 *
 * @var array $profile
 * @var array $modules            scanned modules
 * @var array $known_permissions  permission keys discovered in code
 * @var array $users
 * @var array $departments
 * @var array $assigned_users
 * @var array $assigned_departments
 */
$profile = $profile ?? array();
$modules = $modules ?? array();
$known_permissions = $known_permissions ?? array();
$users = $users ?? array();
$departments = $departments ?? array();
$assigned_users = $assigned_users ?? array();
$assigned_departments = $assigned_departments ?? array();

$profile_id = (int) ($profile['id'] ?? 0);
$selected_perms = json_decode((string) ($profile['permissions'] ?? '[]'), true);
$selected_perms = is_array($selected_perms) ? $selected_perms : array();
$selected_modules = json_decode((string) ($profile['module_permissions'] ?? '{}'), true);
$selected_modules = is_array($selected_modules) ? $selected_modules : array();
?>

<div class="d-flex justify-content-between align-items-center mb-3">
    <h1 class="h3 mb-0"><i class="bi bi-shield-lock me-2"></i><?= e($page_title) ?></h1>
    <a href="<?= url('index.php?module=permissions') ?>" class="btn btn-outline-secondary">
        <i class="bi bi-arrow-left me-1"></i> <?= e(lang('back', 'Back')) ?>
    </a>
</div>

<form method="post" action="<?= url('index.php?module=permissions&action=save_profile') ?>">
    <?= csrf_field() ?>
    <input type="hidden" name="profile_id" value="<?= $profile_id ?>">

    <div class="row">
        <div class="col-lg-8">
            <div class="card mb-4">
                <div class="card-header"><h5 class="mb-0"><?= e(lang('mb_basic_info', 'Basic information')) ?></h5></div>
                <div class="card-body">
                    <div class="row mb-3">
                        <label class="col-sm-3 col-form-label"><?= e(lang('mb_name_en', 'Name (English)')) ?> <span class="text-danger">*</span></label>
                        <div class="col-sm-9">
                            <input type="text" class="form-control" name="name_en" value="<?= e($profile['name_en']) ?>" required>
                        </div>
                    </div>
                    <div class="row mb-3">
                        <label class="col-sm-3 col-form-label"><?= e(lang('mb_name_ar', 'Name (Arabic)')) ?></label>
                        <div class="col-sm-9">
                            <input type="text" class="form-control" name="name_ar" value="<?= e($profile['name_ar']) ?>" dir="rtl">
                        </div>
                    </div>
                    <div class="row mb-3">
                        <label class="col-sm-3 col-form-label"><?= e(lang('mb_slug', 'Slug')) ?></label>
                        <div class="col-sm-9">
                            <input type="text" class="form-control" name="slug" value="<?= e($profile['slug']) ?>" pattern="[a-z0-9_\-]+" placeholder="<?= e(lang('permissions.slug_auto', 'auto from English name when empty')) ?>">
                        </div>
                    </div>
                    <div class="row mb-3">
                        <label class="col-sm-3 col-form-label"><?= e(lang('mb_description_en', 'Description (English)')) ?></label>
                        <div class="col-sm-9">
                            <textarea class="form-control" name="description_en" rows="2"><?= e($profile['description_en']) ?></textarea>
                        </div>
                    </div>
                    <div class="row mb-3">
                        <label class="col-sm-3 col-form-label"><?= e(lang('mb_description_ar', 'Description (Arabic)')) ?></label>
                        <div class="col-sm-9">
                            <textarea class="form-control" name="description_ar" rows="2" dir="rtl"><?= e($profile['description_ar']) ?></textarea>
                        </div>
                    </div>
                    <div class="form-check form-switch">
                        <input class="form-check-input" type="checkbox" name="is_active" id="is_active" value="1" <?= !empty($profile['is_active']) ? 'checked' : '' ?>>
                        <label class="form-check-label" for="is_active"><?= e(lang('active', 'Active')) ?></label>
                    </div>
                </div>
            </div>

            <div class="card mb-4">
                <div class="card-header d-flex justify-content-between align-items-center flex-wrap gap-2">
                    <h5 class="mb-0"><?= e(lang('permissions.module_access', 'Module access')) ?></h5>
                    <div class="btn-group btn-group-sm">
                        <button type="button" class="btn btn-outline-primary" onclick="permToggleAll('[data-mod-perm]', true)">
                            <i class="bi bi-check-all me-1"></i><?= e(lang('permissions.select_all', 'Select all')) ?>
                        </button>
                        <button type="button" class="btn btn-outline-secondary" onclick="permToggleAll('[data-mod-perm]', false)">
                            <i class="bi bi-x-square me-1"></i><?= e(lang('permissions.unselect_all', 'Unselect all')) ?>
                        </button>
                    </div>
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive" style="max-height: 420px; overflow-y: auto;">
                        <table class="table table-sm table-hover mb-0 align-middle">
                            <thead class="table-light" style="position: sticky; top: 0;">
                                <tr>
                                    <th><?= e(lang('common.module', 'Module')) ?></th>
                                    <th class="text-center" style="width: 90px;">
                                        <input class="form-check-input" type="checkbox" title="<?= e(lang('permissions.select_all', 'Select all')) ?>"
                                               onclick="permToggleAll('[data-mod-perm][data-flag=view]', this.checked)">
                                        <?= e(lang('common.view', 'View')) ?>
                                    </th>
                                    <th class="text-center" style="width: 90px;">
                                        <input class="form-check-input" type="checkbox" title="<?= e(lang('permissions.select_all', 'Select all')) ?>"
                                               onclick="permToggleAll('[data-mod-perm][data-flag=edit]', this.checked)">
                                        <?= e(lang('edit', 'Edit')) ?>
                                    </th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($modules as $slug => $mod): ?>
                                    <tr>
                                        <td>
                                            <strong><?= e(of_localized($mod)) ?></strong>
                                            <br><small class="text-muted"><?= e($mod['group_en']) ?> &middot; <code><?= e($slug) ?></code></small>
                                        </td>
                                        <?php foreach (array('view', 'edit') as $flag): ?>
                                            <td class="text-center">
                                                <input class="form-check-input" type="checkbox" data-mod-perm data-flag="<?= $flag ?>"
                                                       name="module_perm[<?= e($slug) ?>][<?= $flag ?>]" value="1"
                                                       <?= !empty($selected_modules[$slug][$flag]) ? 'checked' : '' ?>>
                                            </td>
                                        <?php endforeach; ?>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <div class="card mb-4">
                <div class="card-header d-flex justify-content-between align-items-center flex-wrap gap-2">
                    <h5 class="mb-0"><?= e(lang('permissions.permissions', 'Permissions')) ?></h5>
                    <div class="btn-group btn-group-sm">
                        <button type="button" class="btn btn-outline-primary" onclick="permToggleAll('[data-perm]', true)">
                            <i class="bi bi-check-all me-1"></i><?= e(lang('permissions.select_all', 'Select all')) ?>
                        </button>
                        <button type="button" class="btn btn-outline-secondary" onclick="permToggleAll('[data-perm]', false)">
                            <i class="bi bi-x-square me-1"></i><?= e(lang('permissions.unselect_all', 'Unselect all')) ?>
                        </button>
                    </div>
                </div>
                <div class="card-body">
                    <?php if ($known_permissions): ?>
                        <div class="row">
                            <?php foreach ($known_permissions as $perm): ?>
                                <div class="col-md-6">
                                    <div class="form-check">
                                        <input class="form-check-input" type="checkbox" name="perms[]" data-perm
                                               value="<?= e($perm) ?>" id="perm_<?= e(str_replace(array('.', '-'), '_', $perm)) ?>"
                                               <?= in_array($perm, $selected_perms, true) ? 'checked' : '' ?>>
                                        <label class="form-check-label" for="perm_<?= e(str_replace(array('.', '-'), '_', $perm)) ?>">
                                            <code><?= e($perm) ?></code>
                                        </label>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php else: ?>
                        <p class="text-muted mb-0"><?= e(lang('permissions.none_discovered', 'No permission keys discovered yet.')) ?></p>
                    <?php endif; ?>

                    <hr>
                    <label class="form-label"><?= e(lang('permissions.extra', 'Additional permissions (one per line)')) ?></label>
                    <?php
                    $extra = array_diff($selected_perms, $known_permissions);
                    ?>
                    <textarea class="form-control font-monospace" name="extra_permissions" rows="3" placeholder="custom.permission.key"><?= e(implode("\n", $extra)) ?></textarea>
                </div>
            </div>
        </div>

        <div class="col-lg-4">
            <div class="card mb-4">
                <div class="card-header"><h5 class="mb-0"><?= e(lang('permissions.assign_users', 'Assign to users')) ?></h5></div>
                <div class="card-body">
                    <select class="form-select select2-multi" name="assign_users[]" multiple size="8">
                        <?php foreach ($users as $u): ?>
                            <option value="<?= (int) $u['id'] ?>" <?= in_array((int) $u['id'], $assigned_users, true) ? 'selected' : '' ?>>
                                <?= e($u['full_name']) ?> (<?= e($u['username']) ?>)
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <div class="form-text"><?= e(lang('permissions.multi_hint', 'Ctrl/Cmd-click for multiple.')) ?></div>
                </div>
            </div>

            <div class="card mb-4">
                <div class="card-header"><h5 class="mb-0"><?= e(lang('permissions.assign_departments', 'Assign to departments')) ?></h5></div>
                <div class="card-body">
                    <?php if (empty($departments)): ?>
                        <p class="text-muted mb-0">
                            <?= e(lang('permissions.no_departments', 'No departments yet.')) ?>
                            <a href="<?= url('index.php?module=permissions&action=departments') ?>"><?= e(lang('permissions.departments', 'Departments')) ?></a>
                        </p>
                    <?php else: ?>
                        <select class="form-select select2-multi" name="assign_departments[]" multiple size="6">
                            <?php foreach ($departments as $d): ?>
                                <option value="<?= (int) $d['id'] ?>" <?= in_array((int) $d['id'], $assigned_departments, true) ? 'selected' : '' ?>>
                                    <?= e(of_localized($d)) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    <?php endif; ?>
                </div>
            </div>

            <div class="card mb-4">
                <div class="card-body d-grid gap-2">
                    <button type="submit" class="btn btn-primary">
                        <i class="bi bi-save me-1"></i> <?= e(lang('save', 'Save')) ?>
                    </button>
                    <a href="<?= url('index.php?module=permissions') ?>" class="btn btn-outline-secondary"><?= e(lang('cancel', 'Cancel')) ?></a>
                </div>
            </div>
        </div>
    </div>
</form>

<script>
/**
 * Check/uncheck every checkbox matching a selector.
 * Used by the select-all buttons for module and permission checkboxes.
 */
function permToggleAll(selector, checked) {
    document.querySelectorAll(selector).forEach(function (cb) {
        cb.checked = checked;
    });
}
</script>
