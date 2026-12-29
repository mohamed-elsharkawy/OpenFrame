<?php
/**
 * Departments - List
 *
 * @var array $departments
 * @var array $member_counts
 */
$departments = $departments ?? array();
$member_counts = $member_counts ?? array();
?>

<div class="d-flex justify-content-between align-items-center mb-3">
    <h1 class="h3 mb-0"><i class="bi bi-diagram-3 me-2"></i><?= e(lang('departments.title', 'Departments')) ?></h1>
    <a href="<?= url('index.php?module=departments&action=create') ?>" class="btn btn-primary">
        <i class="bi bi-plus-circle me-1"></i> <?= e(lang('departments.new', 'New department')) ?>
    </a>
</div>

<div class="card">
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover mb-0 align-middle">
                <thead class="table-light">
                    <tr>
                        <th style="width: 90px;"><?= e(lang('departments.code', 'Code')) ?></th>
                        <th><?= e(lang('mb_name', 'Name')) ?></th>
                        <th><?= e(lang('departments.parent', 'Parent')) ?></th>
                        <th><?= e(lang('permissions.members', 'Members')) ?></th>
                        <th><?= e(lang('mb_status', 'Status')) ?></th>
                        <th class="text-end"><?= e(lang('actions', 'Actions')) ?></th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($departments)): ?>
                        <tr>
                            <td colspan="6" class="text-center text-muted py-5">
                                <i class="bi bi-diagram-3 display-4 d-block mb-2"></i>
                                <?= e(lang('permissions.no_departments', 'No departments yet.')) ?>
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($departments as $dept): ?>
                            <tr>
                                <td><span class="badge bg-dark font-monospace"><?= e($dept['code'] ?: '---') ?></span></td>
                                <td>
                                    <strong><?= e(of_localized($dept)) ?></strong>
                                    <br><small class="text-muted"><code><?= e($dept['slug']) ?></code></small>
                                </td>
                                <td>
                                    <?php if (!empty($dept['parent_id'])): ?>
                                        <i class="bi bi-arrow-return-right text-muted me-1"></i><?= e(of_localized(array('name_en' => $dept['parent_name_en'], 'name_ar' => $dept['parent_name_ar']))) ?>
                                    <?php else: ?>
                                        <span class="text-muted">-</span>
                                    <?php endif; ?>
                                </td>
                                <td><span class="badge bg-info"><?= (int) ($member_counts[(int) $dept['id']] ?? 0) ?></span></td>
                                <td>
                                    <span class="badge bg-<?= $dept['is_active'] ? 'success' : 'secondary' ?>">
                                        <?= $dept['is_active'] ? e(lang('active', 'Active')) : e(lang('inactive', 'Inactive')) ?>
                                    </span>
                                </td>
                                <td class="text-end">
                                    <div class="btn-group btn-group-sm">
                                        <a href="<?= url('index.php?module=departments&action=edit&department_id=' . (int) $dept['id']) ?>" class="btn btn-outline-primary" title="<?= e(lang('edit', 'Edit')) ?>">
                                            <i class="bi bi-pencil"></i>
                                        </a>
                                        <form method="post" action="<?= url('index.php?module=departments&action=delete') ?>" class="d-inline" onsubmit="return confirm('<?= e(lang('confirm_delete')) ?>')">
                                            <?= csrf_field() ?>
                                            <input type="hidden" name="department_id" value="<?= (int) $dept['id'] ?>">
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
