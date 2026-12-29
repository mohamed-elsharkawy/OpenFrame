<?php
/**
 * OpenFrame - Departments (system module)
 *
 * Hierarchical departments: optional parent, a 3-letter code derived
 * from the English name, and members (users).
 *
 * Screens: ?module=departments
 *          &action=create|edit|delete
 */
require_framework();
require_login();
require_once OPENFRAME_PATH . '/includes/engine.php';
of_engine_ensure();
of_departments_schema_ensure();

$user = current_user();
$can_manage = is_array($user)
    && (in_array($user['level'], array('superadmin', 'admin'), true) || of_user_can('departments.manage'));

if (!$can_manage) {
    abort(403, lang('err_permission_denied'));
}

/**
 * Ids of all descendants of a department (cycle guard for the parent picker).
 *
 * @param int $id
 * @param array $departments
 * @return array<int>
 */
function department_descendant_ids($id, array $departments)
{
    $ids = array();
    $queue = array((int) $id);
    while ($queue) {
        $current = array_shift($queue);
        foreach ($departments as $dept) {
            $parent = (int) ($dept['parent_id'] ?? 0);
            if ($parent === $current && !isset($ids[(int) $dept['id']])) {
                $ids[(int) $dept['id']] = (int) $dept['id'];
                $queue[] = (int) $dept['id'];
            }
        }
    }
    return array_values($ids);
}

$action = input('action', 'list');
$department_id = (int) input('department_id', 0);

switch ($action) {
    case 'list':
        $page_title = lang('departments.title', 'Departments');
        $departments = db_rows('SELECT d.*, p.name_en AS parent_name_en, p.name_ar AS parent_name_ar
            FROM ' . db_table('departments') . ' d
            LEFT JOIN ' . db_table('departments') . ' p ON p.id = d.parent_id
            ORDER BY d.name_en');
        $member_counts = array();
        foreach (db_rows('SELECT department_id, COUNT(*) AS cnt FROM ' . db_table('department_members') . ' GROUP BY department_id') as $row) {
            $member_counts[(int) $row['department_id']] = (int) $row['cnt'];
        }
        include __DIR__ . '/views/list.php';
        break;

    case 'create':
    case 'edit':
        $departments = db_rows('SELECT * FROM ' . db_table('departments') . ' ORDER BY name_en');
        $users = db_rows('SELECT id, username, full_name, level FROM ' . db_table('users') . ' ORDER BY full_name');

        if ($action === 'edit') {
            $department = db_find('departments', $department_id);
            if (!$department) {
                flash('danger', lang('departments.not_found', 'Department not found.'));
                redirect(url('index.php?module=departments'));
            }
            $members = array();
            foreach (db_rows('SELECT user_id FROM ' . db_table('department_members') . ' WHERE department_id = ?', array($department_id)) as $row) {
                $members[] = (int) $row['user_id'];
            }
            $page_title = lang('departments.edit', 'Edit department') . ' ' . of_localized($department);
        } else {
            $department = array('id' => 0, 'code' => '', 'name_en' => '', 'name_ar' => '', 'parent_id' => null, 'is_active' => 1, 'slug' => '');
            $members = array();
            $page_title = lang('departments.new', 'New department');
        }

        // Parent options: everything except the department itself and its descendants.
        $blocked = $department_id ? department_descendant_ids($department_id, $departments) : array();
        $blocked[] = $department_id;
        $parent_options = array_filter($departments, function ($dept) use ($blocked) {
            return !in_array((int) $dept['id'], $blocked, true);
        });

        include __DIR__ . '/views/form.php';
        break;

    case 'save':
        include __DIR__ . '/actions/save.php';
        break;

    case 'delete':
        include __DIR__ . '/actions/delete.php';
        break;

    default:
        redirect(url('index.php?module=departments'));
}
