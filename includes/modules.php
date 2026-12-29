<?php
/**
 * OpenFrame — Modules loader
 * ---------------------------
 * Reads every folder inside /modules. When a folder contains an info.php
 * file that returns an array, the module is registered with its properties
 * (name, description, version, icon, enabled, order, ...).
 *
 * info.php example:
 *
 *   <?php
 *   return [
 *       'name'        => 'Home',
 *       'description' => 'Default landing page.',
 *       'version'     => '1.0.0',
 *       'icon'        => 'bi-house-door',
 *       'enabled'     => true,
 *       'order'       => 0,
 *   ];
 */

/**
 * Upgrade the modules table with the DB-backed settings columns.
 * Idempotent; one cheap check on already-upgraded installs.
 *
 * @return void
 */
function modules_schema_ensure()
{
    static $done = false;

    if ($done) {
        return;
    }
    $done = true;

    if (!function_exists('db_table') || !db_table_exists('modules')) {
        return;
    }

    $columnExists = function ($column) {
        $row = db_row(
            'SELECT COUNT(*) AS cnt FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = ? AND TABLE_NAME = ? AND COLUMN_NAME = ?',
            array(DB_NAME, DB_PREFIX . 'modules', $column)
        );
        return $row !== null && (int) $row['cnt'] > 0;
    };

    // Marker column: when present the upgrade already ran.
    if ($columnExists('group_name_ar')) {
        return;
    }

    $wanted = array(
        'group_name_ar'  => 'VARCHAR(120) NULL',
        'menu'           => 'TINYINT(1) NULL',
        'submenu'        => 'TINYINT(1) NULL',
        'version'        => 'VARCHAR(20) NULL',
        'author'         => 'VARCHAR(255) NULL',
        'description_ar' => 'TEXT NULL',
    );

    foreach ($wanted as $column => $definition) {
        if (!$columnExists($column)) {
            db_exec('ALTER TABLE ' . db_table('modules') . ' ADD COLUMN `' . $column . '` ' . $definition);
        }
    }
}

/**
 * Return all registered modules, sorted by "order" then "name".
 * The result is cached for the current request.
 *
 * Database overrides (opf_modules table) take precedence over info.php
 * for the `enabled` and `system` flags.
 *
 * @return array<string,array> slug => module properties
 */
