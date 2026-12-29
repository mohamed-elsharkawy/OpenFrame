<?php
if (!defined('OPENFRAME')) {
    http_response_code(403);
    exit('Direct access is not allowed.');
}

if (!module_user_can_edit('system_settings')) {
    abort(403, lang('err.forbidden', 'You are not allowed to do that.'));
}

/**
 * System Settings - change the database table prefix
 *
 * Renames every table using the old prefix, then writes the new prefix to
 * config.local.php. The current request keeps running with the old constant,
 * so the rename happens right before the redirect.
 */
csrf_check();

$actor = current_user();
if (!is_array($actor) || $actor['level'] !== 'superadmin') {
    abort(403, lang('err.forbidden', 'You are not allowed to do that.'));
}

$newPrefix = strtolower(trim((string) input('new_prefix', '')));
$confirmed = input('confirm_prefix', 0);

$back = url('index.php?module=system_settings');

if (!preg_match('/^[a-z][a-z0-9_]{0,20}$/', $newPrefix)) {
    flash('danger', lang('system_settings.prefix_invalid', 'Prefix: start with a letter, then letters, digits or underscore (max 21).'));
    redirect($back);
}

if (!$confirmed) {
    flash('danger', lang('system_settings.prefix_confirm_required', 'Tick the confirmation box before changing the prefix.'));
    redirect($back);
}

$oldPrefix = DB_PREFIX;

if ($newPrefix === $oldPrefix) {
    flash('info', lang('system_settings.prefix_unchanged', 'The prefix is unchanged.'));
    redirect($back);
}

try {
    $renames = array();
    $reverse = array();
    foreach (db()->query('SHOW TABLES')->fetchAll(PDO::FETCH_COLUMN) as $table) {
        if (strpos($table, $oldPrefix) === 0) {
            $suffix = substr($table, strlen($oldPrefix));
            $renames[] = '`' . str_replace('`', '``', $table) . '` TO `' . $newPrefix . str_replace('`', '``', $suffix) . '`';
            $reverse[] = '`' . $newPrefix . str_replace('`', '``', $suffix) . '` TO `' . str_replace('`', '``', $table) . '`';
        }
    }

    if ($renames) {
        db_exec('RENAME TABLE ' . implode(', ', $renames));
    }

    // After the rename the old prefix no longer exists: no more DB calls here.
    if (!of_local_config_update(array('DB_PREFIX' => $newPrefix))) {
        // Roll the rename back so the application keeps working.
        if ($reverse) {
            try { db_exec('RENAME TABLE ' . implode(', ', $reverse)); } catch (Throwable $rollback) { /* nothing else we can do */ }
        }
        flash('danger', lang('err_save_failed', 'Could not save the settings.'));
        redirect($back);
    }
} catch (Throwable $ex) {
    flash('danger', lang('err_save_failed') . ': ' . $ex->getMessage());
    redirect($back);
}

flash('success', lang('system_settings.prefix_changed', 'Database prefix changed to {prefix}.', array('{prefix}' => $newPrefix)));
redirect($back);
