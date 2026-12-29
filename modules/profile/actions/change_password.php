<?php
if (!defined('OPENFRAME')) {
    http_response_code(403);
    exit('Direct access is not allowed.');
}

/**
 * OpenFrame - Module: Profile / Action: change_password
 * Change the current user's own password.
 */

require_framework();
require_login();
csrf_check();

$user = current_user();
if (!$user) {
    redirect(url('index.php?module=login'));
}

$current = input('current_password');
$new     = input('new_password');
$confirm = input('confirm_password');

if (!password_check($current, $user['password_hash'])) {
    flash('danger', lang('profile.current_password_invalid', 'The current password is not correct.'));
    redirect(url('index.php?module=profile'));
}

if (strlen($new) < 8) {
    flash('danger', lang('users.password_short', 'The password must be at least 8 characters long.'));
    redirect(url('index.php?module=profile'));
}

if ($new !== $confirm) {
    flash('danger', lang('profile.password_mismatch', 'The new passwords do not match.'));
    redirect(url('index.php?module=profile'));
}

db_update('users', array(
    'password_hash' => password_store($new),
    'updated_at'    => now(),
), 'id = ?', array((int) $user['id']));

flash('success', lang('profile.password_changed', 'Your password has been changed.'));
redirect(url('index.php?module=profile'));
