<?php
if (!defined('OPENFRAME')) {
    http_response_code(403);
    exit('Direct access is not allowed.');
}

if (!module_user_can_edit('departments')) {
    abort(403, lang('err.forbidden', 'You are not allowed to do that.'));
}

/**
 * Departments - Save (create/update + members)
 */
csrf_check();

$department_id = (int) input('department_id', 0);
$name_en       = input('name_en', '');
$name_ar       = input('name_ar', '');
$code          = strtoupper((string) preg_replace('/[^A-Za-z0-9]/', '', input('code', '')));
$parent_id     = (int) input('parent_id', 0);
$is_active     = input('is_active', 0) ? 1 : 0;
$members       = isset($_POST['members']) && is_array($_POST['members']) ? array_map('intval', $_POST['members']) : array();

$form_url = url('index.php?module=departments&action=' . ($department_id ? 'edit&department_id=' . $department_id : 'create'));

if ($name_en === '') {
    flash('danger', lang('mb_name_en_required'));
    redirect($form_url);
}

// 3-letter code: derive from the English name when empty.
$derived = of_department_code($name_en);
if ($code === '') {
    $code = $derived;
}
$code = str_pad(substr($code, 0, 3), 3, 'X');

$code_taken = function ($candidate) use ($department_id) {
    return db_row('SELECT id FROM ' . db_table('departments') . ' WHERE code = ? AND id <> ?', array($candidate, $department_id)) !== null;
};

if ($code_taken($code)) {
    if ($code === $derived) {
        // Auto-derived code: silently pick the next free variant.
        $pool = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ0123456789';
        for ($i = 0; $i < strlen($pool); $i++) {
            $candidate = substr($code, 0, 2) . $pool[$i];
            if (!$code_taken($candidate)) {
                $code = $candidate;
                break;
            }
        }
    }
    if ($code_taken($code)) {
        flash('danger', lang('departments.code_exists', 'This code is already used by another department.'));
        redirect($form_url);
    }
}

// Parent must exist and must not create a cycle.
if ($parent_id > 0) {
    $all = array();
    foreach (db_rows('SELECT id, parent_id FROM ' . db_table('departments')) as $row) {
        $all[(int) $row['id']] = (int) ($row['parent_id'] ?? 0);
    }
    if (!isset($all[$parent_id])) {
        flash('danger', lang('departments.parent_not_found', 'Parent department not found.'));
        redirect($form_url);
    }
    $cursor = $parent_id;
    $guard = 0;
    while ($cursor > 0 && $guard++ < 200) {
        if ($cursor === $department_id) {
            flash('danger', lang('departments.parent_cycle', 'A department cannot be its own parent or child.'));
            redirect($form_url);
        }
        $cursor = $all[$cursor] ?? 0;
    }
}

try {
    // Unique slug from the English name.
    $base = substr(strtolower(trim(preg_replace('/[^a-z0-9]+/i', '_', $name_en), '_')), 0, 55);
    if ($base === '') {
        $base = 'department';
    }
    $slug = $base;
    $n = 1;
    while (db_row('SELECT id FROM ' . db_table('departments') . ' WHERE slug = ? AND id <> ?', array($slug, $department_id))) {
        $n++;
        $slug = $base . '_' . $n;
    }

    $data = array(
        'slug'      => $slug,
        'code'      => $code,
        'name_en'   => $name_en,
        'name_ar'   => $name_ar,
        'parent_id' => $parent_id > 0 ? $parent_id : null,
        'is_active' => $is_active,
    );

    if ($department_id) {
        db_update('departments', $data, 'id = ?', array($department_id));
    } else {
        $department_id = db_insert('departments', $data);
    }

    // Sync members.
    db_exec('DELETE FROM ' . db_table('department_members') . ' WHERE department_id = ?', array($department_id));
    foreach (array_unique($members) as $uid) {
        if ($uid > 0) {
            db_insert('department_members', array('department_id' => $department_id, 'user_id' => $uid));
        }
    }

    flash('success', lang('departments.saved', 'Department saved.'));
} catch (Exception $e) {
    flash('danger', lang('err_save_failed') . ': ' . $e->getMessage());
}

redirect(url('index.php?module=departments'));
