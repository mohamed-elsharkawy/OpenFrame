<?php
/**
 * OpenFrame — Business Engine (bootstrap + installer)
 * ---------------------------------------------------
 * Loads the reusable business management services and installs the
 * engine tables on first use (idempotent — CREATE TABLE IF NOT EXISTS
 * only, never alters or drops existing tables).
 *
 * Modules:    require_once OPENFRAME_PATH . '/includes/engine.php';
 * Cron:       include it, call of_engine_ensure(), then the cron tasks.
 *
 * Requires:   config.php, helpers.php, db.php (loaded by index.php/cron).
 */

if (!defined('OPENFRAME')) {
    http_response_code(403);
    exit('Direct access is not allowed.');
}

define('OF_ENGINE_VERSION', '1.0.0');

/* Engine component includes (plain-function services). Order matters only
 * for function availability; all cross-references are resolved at call time. */
require_once __DIR__ . '/rules.php';
require_once __DIR__ . '/events.php';
require_once __DIR__ . '/notifications.php';

/* ------------------------------------------------------------------
 * Logical engine tables (DB_PREFIX is applied by the installer)
 * ------------------------------------------------------------------ */
function of_engine_tables()
{
    return array(
        'audit_logs', 'notification_queue',
        'departments', 'department_members', 'permission_profiles', 'permission_assignments',
        'settings',
    );
}

/**
 * CREATE TABLE statements for the whole engine (prefixed).
 * MySQL 5.7+ / MariaDB 10.3+ compatible: no CHECK constraints, no JSON
 * columns (LONGTEXT instead), no window functions at query time.
 *
 * @return array<string>
 */