function get_modules()
{
    static $cache = null;

    if ($cache !== null) {
        return $cache;
    }

    $base    = defined('OPENFRAME_PATH') ? OPENFRAME_PATH : dirname(__DIR__);
    $baseDir = $base . '/modules';
    $cache   = array();

    if (!is_dir($baseDir)) {
        return $cache;
    }

    /* DB-backed module settings (also upgrades the modules table). */
    modules_schema_ensure();

    /* Load DB-backed module overrides (enabled/system) if the table exists. */
    $dbOverrides = array();
    if (function_exists('db_table') && db_table_exists('modules')) {
        $dbOverrides = db_get_module_overrides();
    }

    $folders = glob($baseDir . '/*', GLOB_ONLYDIR);
    foreach ($folders ? $folders : [] as $folder) {
        $slug     = basename($folder);
        $infoFile = $folder . '/info.php';

        // Only modules providing an info.php file are recognised.
        if (!is_file($infoFile)) {
            continue;
        }

        $info = include $infoFile;
        if (!is_array($info)) {
            continue;
        }

        $module = array_merge(
            array(
                'slug'        => $slug,
                'name'        => ucwords(str_replace(array('-', '_'), ' ', $slug)),
                'name_en'     => ucwords(str_replace(array('-', '_'), ' ', $slug)),
                'name_ar'     => ucwords(str_replace(array('-', '_'), ' ', $slug)),
                'description' => '',
                'description_en' => '',
                'description_ar' => '',
                'version'     => '1.0.0',
                'icon'        => 'bi-puzzle',
                'enabled'     => true,
                'order'       => 100,
                'menu'        => true,
                'submenu'     => true,
                'system'      => false,
            ),
            $info
        );

        // Apply DB overrides (the database wins over info.php)
        if (isset($dbOverrides[$slug])) {
            $ov = $dbOverrides[$slug];
            if (isset($ov['enabled'])) {
                $module['enabled'] = !empty($ov['enabled']);
            }
            if (isset($ov['system'])) {
                $module['system'] = !empty($ov['system']);
            }
            if (!empty($ov['name_en'])) {
                $module['name_en'] = $ov['name_en'];
            }
            if (!empty($ov['name_ar'])) {
                $module['name_ar'] = $ov['name_ar'];
            }
            if (!empty($ov['group_name'])) {
                // The DB group is authoritative: take the Arabic name from the
                // DB or groups.php - never from the stale info.php value.
                $module['group_en'] = $ov['group_name'];
                $module['group'] = $ov['group_name'];
                $module['group_ar'] = !empty($ov['group_name_ar']) ? $ov['group_name_ar'] : '';
                if ($module['group_ar'] === '') {
                    $groupConfig = find_group_config($ov['group_name']);
                    if ($groupConfig !== null && !empty($groupConfig['name_ar'])) {
                        $module['group_ar'] = $groupConfig['name_ar'];
                    }
                }
            }
            if (isset($ov['module_order']) && $ov['module_order'] !== null) {
                $module['order'] = (int) $ov['module_order'];
            }
            if (!empty($ov['icon'])) {
                $module['icon'] = $ov['icon'];
            }
            if (isset($ov['menu']) && $ov['menu'] !== null) {
                $module['menu'] = (bool) $ov['menu'];
            }
            if (isset($ov['submenu']) && $ov['submenu'] !== null) {
                $module['submenu'] = (bool) $ov['submenu'];
            }
            if (!empty($ov['version'])) {
                $module['version'] = $ov['version'];
            }
            if (!empty($ov['description_ar'])) {
                $module['description_ar'] = $ov['description_ar'];
            }
            if (isset($ov['description']) && $ov['description'] !== null && $ov['description'] !== '') {
                $module['description'] = $ov['description'];
                $module['description_en'] = $ov['description'];
            }
        }

        // Resolve bilingual name based on current language
        $lang = app_session_get('lang', OPENFRAME_DEFAULT_LANG);
        if ($lang === 'ar' && !empty($module['name_ar'])) {
            $module['name'] = $module['name_ar'];
            $module['description'] = !empty($module['description_ar']) ? $module['description_ar'] : $module['description_en'];
        } else {
            $module['name'] = !empty($module['name_en']) ? $module['name_en'] : $module['name'];
            $module['description'] = !empty($module['description_en']) ? $module['description_en'] : $module['description'];
        }

        // Resolve bilingual group name based on current language
        if ($lang === 'ar' && !empty($module['group_ar'])) {
            $module['group'] = $module['group_ar'];
        } else {
            $module['group'] = !empty($module['group_en']) ? $module['group_en'] : $module['group'];
        }

        // The folder name is the canonical slug used for routing.
        $module['slug']   = $slug;
        $module['folder'] = $slug;
        $module['path']   = $folder;
        $module['file']   = $folder . '/index.php';

        $cache[$slug] = $module;
    }

    uasort($cache, function ($a, $b) {
        $left  = array((int) $a['order'], strtolower($a['name']));
        $right = array((int) $b['order'], strtolower($b['name']));

        return $left <=> $right;
    });

    return $cache;
}

/**
 * Read enabled/system overrides from the opf_modules table.
 *
 * @return array<string,array>
 */
function db_get_module_overrides()
{
    $overrides = array();
    try {
        if (!db_table_exists('modules')) {
            return $overrides;
        }
        $rows = db_rows('SELECT * FROM ' . db_table('modules'));
        foreach ($rows as $row) {
            $overrides[$row['slug']] = $row;
        }
    } catch (Throwable $ex) {
        // Table may not exist yet; return empty overrides
    }

    return $overrides;
}

/**
 * Synchronise modules from the filesystem into the opf_modules table.
 *
 * New modules are inserted. Existing rows are left untouched unless
 * $force is true (the "Refresh from filesystem" button), so admin edits
 * made in App Modules are never overwritten. The enabled flag is always
 * preserved on existing rows.
 *
 * @param bool $force  refresh metadata of existing rows from info.php
 * @return int  number of modules synced
 */
