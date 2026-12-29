<?php
if (!defined('OPENFRAME')) {
    http_response_code(403);
    exit('Direct access is not allowed.');
}

if (!module_user_can_edit('users')) {
    abort(403, lang('err.forbidden', 'You are not allowed to do that.'));
}

/**
 * OpenFrame — Module: Users / Action: save_user
 * Create or update a user.
 */

require_framework();
require_any_level(['superadmin', 'admin']);

csrf_check();

$username = input('username');
$fullName = input('full_name');
$password = input('password');
$level = input('level');
$permList = array();
if (isset($_POST['permissions']) && is_array($_POST['permissions'])) {
    foreach ($_POST['permissions'] as $perm) {
        if (is_string($perm) && $perm !== '') {
            $permList[] = $perm;
        }
    }
}
$permissions = implode(',', $permList);

$errors = [];

if ($username === '') {
    $errors[] = lang('common.name', 'Username') . ' ' . lang('common.required', 'is required.');
}
if ($fullName === '') {
    $errors[] = lang('common.full_name', 'Full Name') . ' ' . lang('common.required', 'is required.');
}
if ($level === '') {
    $errors[] = lang('common.level', 'Level') . ' ' . lang('common.required', 'is required.');
} elseif (!in_array($level, array('superadmin', 'admin', 'user'), true)) {
    $errors[] = lang('users.invalid_level', 'Invalid permission level.');
}
if ($password !== '' && strlen($password) < 8) {
    $errors[] = lang('users.password_short', 'The password must be at least 8 characters long.');
}

$userId = (int) input('user_id');
$isEdit = $userId > 0;
$actor  = current_user();
$target = $isEdit ? db_find('users', $userId) : null;

if ($isEdit && !$target) {
    flash('danger', lang('msg.not_found', 'Not found.'));
    redirect(url('index.php?module=users'));
    exit;
}

// Only superadmins may manage superadmin accounts or grant that level.
if ($actor['level'] !== 'superadmin') {
    if (($target && $target['level'] === 'superadmin') || $level === 'superadmin') {
        abort(403, lang('err.forbidden', 'You are not allowed to do that.'));
    }
}

// Never demote the last superadmin.
if ($target && $target['level'] === 'superadmin' && $level !== 'superadmin') {
    if (db_count('users', 'level = ?', array('superadmin')) <= 1) {
        $errors[] = lang('users.last_superadmin', 'At least one superadmin account must remain.');
    }
}

// Check username uniqueness
if ($username !== '') {
    $existing = db_row('SELECT id FROM ' . db_table('users') . ' WHERE username = ? AND id <> ?', [$username, $userId]);
    if ($existing) {
        $errors[] = lang('common.name', 'Username') . ' ' . lang('msg.error', 'already exists.');
    }
}

if (empty($errors)) {
    $data = [
        'username'    => $username,
        'full_name'   => $fullName,
        'level'       => $level,
        'permissions' => $permissions !== '' ? $permissions : null,
        'updated_at'  => now(),
    ];

    if ($password !== '') {
        $data['password_hash'] = password_store($password);
    }

    if ($isEdit) {
        db_update('users', $data, 'id = ?', [$userId]);
        flash('success', lang('msg.updated', 'User updated.'));
    } else {
        $data['created_at'] = now();
        db_insert('users', $data);
        flash('success', lang('msg.created', 'User created.'));
    }
    redirect(url('index.php?module=users'));
}

flash('danger', implode('<br>', $errors));
redirect(url('index.php?module=users' . ($userId > 0 ? '&edit=' . $userId : '')));
