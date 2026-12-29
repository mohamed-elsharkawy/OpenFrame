<?php
/**
 * Permissions module - catalog of grantable permissions.
 *
 * The module list comes from the scanned /modules folder (get_modules());
 * fine-grained permission keys are discovered from of_user_can('...')
 * calls across the codebase so the list follows the code.
 */

/**
 * Scanned modules, grouped for display.
 *
 * @return array<string,array{slug:string,name_en:string,name_ar:string,group_en:string,enabled:bool}>
 */
function permissions_module_catalog()
{
    $modules = array();

    foreach (get_modules() as $slug => $mod) {
        $modules[$slug] = array(
            'slug'     => $slug,
            'name_en'  => isset($mod['name_en']) && $mod['name_en'] !== '' ? $mod['name_en'] : $slug,
            'name_ar'  => isset($mod['name_ar']) && $mod['name_ar'] !== '' ? $mod['name_ar'] : (isset($mod['name_en']) ? $mod['name_en'] : $slug),
            'group_en' => isset($mod['group_en']) ? (string) $mod['group_en'] : (isset($mod['group']) ? (string) $mod['group'] : ''),
            'enabled'  => !empty($mod['enabled']),
        );
    }

    uasort($modules, function ($a, $b) {
        return strcmp($a['group_en'] . ' ' . $a['name_en'], $b['group_en'] . ' ' . $b['name_en']);
    });

    return $modules;
}

/**
 * Fine-grained permission keys used in the codebase.
 *
 * @return array<string>
 */
function permissions_known_keys()
{
    static $keys = null;

    if ($keys !== null) {
        return $keys;
    }

    $found = array();
    $dirs = array(OPENFRAME_PATH . '/includes', OPENFRAME_PATH . '/modules');

    foreach ($dirs as $dir) {
        if (!is_dir($dir)) {
            continue;
        }
        $it = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($dir, FilesystemIterator::SKIP_DOTS));
        foreach ($it as $file) {
            if (substr($file->getFilename(), -4) !== '.php') {
                continue;
            }
            $src = file_get_contents($file->getPathname());
            if ($src !== false && preg_match_all('/of_user_can\(\s*\'([a-z0-9_.\-]+)\'/i', $src, $m)) {
                foreach ($m[1] as $key) {
                    $found[$key] = true;
                }
            }
        }
    }

    ksort($found);

    return $keys = array_keys($found);
}
