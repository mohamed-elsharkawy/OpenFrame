<?php
if (!defined('OPENFRAME')) {
    http_response_code(403);
    exit('Direct access is not allowed.');
}

if (!module_user_can_edit('permissions')) {
    abort(403, lang('err.forbidden', 'You are not allowed to do that.'));
}

/**
 * Permissions - Delete profile
 */
csrf_check();

$profile_id = (int) input('profile_id', 0);

if ($profile_id <= 0) {
    flash('danger', lang('permissions.not_found', 'Profile not found.'));
    redirect(url('index.php?module=permissions'));
}

try {
    db_exec('DELETE FROM ' . db_table('permission_assignments') . ' WHERE profile_id = ?', array($profile_id));
    db_exec('DELETE FROM ' . db_table('permission_profiles') . ' WHERE id = ?', array($profile_id));
    flash('success', lang('permissions.deleted', 'Profile deleted.'));
} catch (Exception $e) {
    flash('danger', lang('err_delete_failed') . ': ' . $e->getMessage());
}

redirect(url('index.php?module=permissions'));