function of_engine_schema_sql()
{
    $p = DB_PREFIX;

    return array(





















        "CREATE TABLE IF NOT EXISTS `{$p}audit_logs` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `subject_type` VARCHAR(40) NOT NULL,
  `subject_id` INT UNSIGNED NULL,
  `entity_type_id` INT UNSIGNED NULL,
  `record_id` INT UNSIGNED NULL,
  `instance_id` INT UNSIGNED NULL,
  `task_id` INT UNSIGNED NULL,
  `user_id` INT UNSIGNED NULL,
  `action` VARCHAR(40) NOT NULL,
  `message` TEXT NULL,
  `old_state` LONGTEXT NULL,
  `new_state` LONGTEXT NULL,
  `details` LONGTEXT NULL,
  `created_at` DATETIME NULL,
  PRIMARY KEY (`id`),
  KEY `subject` (`subject_type`,`subject_id`),
  KEY `record_id` (`record_id`),
  KEY `instance_id` (`instance_id`),
  KEY `task_id` (`task_id`),
  KEY `user_id` (`user_id`),
  KEY `created_at` (`created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",

        "CREATE TABLE IF NOT EXISTS `{$p}notification_queue` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` INT UNSIGNED NULL,
  `channel` VARCHAR(20) NOT NULL DEFAULT 'in_app',
  `type` VARCHAR(60) NOT NULL DEFAULT '',
  `title_en` VARCHAR(200) NOT NULL DEFAULT '',
  `title_ar` VARCHAR(200) NOT NULL DEFAULT '',
  `message_en` TEXT NULL,
  `message_ar` TEXT NULL,
  `data` LONGTEXT NULL,
  `status` ENUM('pending','sent','failed') NOT NULL DEFAULT 'pending',
  `read_at` DATETIME NULL,
  `sent_at` DATETIME NULL,
  `created_at` DATETIME NULL,
  PRIMARY KEY (`id`),
  KEY `user_status` (`user_id`,`status`),
  KEY `status` (`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",









        "CREATE TABLE IF NOT EXISTS `{$p}departments` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `slug` VARCHAR(60) NOT NULL,
  `code` CHAR(3) NULL,
  `name_en` VARCHAR(120) NOT NULL,
  `name_ar` VARCHAR(120) NOT NULL DEFAULT '',
  `parent_id` INT UNSIGNED NULL,
  `is_active` TINYINT(1) NOT NULL DEFAULT 1,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_slug` (`slug`),
  UNIQUE KEY `uq_code` (`code`),
  KEY `idx_parent` (`parent_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",

        "CREATE TABLE IF NOT EXISTS `{$p}department_members` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `department_id` INT UNSIGNED NOT NULL,
  `user_id` INT UNSIGNED NOT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_member` (`department_id`, `user_id`),
  KEY `idx_user` (`user_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",

        "CREATE TABLE IF NOT EXISTS `{$p}permission_profiles` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `slug` VARCHAR(60) NOT NULL,
  `name_en` VARCHAR(120) NOT NULL,
  `name_ar` VARCHAR(120) NOT NULL DEFAULT '',
  `description_en` TEXT NULL,
  `description_ar` TEXT NULL,
  `permissions` LONGTEXT NULL,
  `module_permissions` LONGTEXT NULL,
  `is_active` TINYINT(1) NOT NULL DEFAULT 1,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_slug` (`slug`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",

        "CREATE TABLE IF NOT EXISTS `{$p}permission_assignments` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `profile_id` INT UNSIGNED NOT NULL,
  `assignee_type` ENUM('user','department') NOT NULL DEFAULT 'user',
  `assignee_id` INT UNSIGNED NOT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_assignee` (`profile_id`, `assignee_type`, `assignee_id`),
  KEY `idx_profile` (`profile_id`),
  KEY `idx_assignee` (`assignee_type`, `assignee_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",

        "CREATE TABLE IF NOT EXISTS `{$p}settings` (
  `setting_key` VARCHAR(100) NOT NULL,
  `setting_value` LONGTEXT NULL,
  `updated_at` DATETIME NULL,
  PRIMARY KEY (`setting_key`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",
    );
}

/**
 * TRUE when the engine tables are installed.
 *
 * The first and last entries of of_engine_tables() are checked: new
 * tables are appended to that list, so the last one marks the newest
 * schema. When it is missing, of_engine_ensure() re-runs the installer
 * (CREATE TABLE IF NOT EXISTS only - existing tables are never touched).
 *
 * @return bool
 */
function of_engine_installed()
{
    $tables = of_engine_tables();

    return db_table_exists($tables[0]) && db_table_exists(end($tables));
}

/**
 * Install (or update) the engine schema. Idempotent and safe — only
 * CREATE TABLE IF NOT EXISTS is executed, so existing data is never touched.
 *
 * @return int  number of statements executed
 */
function of_engine_install()
{
    $count = 0;
    foreach (of_engine_schema_sql() as $sql) {
        db_exec($sql);
        $count++;
    }
    return $count;
}

/**
 * Ensure the engine schema exists (call before using any engine service).
 *
 * @return void
 */
function of_engine_ensure()
{
    if (!of_engine_installed()) {
        of_engine_install();
    }
}

/* ------------------------------------------------------------------
 * Schema helpers (additive, idempotent)
 * ------------------------------------------------------------------ */

/**
 * TRUE when a column exists on a (logical, unprefixed) table.
 *
 * @param string $table
 * @param string $column
 * @return bool
 */
function of_db_column_exists($table, $column)
{
    $row = db_row(
        'SELECT COUNT(*) AS cnt FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = ? AND TABLE_NAME = ? AND COLUMN_NAME = ?',
        array(DB_NAME, DB_PREFIX . $table, $column)
    );
    return $row !== null && (int) $row['cnt'] > 0;
}

/**
 * Add a column to a (logical, unprefixed) table when it is missing.
 *
 * @param string $table
 * @param string $column
 * @param string $definition  column definition (type + attributes)
 * @return void
 */
function of_db_add_column($table, $column, $definition)
{
    if (!of_db_column_exists($table, $column)) {
        db_exec('ALTER TABLE ' . db_table($table) . ' ADD COLUMN `' . $column . '` ' . $definition);
    }
}

/**
 * Bring the Departments table up to date: optional parent, 3-letter code.
 *
 * Additive and idempotent; existing rows get a code derived from their
 * English name. Called by the departments and permissions modules.
 *
 * @return void
 */
function of_departments_schema_ensure()
{
    static $done = false;

    if ($done) {
        return;
    }
    $done = true;

    if (!db_table_exists('departments')) {
        return;
    }

    if (!of_db_column_exists('departments', 'code')) {
        of_db_add_column('departments', 'code', 'CHAR(3) NULL');

        // Backfill codes for existing rows (unique within the table).
        $used = array();
        foreach (db_rows('SELECT id, name_en FROM ' . db_table('departments')) as $row) {
            $base = of_department_code($row['name_en']);
            $code = $base;
            $pool = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ0123456789';
            for ($i = 0; isset($used[$code]) && $i < strlen($pool); $i++) {
                $code = substr($base, 0, 2) . $pool[$i];
            }
            $used[$code] = true;
            db_update('departments', array('code' => $code), 'id = ?', array((int) $row['id']));
        }
    }

    of_db_add_column('departments', 'parent_id', 'INT UNSIGNED NULL');

    // Supporting indexes (ignore if they already exist).
    try {
        db_exec('ALTER TABLE ' . db_table('departments') . ' ADD KEY `idx_parent` (`parent_id`)');
    } catch (Throwable $ex) {
        // index already exists
    }
    try {
        db_exec('ALTER TABLE ' . db_table('departments') . ' ADD UNIQUE KEY `uq_code` (`code`)');
    } catch (Throwable $ex) {
        // index already exists
    }
}

/* ------------------------------------------------------------------
 * Bilingual display helper
 * ------------------------------------------------------------------ */

/**
 * Pick the current-language variant of a bilingual row value.
 *
 *   of_localized($type)                         // name_en / name_ar
 *   of_localized($task, 'title_en', 'title_ar') // custom keys
 *   of_localized($field, 'label_en', 'label_ar')
 *
 * Falls back to the English value when the Arabic one is empty.
 *
 * @param array       $row
 * @param string      $enKey
 * @param string      $arKey
 * @param string|null $lang
 * @return string
 */
function of_localized(array $row, $enKey = 'name_en', $arKey = 'name_ar', $lang = null)
{
    $lang = $lang !== null ? $lang : app_session_get('lang', defined('OPENFRAME_DEFAULT_LANG') ? OPENFRAME_DEFAULT_LANG : 'en');
    if ($lang === 'ar' && isset($row[$arKey]) && (string) $row[$arKey] !== '') {
        return (string) $row[$arKey];
    }
    return isset($row[$enKey]) ? (string) $row[$enKey] : '';
}

/**
 * Human-readable label for a standard engine status value
 * (pending, active, completed, rejected, draft, ...).
 *
 * Falls back to a Title Cased version of the raw value when no translation
 * exists, so custom statuses are still readable.
 *
 * @param string $status
 * @return string
 */
function of_status_label($status)
{
    $status = (string) $status;
    if ($status === '') {
        return '';
    }
    $key = 'status.' . $status;
    $label = lang($key, '');
    if ($label !== '' && $label !== $key) {
        return $label;
    }
    return ucfirst(str_replace('_', ' ', $status));
}

/* ------------------------------------------------------------------
 * Permission helper
 * ------------------------------------------------------------------ */

/**
 * Whether a user holds an engine permission.
 *
 * Superadmin bypasses everything. Regular users must hold the permission in
 * their existing `permissions` CSV column or in an assigned permission profile.
 *
 * @param string $permission
 * @param array|null $user
 * @return bool
 */
function of_user_can($permission, $user = null)
{
    $user = $user !== null ? $user : current_user();
    if (!is_array($user)) {
        return false;
    }
    $level = isset($user['level']) ? $user['level'] : '';

    if ($level === 'superadmin') {
        return true;
    }

    $perms = array();
    if (!empty($user['permissions'])) {
        foreach (explode(',', (string) $user['permissions']) as $p) {
            $p = trim($p);
            if ($p !== '') {
                $perms[] = $p;
            }
        }
    }

    if (in_array($permission, $perms, true)) {
        return true;
    }

    // Permission profiles assigned to the user or their departments.
    if (function_exists('user_profile_grants')) {
        $grants = user_profile_grants($user);
        if (isset($grants['permissions'][$permission])) {
            return true;
        }
    }

    return false;
}
