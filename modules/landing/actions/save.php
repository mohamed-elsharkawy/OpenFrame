<?php
if (!defined('OPENFRAME')) {
    http_response_code(403);
    exit('Direct access is not allowed.');
}

if (!module_user_can_edit('landing')) {
    abort(403, lang('err.forbidden', 'You are not allowed to do that.'));
}

/**
 * Landing Page - save content
 */
csrf_check();

$user = current_user();
if (!is_array($user) || !in_array($user['level'], array('superadmin', 'admin'), true)) {
    abort(403, lang('err_permission_denied'));
}

foreach (array('landing_title_en', 'landing_title_ar', 'landing_subtitle_en', 'landing_subtitle_ar', 'landing_body_en', 'landing_body_ar') as $key) {
    of_setting_set($key, (string) input($key, ''));
}

flash('success', lang('landing.saved', 'Landing page saved.'));
redirect(url('index.php?module=landing&action=edit'));
