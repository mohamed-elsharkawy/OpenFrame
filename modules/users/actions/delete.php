<?php
if (!defined('OPENFRAME')) {
    http_response_code(403);
    exit('Direct access is not allowed.');
}

if (!module_user_can_edit('users')) {
    abort(403, lang('err.forbidden', 'You are not allowed to do that.'));
}

/**
 * OpenFrame — Module: Users / Action: delete
 * Delete a user (cannot delete yourself).
 */

require_framework();
require_any_level(['superadmin', 'admin']);

csrf_check();

$deleteId = (int) input('delete_id');
$actor    = current_user();
$target   = $deleteId > 0 ? db_find('users', $deleteId) : null;

if (!$target) {
    flash('danger', lang('msg.not_found', 'Not found.'));
} elseif ($deleteId === (int) app_session_get('user_id', 0)) {
    flash('danger', lang('users.cannot_delete_self', 'You cannot delete your own account.'));
} elseif ($target['level'] === 'superadmin' && $actor['level'] !== 'superadmin') {
    abort(403, lang('err.forbidden', 'You are not allowed to do that.'));
} elseif ($target['level'] === 'superadmin' && db_count('users', 'level = ?', array('superadmin')) <= 1) {
    flash('danger', lang('users.last_superadmin', 'At least one superadmin account must remain.'));
} else {
    db_delete('users', 'id = ?', [$deleteId]);
    flash('success', lang('msg.deleted', 'User deleted.'));
}

redirect(url('index.php?module=users'));
