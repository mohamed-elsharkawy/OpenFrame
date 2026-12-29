<?php
/**
 * OpenFrame - System Settings (system module)
 *
 * Reads and changes application-wide settings:
 *   - application name
 *   - logo (upload or path)
 *   - visitor landing page (Landing page or Login)
 *   - database table prefix
 *
 * Values are persisted in the `settings` table and mirrored into
 * includes/config.local.php for the constants the app needs at boot.
 */
require_framework();
require_login();
require_once OPENFRAME_PATH . '/includes/engine.php';
of_engine_ensure();

$user = current_user();
if (!is_array($user) || !in_array($user['level'], array('superadmin', 'admin'), true)) {
    abort(403, lang('err_permission_denied'));
}

$action = input('action', '');
if ($action !== '' && is_file(__DIR__ . '/actions/' . $action . '.php')) {
    require __DIR__ . '/actions/' . $action . '.php';
    exit;
}

$page_title = lang('system_settings.title', 'System Settings');

$current = array(
    'app_name'     => defined('APP_NAME') ? APP_NAME : 'OpenFrame Lite',
    'app_logo'     => config('applogo', ''),
    'landing_mode' => of_setting('landing_mode', defined('OPENFRAME_LANDING_PAGE') ? OPENFRAME_LANDING_PAGE : 'login'),
    'db_prefix'    => DB_PREFIX,
    'db_name'      => DB_NAME,
    'db_host'      => DB_HOST,
    'app_version'  => defined('APP_VERSION') ? APP_VERSION : '',
    'php_version'  => PHP_VERSION,
    'app_path'     => defined('OPENFRAME_PATH') ? OPENFRAME_PATH : '',
    'app_url'      => defined('OPENFRAME_URL') ? OPENFRAME_URL : '',
    'default_lang' => defined('OPENFRAME_DEFAULT_LANG') ? OPENFRAME_DEFAULT_LANG : 'en',
);

include __DIR__ . '/views/settings.php';
