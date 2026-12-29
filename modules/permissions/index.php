<?php
/**
 * OpenFrame - Permissions
 *
 * Permission profiles (fine-grained permission strings + per-module
 * view/edit flags) assigned to users or entire departments.
 *
 * Screens: ?module=permissions
 *          &action=profile_create|profile_edit|departments
 */
require_framework();
require_login();
require_once OPENFRAME_PATH . '/includes/engine.php';
of_engine_ensure();

$user = current_user();
$can_manage = is_array($user)
    && (in_array($user['level'], array('superadmin', 'admin'), true) || of_user_can('permissions.manage'));

if (!$can_manage) {
    abort(403, lang('err_permission_denied'));
}

$action = input('action', 'list');
$profile_id = (int) input('profile_id', 0);
$department_id = (int) input('department_id', 0);

switch ($action) {
    case 'list':
        $page_title = lang('permissions.title', 'Permissions');
        $profiles = db_rows('SELECT * FROM ' . db_table('permission_profiles') . ' ORDER BY name_en');
        $departments = db_rows('SELECT * FROM ' . db_table('departments') . ' ORDER BY name_en');
        $assignments_count = array();
        foreach (db_rows('SELECT profile_id, COUNT(*) AS cnt FROM ' . db_table('permission_assignments') . ' GROUP BY profile_id') as $row) {
            $assignments_count[(int) $row['profile_id']] = (int) $row['cnt'];
        }
        include __DIR__ . '/views/profiles.php';
        break;

    case 'profile_create':
    case 'profile_edit':
        if ($action === 'profile_edit') {
            $profile = db_find('permission_profiles', $profile_id);
            if (!$profile) {
                flash('danger', lang('permissions.not_found', 'Profile not found.'));
                redirect(url('index.php?module=permissions'));
            }
            $page_title = lang('permissions.edit_profile', 'Edit permission profile');
        } else {
            $profile = array(
                'id' => 0, 'slug' => '', 'name_en' => '', 'name_ar' => '',
                'description_en' => '', 'description_ar' => '',
                'permissions' => '[]', 'module_permissions' => '{}', 'is_active' => 1,
            );
            $page_title = lang('permissions.new_profile', 'New permission profile');
        }

        $assigned_users = array();
        $assigned_departments = array();
        if (!empty($profile['id'])) {
            foreach (db_rows('SELECT assignee_type, assignee_id FROM ' . db_table('permission_assignments') . ' WHERE profile_id = ?', array($profile['id'])) as $row) {
                if ($row['assignee_type'] === 'user') {
                    $assigned_users[] = (int) $row['assignee_id'];
                } else {
                    $assigned_departments[] = (int) $row['assignee_id'];
                }
            }
        }

        include __DIR__ . '/includes/catalog.php';
        $modules = permissions_module_catalog();
        $known_permissions = permissions_known_keys();
        $users = db_rows('SELECT id, username, full_name, level FROM ' . db_table('users') . ' ORDER BY full_name');
        $departments = db_rows('SELECT * FROM ' . db_table('departments') . ' WHERE is_active = 1 ORDER BY name_en');
        include __DIR__ . '/views/profile_form.php';
        break;

    case 'save_profile':
        include __DIR__ . '/actions/save_profile.php';
        break;

    case 'delete_profile':
        include __DIR__ . '/actions/delete_profile.php';
        break;

    case 'departments':
        // Departments are their own system module now.
        redirect(url('index.php?module=departments'));
        break;

    default:
        redirect(url('index.php?module=permissions'));
}
