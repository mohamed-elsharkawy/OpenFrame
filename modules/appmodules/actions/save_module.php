<?php
if (!defined('OPENFRAME')) {
    http_response_code(403);
    exit('Direct access is not allowed.');
}

if (!module_user_can_edit('appmodules')) {
    abort(403, lang('err.forbidden', 'You are not allowed to do that.'));
}

/**
 * OpenFrame — Module: AppModules / Action: save_module
 * Save module settings (name, group, order, icon, visibility) to the
 * database and to the module's info.php file.
 */

require_framework();
require_any_level(['superadmin', 'admin']);

csrf_check();

$slug = input('slug');
$nameEn = input('name_en');
$nameAr = input('name_ar');
$groupName = input('group_name');
$groupNameAr = input('group_name_ar');
$menu = input('menu', 0) ? 1 : 0;
$submenu = input('submenu', 0) ? 1 : 0;
$system = input('system', 0) ? 1 : 0;
$icon = input('icon');
$moduleOrder = (int) input('module_order', 100);

if (!$slug || !get_module($slug)) {
    flash('danger', lang('appmodules.invalid_slug', 'Invalid module slug.'));
    redirect(url('index.php?module=appmodules'));
    exit;
}

if (function_exists('db_table') && db_table_exists('modules')) {
    $existing = db_row('SELECT slug FROM ' . db_table('modules') . ' WHERE slug = ?', [$slug]);
    $data = array(
        'name_en'       => $nameEn,
        'name_ar'       => $nameAr,
        'group_name'    => $groupName,
        'group_name_ar' => $groupNameAr,
        'menu'          => $menu,
        'submenu'       => $submenu,
        'system'        => $system,
        'icon'          => $icon,
        'module_order'  => $moduleOrder,
        'updated_at'    => now(),
    );
    if ($system) {
        // A system module can never be disabled.
        $data['enabled'] = 1;
    }
    if ($existing) {
        db_update('modules', $data, 'slug = ?', [$slug]);
    } else {
        $data['slug'] = $slug;
        $data['enabled'] = 1;
        db_insert('modules', $data);
    }
}

// Mirror the settings into the module's info.php file as well.
$infoValues = array(
    'name_en'  => $nameEn,
    'name_ar'  => $nameAr,
    'group_en' => $groupName,
    'group_ar' => $groupNameAr,
    'icon'     => $icon,
    'order'    => $moduleOrder,
    'menu'     => (bool) $menu,
    'submenu'  => (bool) $submenu,
    'system'   => (bool) $system,
);
if ($system) {
    $infoValues['enabled'] = true;
}
$infoWritten = module_set_info_values($slug, $infoValues);

// Keep includes/groups.php in step with the (possibly renamed) group.
require_once dirname(__DIR__, 3) . '/cron.php';
cron_generate_groups_file();

flash('success', lang('appmodules.module_saved', 'Module settings saved.')
    . ($infoWritten ? ' ' . lang('appmodules.info_updated', 'info.php updated.') : ''));
redirect(url('index.php?module=appmodules&edit=' . urlencode($slug)));