function sync_modules_to_db($force = false)
{
    if (!function_exists('db_table') || !db_table_exists('modules')) {
        return 0;
    }

    $modules = array();
    $base    = defined('OPENFRAME_PATH') ? OPENFRAME_PATH : dirname(__DIR__);
    $baseDir = $base . '/modules';

    if (!is_dir($baseDir)) {
        return 0;
    }

    $now = now();
    $folders = glob($baseDir . '/*', GLOB_ONLYDIR);
    foreach ($folders ? $folders : [] as $folder) {
        $slug     = basename($folder);
        $infoFile = $folder . '/info.php';

        if (!is_file($infoFile)) {
            continue;
        }

        $info = include $infoFile;
        if (!is_array($info)) {
            continue;
        }

        $lang = app_session_get('lang', OPENFRAME_DEFAULT_LANG);
        $nameEn = isset($info['name_en']) ? (string) $info['name_en'] : ucwords(str_replace(array('-', '_'), ' ', $slug));
        $nameAr = isset($info['name_ar']) ? (string) $info['name_ar'] : '';
        $group  = isset($info['group_en']) ? (string) $info['group_en'] : (isset($info['group']) ? (string) $info['group'] : '');
        if ($group === '' && isset($info['group_ar'])) {
            $group = (string) $info['group_ar'];
        }

        $modules[] = array(
            'slug'           => $slug,
            'name_en'        => $nameEn,
            'name_ar'        => $nameAr,
            'description'    => isset($info['description_en']) ? (string) $info['description_en'] : '',
            'description_ar' => isset($info['description_ar']) ? (string) $info['description_ar'] : '',
            'icon'           => isset($info['icon']) ? (string) $info['icon'] : 'bi-puzzle',
            'group_name'     => $group,
            'group_name_ar'  => isset($info['group_ar']) ? (string) $info['group_ar'] : '',
            'menu'           => !empty($info['menu']) ? 1 : 0,
            'submenu'        => !empty($info['submenu']) ? 1 : 0,
            'version'        => isset($info['version']) ? (string) $info['version'] : '1.0.0',
            'author'         => isset($info['author']) ? (string) $info['author'] : '',
            'enabled'        => !empty($info['enabled']) ? 1 : 0,
            'system'         => !empty($info['system']) ? 1 : 0,
            'module_order'   => isset($info['order']) ? (int) $info['order'] : 100,
            'updated_at'     => $now,
        );
    }

    foreach ($modules as $m) {
        $existing = db_row('SELECT slug, enabled FROM ' . db_table('modules') . ' WHERE slug = ?', array($m['slug']));

        if (!$existing) {
            db_insert('modules', $m);
            continue;
        }

        if ($force) {
            // Explicit refresh: metadata follows the filesystem again,
            // the admin's enabled toggle is preserved.
            unset($m['enabled']);
            db_update('modules', $m, 'slug = ?', array($m['slug']));
        }
    }

    if ($force && !empty($modules)) {
        // Explicit refresh also drops rows for modules that no longer exist
        // on disk (their permission rows cascade with the foreign key).
        $slugs = array();
        foreach ($modules as $m) {
            $slugs[] = $m['slug'];
        }
        $marks = implode(', ', array_fill(0, count($slugs), '?'));
        db_exec('DELETE FROM ' . db_table('modules') . ' WHERE slug NOT IN (' . $marks . ')', $slugs);
    }

    return count($modules);
}

/**
 * Write the enabled/system flags for a module to both info.php and the DB.
 *
 * @param string $slug
 * @param array  $flags  keys: 'enabled' (bool), 'system' (bool)
 * @return bool
 */
