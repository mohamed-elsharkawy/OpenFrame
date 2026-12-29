<?php
if (!defined('OPENFRAME')) {
    http_response_code(403);
    exit('Direct access is not allowed.');
}

/**
 * OpenFrame Lite — Example module: Notes (view)
 *
 * Demonstrates the complete module pattern:
 *   - framework + login guards
 *   - idempotent table creation
 *   - dispatching POST actions to actions/
 *   - read side: edit form + paginated list
 */

require_framework();
require_login();

/* Self-install: create the table on first visit. */
db_exec(
    'CREATE TABLE IF NOT EXISTS ' . db_table('notes') . ' (
        id INT UNSIGNED NOT NULL AUTO_INCREMENT,
        title VARCHAR(120) NOT NULL,
        body TEXT NULL,
        created_at DATETIME NULL,
        updated_at DATETIME NULL,
        PRIMARY KEY (id)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci'
);

/* Dispatch write actions to their own files. */
$action = input('action');
if ($action !== '' && is_file(__DIR__ . '/actions/' . $action . '.php')) {
    require __DIR__ . '/actions/' . $action . '.php';
    exit;
}

/* Read side. */
$editId  = (int) input('edit');
$editing = $editId > 0 ? db_find('notes', $editId) : null;
$page    = db_paginate(
    'SELECT * FROM ' . db_table('notes') . ' ORDER BY id DESC',
    array(),
    max(1, (int) input('page', 1)),
    10
);
$notes = $page['rows'];
?>

<h1 class="h4 mb-3"><i class="bi bi-journal-text me-1"></i><?php echo e(lang('notes.title', 'Notes')); ?></h1>

<div class="row g-4">
    <div class="col-lg-4">
        <div class="card shadow-sm">
            <div class="card-body">
                <h2 class="h6 card-title"><?php echo $editing ? e(lang('notes.edit', 'Edit note')) : e(lang('notes.new', 'New note')); ?></h2>
                <form method="post">
                    <?php echo csrf_field(); ?>
                    <input type="hidden" name="action" value="save">
                    <input type="hidden" name="id" value="<?php echo $editing ? (int) $editing['id'] : 0; ?>">
                    <div class="mb-3">
                        <label class="form-label" for="title"><?php echo e(lang('notes.field_title', 'Title')); ?></label>
                        <input class="form-control" id="title" name="title" required
                               value="<?php echo e($editing ? $editing['title'] : ''); ?>">
                    </div>
                    <div class="mb-3">
                        <label class="form-label" for="body"><?php echo e(lang('notes.field_body', 'Body')); ?></label>
                        <textarea class="form-control" id="body" name="body" rows="4"><?php echo e($editing ? $editing['body'] : ''); ?></textarea>
                    </div>
                    <button class="btn btn-primary" type="submit">
                        <i class="bi bi-save me-1"></i><?php echo $editing ? e(lang('common.update', 'Update')) : e(lang('common.create', 'Create')); ?>
                    </button>
                    <?php if ($editing): ?>
                        <a class="btn btn-outline-secondary" href="<?php echo e(url('index.php?module=notes')); ?>"><?php echo e(lang('common.cancel', 'Cancel')); ?></a>
                    <?php endif; ?>
                </form>
            </div>
        </div>
    </div>

    <div class="col-lg-8">
        <div class="card shadow-sm">
            <div class="table-responsive">
                <table class="table table-striped align-middle mb-0">
                    <thead>
                        <tr>
                            <th>#</th>
                            <th><?php echo e(lang('notes.field_title', 'Title')); ?></th>
                            <th><?php echo e(lang('notes.field_body', 'Body')); ?></th>
                            <th><?php echo e(lang('common.created', 'Created')); ?></th>
                            <th></th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (!$notes): ?>
                            <tr><td colspan="5" class="text-center text-muted py-4"><?php echo e(lang('notes.none', 'No notes yet.')); ?></td></tr>
                        <?php endif; ?>
                        <?php foreach ($notes as $note): ?>
                            <tr>
                                <td><?php echo (int) $note['id']; ?></td>
                                <td><?php echo e($note['title']); ?></td>
                                <td class="small text-muted"><?php echo e(str_limit($note['body'], 60)); ?></td>
                                <td class="small"><?php echo e($note['created_at']); ?></td>
                                <td class="text-nowrap">
                                    <a class="btn btn-sm btn-outline-secondary"
                                       href="<?php echo e(url('index.php?module=notes&edit=' . (int) $note['id'])); ?>">
                                        <i class="bi bi-pencil"></i>
                                    </a>
                                    <form method="post" class="d-inline"
                                          onsubmit="return confirm('<?php echo e(lang('notes.confirm_delete', 'Delete this note?')); ?>');">
                                        <?php echo csrf_field(); ?>
                                        <input type="hidden" name="action" value="delete">
                                        <input type="hidden" name="id" value="<?php echo (int) $note['id']; ?>">
                                        <button class="btn btn-sm btn-outline-danger" type="submit">
                                            <i class="bi bi-trash"></i>
                                        </button>
                                    </form>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <?php if ($page['pages'] > 1): ?>
                <div class="card-footer d-flex justify-content-between align-items-center">
                    <span class="small text-muted">
                        <?php echo e(lang('common.page', 'Page')); ?> <?php echo (int) $page['page']; ?> / <?php echo (int) $page['pages']; ?>
                        (<?php echo (int) $page['total']; ?>)
                    </span>
                    <span>
                        <?php for ($i = 1; $i <= $page['pages']; $i++): ?>
                            <a class="btn btn-sm <?php echo $i === $page['page'] ? 'btn-primary' : 'btn-outline-secondary'; ?>"
                               href="<?php echo e(url('index.php?module=notes&page=' . $i)); ?>"><?php echo $i; ?></a>
                        <?php endfor; ?>
                    </span>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>
