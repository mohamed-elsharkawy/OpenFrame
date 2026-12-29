<?php
if (!defined('OPENFRAME')) {
    http_response_code(403);
    exit('Direct access is not allowed.');
}

if (!module_user_can_edit('departments')) {
    abort(403, lang('err.forbidden', 'You are not allowed to do that.'));
}

/**
 * Departments - Delete
 */
csrf_check();

$department_id = (int) input('department_id', 0);

if ($department_id <= 0) {
    flash('danger', lang('departments.not_found', 'Department not found.'));
    redirect(url('index.php?module=departments'));
}

try {
    $children = db_row('SELECT COUNT(*) AS cnt FROM ' . db_table('departments') . ' WHERE parent_id = ?', array($department_id));
    if ($children && (int) $children['cnt'] > 0) {
        flash('danger', lang('departments.has_children', 'Cannot delete a department that has sub-departments.'));
        redirect(url('index.php?module=departments'));
    }

    db_exec('DELETE FROM ' . db_table('department_members') . ' WHERE department_id = ?', array($department_id));
    db_exec('DELETE FROM ' . db_table('permission_assignments') . ' WHERE assignee_type = ? AND assignee_id = ?', array('department', $department_id));
    db_exec('DELETE FROM ' . db_table('departments') . ' WHERE id = ?', array($department_id));

    flash('success', lang('departments.deleted', 'Department deleted.'));
} catch (Exception $e) {
    flash('danger', lang('err_delete_failed') . ': ' . $e->getMessage());
}

redirect(url('index.php?module=departments'));