function module_set_flags($slug, array $flags)
{
    $ok = true;

    // Update info.php
    $base    = defined('OPENFRAME_PATH') ? OPENFRAME_PATH : dirname(__DIR__);
    $infoFile = $base . '/modules/' . $slug . '/info.php';

    if (is_file($infoFile)) {
        $content = file_get_contents($infoFile);
        if ($content !== false) {
            $setInfoFlag = function ($name, $value) use (&$content) {
                $literal = $value ? 'true' : 'false';
                if (preg_match("/'" . preg_quote($name, '/') . "'\\s*=>/", $content)) {
                    $content = preg_replace(
                        "/'" . preg_quote($name, '/') . "'\\s*=>\\s*(true|false)/",
                        "'" . $name . "' => " . $literal,
                        $content,
                        1
                    );
                } else {
                    // Insert before the closing bracket of the returned array.
                    $content = preg_replace(
                        "/(\\n\\s*)\\]/",
                        "\$1    '" . $name . "' => " . $literal . ",\n\$1]",
                        $content,
                        1
                    );
                }
            };

            if (array_key_exists('enabled', $flags)) {
                $setInfoFlag('enabled', (bool) $flags['enabled']);
            }
            if (array_key_exists('system', $flags)) {
                $setInfoFlag('system', (bool) $flags['system']);
            }
            file_put_contents($infoFile, $content);
        }
    }

    // Update DB
    if (function_exists('db_table') && db_table_exists('modules')) {
        $data = array('updated_at' => now());
        if (isset($flags['enabled'])) {
            $data['enabled'] = $flags['enabled'] ? 1 : 0;
        }
        if (isset($flags['system'])) {
            $data['system'] = $flags['system'] ? 1 : 0;
        }

        $existing = db_row('SELECT slug FROM ' . db_table('modules') . ' WHERE slug = ?', [$slug]);
        if ($existing) {
            db_update('modules', $data, 'slug = ?', [$slug]);
        } else {
            $data['slug'] = $slug;
            $data['name_en'] = ucwords(str_replace(array('-', '_'), ' ', $slug));
            $data['name_ar'] = '';
            $data['description'] = '';
            $data['icon'] = 'bi-puzzle';
            $data['group_name'] = '';
            $data['module_order'] = 100;
            db_insert('modules', $data);
        }
    }

    return $ok;
}

/**
 * Write values into a module's info.php file.
 *
 *   module_set_info_values('my_module', array('name_en' => 'X', 'menu' => false));
 *
 * String and boolean values are supported. Existing keys are updated in
 * place; missing keys are appended to the returned array. The legacy
 * single-language aliases (name, group, description) are kept in sync when
 * they exist.
 *
 * @param string $slug
 * @param array  $values
 * @return bool  TRUE when the file was written
 */
function module_set_info_values($slug, array $values)
{
    $base = defined('OPENFRAME_PATH') ? OPENFRAME_PATH : dirname(__DIR__);
    $infoFile = $base . '/modules/' . $slug . '/info.php';

    if (!is_file($infoFile) || empty($values)) {
        return false;
    }

    $content = file_get_contents($infoFile);
    if ($content === false) {
        return false;
    }

    // Keep the legacy aliases in sync when the file has them.
    $aliases = array('name_en' => 'name', 'group_en' => 'group', 'description_en' => 'description');
    foreach ($aliases as $source => $alias) {
        if (isset($values[$source]) && !isset($values[$alias])
            && preg_match("/'" . preg_quote($alias, '/') . "'\s*=>/", $content)) {
            $values[$alias] = $values[$source];
        }
    }

    foreach ($values as $name => $value) {
        $literal = is_bool($value)
            ? ($value ? 'true' : 'false')
            : (is_int($value) || is_float($value)
                ? (string) $value
                : "'" . str_replace(array('\\', "'"), array('\\\\', "\\'"), (string) $value) . "'");

        $keyPattern = "/'" . preg_quote($name, '/') . "'\s*=>/";
        $valuePattern = "/('" . preg_quote($name, '/') . "'\s*=>\s*)(true|false|-?\d+(?:\.\d+)?|'(?:[^'\\\\]|\\\\.)*')/";

        if (preg_match($valuePattern, $content)) {
            $content = preg_replace_callback($valuePattern, function ($m) use ($literal) {
                return $m[1] . $literal;
            }, $content, 1);
        } elseif (!preg_match($keyPattern, $content)) {
            // Append to the returned array (handles both ] and ) endings).
            $content = preg_replace_callback('/(\n\s*)(\]|\));(\s*)$/', function ($m) use ($name, $literal) {
                return $m[1] . "    '" . $name . "' => " . $literal . ",\n" . $m[1] . $m[2] . ';' . $m[3];
            }, $content, 1);
        }
    }

    return file_put_contents($infoFile, $content) !== false;
}

