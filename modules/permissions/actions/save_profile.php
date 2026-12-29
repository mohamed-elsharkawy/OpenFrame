<?php
if (!defined('OPENFRAME')) {
    http_response_code(403);
    exit('Direct access is not allowed.');
}

if (!module_user_can_edit('permissions')) {
    abort(403, lang('err.forbidden', 'You are not allowed to do that.'));
}

/**
 * Permissions - Save profile (create/update + assignments)
 */
csrf_check();

$profile_id  = (int) input('profile_id', 0);
$name_en     = input('name_en', '');
$name_ar     = input('name_ar', '');
$slug        = strtolower(input('slug', ''));
$desc_en     = input('description_en', '');
$desc_ar     = input('description_ar', '');
$is_active   = input('is_active', 0) ? 1 : 0;

// Arrays bypass input(); read them directly.
$module_perm = isset($_POST['module_perm']) && is_array($_POST['module_perm']) ? $_POST['module_perm'] : array();
$checked     = isset($_POST['perms']) && is_array($_POST['perms']) ? $_POST['perms'] : array();
$extra_raw   = input('extra_permissions', '');
$assign_users = isset($_POST['assign_users']) && is_array($_POST['assign_users']) ? array_map('intval', $_POST['assign_users']) : array();
$assign_depts = isset($_POST['assign_departments']) && is_array($_POST['assign_departments']) ? array_map('intval', $_POST['assign_departments']) : array();

if ($name_en === '') {
    flash('danger', lang('mb_name_en_required'));
    redirect(url('index.php?module=permissions&action=' . ($profile_id ? 'profile_edit&profile_id=' . $profile_id : 'profile_create')));
}

if ($slug === '') {
    $slug = strtolower(trim(preg_replace('/[^a-z0-9]+/i', '_', $name_en), '_'));
}
$slug = substr(preg_replace('/[^a-z0-9_\-]/', '', $slug), 0, 60);
if ($slug === '') {
    $slug = 'profile_' . time();
}

// Permission strings: checkboxes + free text lines.
$permissions = array();
foreach ($checked as $perm) {
    if (is_string($perm) && $perm !== '') {
        $permissions[$perm] = true;
    }
}
foreach (preg_split('/[\r\n,]+/', $extra_raw) as $perm) {
    $perm = trim($perm);
    if ($perm !== '') {
        $permissions[$perm] = true;
    }
}
$permissions = array_keys($permissions);
sort($permissions);

// Module flags: drop unchecked rows, cast to bool.
$modules = array();
foreach ($module_perm as $modSlug => $flags) {
    $view = !empty($flags['view']);
    $edit = !empty($flags['edit']);
    if ($view || $edit) {
        $modules[$modSlug] = array('view' => $view, 'edit' => $edit);
    }
}

try {
    $dup = db_row('SELECT id FROM ' . db_table('permission_profiles') . ' WHERE slug = ? AND id <> ?', array($slug, $profile_id));
    if ($dup) {
        flash('danger', lang('mb_slug_exists'));
        redirect(url('index.php?module=permissions&action=' . ($profile_id ? 'profile_edit&profile_id=' . $profile_id : 'profile_create')));
    }

    $data = array(
        'slug'               => $slug,
        'name_en'            => $name_en,
        'name_ar'            => $name_ar,
        'description_en'     => $desc_en,
        'description_ar'     => $desc_ar,
        'permissions'        => json_encode($permissions, JSON_UNESCAPED_UNICODE),
        'module_permissions' => json_encode($modules, JSON_UNESCAPED_UNICODE),
        'is_active'          => $is_active,
    );

    if ($profile_id) {
        db_update('permission_profiles', $data, 'id = ?', array($profile_id));
    } else {
        $profile_id = db_insert('permission_profiles', $data);
    }

    // Rebuild assignments for this profile.
    db_exec('DELETE FROM ' . db_table('permission_assignments') . ' WHERE profile_id = ?', array($profile_id));
    foreach ($assign_users as $uid) {
        if ($uid > 0) {
            db_insert('permission_assignments', array('profile_id' => $profile_id, 'assignee_type' => 'user', 'assignee_id' => $uid));
        }
    }
    foreach ($assign_depts as $did) {
        if ($did > 0) {
            db_insert('permission_assignments', array('profile_id' => $profile_id, 'assignee_type' => 'department', 'assignee_id' => $did));
        }
    }

    flash('success', lang('permissions.saved', 'Profile saved successfully.'));
} catch (Exception $e) {
    flash('danger', lang('err_save_failed') . ': ' . $e->getMessage());
}

redirect(url('index.php?module=permissions'));
