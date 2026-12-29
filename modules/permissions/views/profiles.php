<?php
/**
 * Permissions - Profiles list
 */
$profiles = $profiles ?? array();
$departments = $departments ?? array();
$assignments_count = $assignments_count ?? array();
?>

<div class="d-flex justify-content-between align-items-center mb-3">
    <h1 class="h3 mb-0"><i class="bi bi-shield-lock me-2"></i><?= e(lang('permissions.title', 'Permissions')) ?></h1>
    <div class="btn-group">
        <a href="<?= url('index.php?module=departments') ?>" class="btn btn-outline-secondary">
            <i class="bi bi-diagram-3 me-1"></i> <?= e(lang('permissions.departments', 'Departments')) ?>
        </a>
        <a href="<?= url('index.php?module=permissions&action=profile_create') ?>" class="btn btn-primary">
            <i class="bi bi-plus-circle me-1"></i> <?= e(lang('permissions.new_profile', 'New profile')) ?>
        </a>
    </div>
</div>

<div class="card">
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover mb-0 align-middle">
                <thead class="table-light">
                    <tr>
                        <th><?= e(lang('mb_name', 'Name')) ?></th>
                        <th><?= e(lang('mb_slug', 'Slug')) ?></th>
                        <th><?= e(lang('permissions.modules', 'Modules')) ?></th>
                        <th><?= e(lang('permissions.permissions', 'Permissions')) ?></th>
                        <th><?= e(lang('permissions.assigned_to', 'Assigned to')) ?></th>
                        <th><?= e(lang('mb_status', 'Status')) ?></th>
                        <th class="text-end"><?= e(lang('actions', 'Actions')) ?></th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($profiles)): ?>
                        <tr>
                            <td colspan="7" class="text-center text-muted py-5">
                                <i class="bi bi-shield display-4 d-block mb-2"></i>
                                <?= e(lang('permissions.no_profiles', 'No permission profiles yet.')) ?>
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($profiles as $profile): ?>
                            <?php
                            $perms = json_decode((string) $profile['permissions'], true) ?: array();
                            $mods = json_decode((string) $profile['module_permissions'], true) ?: array();
                            ?>
                            <tr>
                                <td>
                                    <strong><?= e(of_localized($profile)) ?></strong>
                                    <?php if (!empty($profile['description_en']) || !empty($profile['description_ar'])): ?>
                                        <br><small class="text-muted"><?= e(of_localized($profile, 'description_en', 'description_ar')) ?></small>
                                    <?php endif; ?>
                                </td>
                                <td><code><?= e($profile['slug']) ?></code></td>
                                <td><span class="badge bg-info"><?= count($mods) ?></span></td>
                                <td><span class="badge bg-secondary"><?= count($perms) ?></span></td>
                                <td><span class="badge bg-primary"><?= (int) ($assignments_count[(int) $profile['id']] ?? 0) ?></span></td>
                                <td>
                                    <span class="badge bg-<?= $profile['is_active'] ? 'success' : 'secondary' ?>">
                                        <?= $profile['is_active'] ? e(lang('active', 'Active')) : e(lang('inactive', 'Inactive')) ?>
                                    </span>
                                </td>
                                <td class="text-end">
                                    <div class="btn-group btn-group-sm">
                                        <a href="<?= url('index.php?module=permissions&action=profile_edit&profile_id=' . (int) $profile['id']) ?>" class="btn btn-outline-primary" title="<?= e(lang('edit', 'Edit')) ?>">
                                            <i class="bi bi-pencil"></i>
                                        </a>
                                        <form method="post" action="<?= url('index.php?module=permissions&action=delete_profile') ?>" class="d-inline" onsubmit="return confirm('<?= e(lang('confirm_delete')) ?>')">
                                            <?= csrf_field() ?>
                                            <input type="hidden" name="profile_id" value="<?= (int) $profile['id'] ?>">
                                            <button type="submit" class="btn btn-outline-danger" title="<?= e(lang('delete', 'Delete')) ?>">
                                                <i class="bi bi-trash"></i>
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