/**
 * Return a single module by slug, or null when it does not exist.
 *
 * @return array|null
 */
function get_module($slug)
{
    $modules = get_modules();

    return isset($modules[$slug]) ? $modules[$slug] : null;
}

/**
 * Return only the enabled modules (used by the navbar and the router).
 *
 * @return array<string,array>
 */
function enabled_modules()
{
    $enabled = array();
    foreach (get_modules() as $slug => $module) {
        if (!empty($module['enabled'])) {
            $enabled[$slug] = $module;
        }
    }

    return $enabled;
}

/**
 * Load groups visibility/configuration from includes/groups.php.
 *
 * @return array<string,array> key => group config
 */
function get_groups_config()
{
    static $cache = null;

    if ($cache !== null) {
        return $cache;
    }

    $base = defined('OPENFRAME_PATH') ? OPENFRAME_PATH : dirname(__DIR__);
    $file = $base . '/includes/groups.php';

    if (is_file($file)) {
        $loaded = include $file;
        $cache = is_array($loaded) ? $loaded : array();
    } else {
        $cache = array();
    }

    return $cache;
}

/**
 * Find a group config entry by its displayed/localized name.
 *
 * Matches against key, name_en, and name_ar.
 *
 * @param string $groupName
 * @return array|null
 */
function find_group_config($groupName)
{
    $groupName = (string) $groupName;

    foreach (get_groups_config() as $key => $group) {
        if ($key === $groupName) {
            return $group;
        }
        if (isset($group['name_en']) && (string) $group['name_en'] === $groupName) {
            return $group;
        }
        if (isset($group['name_ar']) && (string) $group['name_ar'] === $groupName) {
            return $group;
        }
    }

    return null;
}

/**
 * Whether a module group should be shown in the NavBar.
 * If no config exists for the group, defaults to visible.
 */
function is_group_visible_in_menu($groupName)
{
    $group = find_group_config($groupName);
    if ($group === null) {
        return true;
    }
    return !empty($group['menu']);
}

/**
 * Whether a module group should be shown in the Side menu.
 * If no config exists for the group, defaults to visible.
 */
function is_group_visible_in_submenu($groupName)
{
    $group = find_group_config($groupName);
    if ($group === null) {
        return true;
    }
    return !empty($group['submenu']);
}

/**
 * Return enabled modules organized by their "group" field (used by the sidemenu).
 *
 * Modules without a group (empty 'group' value) are placed under the null key
 * and rendered as ungrouped items (not inside a dropdown).
 * If a group does not exist yet it is created; otherwise the module is added
 * to the existing group.
 *
 * @return array<string|int,array<string,array>> group => slug => module.
 *   Use null key for ungrouped modules.
 */
function get_modules_by_group()
{
    $groups = array();
    $ungrouped = array();

    foreach (enabled_modules() as $slug => $module) {
        $group = !empty($module['group']) ? (string) $module['group'] : null;

        if ($group === null) {
            $ungrouped[$slug] = $module;
        } else {
            if (!isset($groups[$group])) {
                $groups[$group] = array();
            }

            $groups[$group][$slug] = $module;
        }
    }

    // Sort groups: "System Configuration" / "إعدادات النظام" first, then alphabetically
    uksort($groups, function ($a, $b) {
        $aIsSystem = ($a === 'System Configuration' || $a === 'إعدادات النظام');
        $bIsSystem = ($b === 'System Configuration' || $b === 'إعدادات النظام');
        if ($aIsSystem && !$bIsSystem) {
            return -1;
        }
        if (!$aIsSystem && $bIsSystem) {
            return 1;
        }
        return strcmp($a, $b);
    });

    return array('ungrouped' => $ungrouped, 'groups' => $groups);
}
