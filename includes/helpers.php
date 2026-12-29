<?php
/**
 * OpenFrame — Helpers
 * --------------------
 * Small, dependency-free utilities shared by modules: redirects, CSRF
 * protection, flash messages, request input, JSON responses and errors.
 *
 * Load with: require_once __DIR__ . '/includes/helpers.php';
 */

if (!defined('OPENFRAME')) {
    header('Location: ' . rtrim(OPENFRAME_URL ?? '', '/') . '/');
    exit;
}

/**
 * Redirect to a URL and stop the request.
 *
 *   redirect(url('index.php?module=home'));
 *
 * @param string $url
 * @return void
 */
function redirect($url)
{
    if (!headers_sent()) {
        header('Location: ' . $url);
    } else {
        echo '<meta http-equiv="refresh" content="0;url=' . e($url) . '">';
    }

    exit;
}

/**
 * The CSRF token for the current session (created on first use).
 *
 * @return string
 */
function csrf_token()
{
    $token = app_session_get('csrf_token');

    if (!is_string($token) || $token === '') {
        $token = bin2hex(random_bytes(32));
        app_session_set('csrf_token', $token);
    }

    return $token;
}

/**
 * Hidden input for a POST form.
 *
 *   <form method="post"><?php echo csrf_field(); ?> ... </form>
 *
 * @return string
 */
function csrf_field()
{
    return '<input type="hidden" name="csrf_token" value="' . e(csrf_token()) . '">';
}

/**
 * Verify the token of the current POST request; stops with 403 on failure.
 *
 * Call it at the top of every POST branch:  csrf_check();
 *
 * @return void
 */
function csrf_check()
{
    $sent = isset($_POST['csrf_token']) ? (string) $_POST['csrf_token'] : '';

    // AJAX/JSON requests send the token as a header instead.
    if ($sent === '' && isset($_SERVER['HTTP_X_CSRF_TOKEN'])) {
        $sent = (string) $_SERVER['HTTP_X_CSRF_TOKEN'];
    }

    if ($sent === '' || !hash_equals(csrf_token(), $sent)) {
        abort(403, 'Invalid or expired form token. Go back, reload the page and try again.');
    }
}

/**
 * Queue a flash message for the next page view.
 *
 *   flash('success', 'Saved successfully.');
 *
 * Types: success, danger, warning, info (Bootstrap alert colours).
 */
function flash($type, $message)
{
    $messages = app_session_get('flash');

    if (!is_array($messages)) {
        $messages = array();
    }

    $messages[] = array('type' => $type, 'message' => $message);

    app_session_set('flash', $messages);
}

/**
 * Render and clear all queued flash messages as Bootstrap alerts.
 *
 * header.php calls this automatically after opening <main>.
 *
 * @return string HTML
 */
function flash_render()
{
    $messages = app_session_get('flash');

    if (empty($messages) || !is_array($messages)) {
        return '';
    }

    $closeLabel = function_exists('lang') ? lang('common.close') : 'Close';

    $html = '';

    foreach ($messages as $item) {
        $type = isset($item['type']) && in_array($item['type'], array('success', 'danger', 'warning', 'info'), true)
            ? $item['type']
            : 'info';

        $message = isset($item['message']) ? $item['message'] : '';

        $html .= '<div class="alert alert-' . $type . ' alert-dismissible fade show" role="alert">'
            . e($message)
            . '<button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="'
            . e($closeLabel) . '"></button></div>';
    }

    app_session_forget('flash');

    return $html;
}

/**
 * A trimmed GET/POST value (POST wins), or $default when absent.
 *
 *   $name = input('full_name');
 *
 * @return string
 */
function input($key, $default = '')
{
    if (isset($_POST[$key]) && !is_array($_POST[$key])) {
        return trim((string) $_POST[$key]);
    }

    if (isset($_GET[$key]) && !is_array($_GET[$key])) {
        return trim((string) $_GET[$key]);
    }

    return $default;
}

/**
 * TRUE when the current request is a POST.
 *
 * @return bool
 */
function is_post()
{
    return (strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST');
}

/**
 * TRUE when the current request is an AJAX/fetch call.
 *
 * @return bool
 */
function is_ajax()
{
    $requested = strtolower($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '');

    return $requested === 'xmlhttprequest'
        || stripos($_SERVER['HTTP_ACCEPT'] ?? '', 'application/json') !== false;
}

/**
 * JSON encoded for embedding inside a <script> block.
 *
 * Unlike e(json_encode(...)), HTML entities are never produced - quotes,
 * tags and ampersands are hex-escaped so the value is JS-safe and XSS-safe.
 *
 *   const rows = <?php echo js_json($rows); ?>;
 *
 * @param mixed $data
 * @return string
 */
function js_json($data)
{
    return json_encode(
        $data,
        JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE
    );
}

/**
 * Derive a 3-letter department code from its English name.
 *
 *   "Finance"              -> "FIN"
 *   "Human Resources"      -> "HUR"
 *   "Project Management"   -> "PMT" (initials first, then padding)
 *
 * @param string $name
 * @return string  3 uppercase alphanumeric characters
 */
function of_department_code($name)
{
    $name = trim((string) $name);
    $words = preg_split('/[^A-Za-z0-9]+/', $name, -1, PREG_SPLIT_NO_EMPTY);
    $code = '';

    if ($words) {
        foreach ($words as $word) {
            $code .= strtoupper($word[0]);
            if (strlen($code) >= 3) {
                break;
            }
        }

        // Pad from the first word when there are too few initials.
        $first = strtoupper(preg_replace('/[^A-Za-z0-9]/', '', $words[0]));
        for ($i = 1; strlen($code) < 3 && $i < strlen($first); $i++) {
            $code .= $first[$i];
        }
    }

    $code = substr(preg_replace('/[^A-Z0-9]/', '', strtoupper($code)), 0, 3);

    return str_pad($code, 3, 'X');
}

/**
 * All persisted settings (key => value), cached for the request.
 *
 * Stored in the `settings` table, mirrored into includes/config.local.php
 * for values that must be known before the database connects.
 *
 * @return array<string,string>
 */
function of_settings_all()
{
    static $cache = null;

    if ($cache !== null) {
        return $cache;
    }

    $cache = array();
    if (function_exists('db_table') && db_table_exists('settings')) {
        foreach (db_rows('SELECT setting_key, setting_value FROM ' . db_table('settings')) as $row) {
            $cache[$row['setting_key']] = $row['setting_value'];
        }
    }

    return $cache;
}

/**
 * One persisted setting with a default.
 *
 *   of_setting('landing_mode', 'login');
 *
 * @param string $key
 * @param mixed  $default
 * @return mixed
 */
function of_setting($key, $default = null)
{
    $all = of_settings_all();

    return (array_key_exists($key, $all) && $all[$key] !== null) ? $all[$key] : $default;
}

/**
 * Create or update a persisted setting.
 *
 * @param string $key
 * @param string $value
 * @return void
 */
function of_setting_set($key, $value)
{
    $existing = db_row('SELECT setting_key FROM ' . db_table('settings') . ' WHERE setting_key = ?', array($key));
    if ($existing) {
        db_update('settings', array('setting_value' => $value, 'updated_at' => now()), 'setting_key = ?', array($key));
    } else {
        db_insert('settings', array('setting_key' => $key, 'setting_value' => $value, 'updated_at' => now()));
    }
}

/**
 * Update includes/config.local.php with define() values, keeping the
 * existing entries. Used by the installer and the System Settings module.
 *
 *   of_local_config_update(array('APP_NAME' => 'My App'));
 *
 * @param array<string,mixed> $values
 * @return bool
 */
function of_local_config_update(array $values)
{
    $base = defined('OPENFRAME_PATH') ? OPENFRAME_PATH : dirname(__DIR__);
    $file = $base . '/includes/config.local.php';

    $existing = array();
    if (is_file($file)) {
        $content = file_get_contents($file);
        if ($content !== false && preg_match_all("/define\\('([A-Z0-9_]+)',\\s*(.+?)\\);/s", $content, $m, PREG_SET_ORDER)) {
            foreach ($m as $set) {
                $existing[$set[1]] = trim($set[2]);
            }
        }
    }

    foreach ($values as $key => $value) {
        $existing[$key] = var_export($value, true);
    }

    $out = "<?php\n"
        . "/**\n"
        . " * OpenFrame Lite - local configuration.\n"
        . " * Managed by the installer and the System Settings module.\n"
        . " */\n\n";

    foreach ($existing as $key => $literal) {
        $out .= "define('" . $key . "', " . $literal . ");\n";
    }

    return file_put_contents($file, $out) !== false;
}

/**
 * Send a JSON response and stop.
 *
 *   json_response(array('ok' => true));
 *
 * @param mixed $data
 * @param int   $status
 */
function json_response($data, $status = 200)
{
    // The front controller buffers output and prints the layout before the
    // module runs: drop all of it so the body is pure JSON.
    while (ob_get_level() > 0) {
        ob_end_clean();
    }

    if (!headers_sent()) {
        http_response_code($status);
        header('Content-Type: application/json; charset=utf-8');
    }

    echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

/**
 * Stop the request with an HTTP error page.
 *
 *   abort(404);
 *   abort(403, 'You are not allowed to view this page.');
 */
function abort($code = 404, $message = '')
{
    $code    = (int) $code;
    $titles  = array(
        400 => 'Bad request',
        401 => 'Unauthorized',
        403 => 'Forbidden',
        404 => 'Not found',
        405 => 'Method not allowed',
        500 => 'Server error',
    );
    $title   = isset($titles[$code]) ? $titles[$code] : 'Error';
    $message = $message !== '' ? $message : 'The requested page could not be loaded.';

    http_response_code($code);

    /* When the layout already started, just print the alert inside it. */
    if (headers_sent()) {
        echo '<div class="alert alert-danger"><h1 class="h4 alert-heading">'
            . e($code . ' — ' . $title) . '</h1><p class="mb-0">' . e($message) . '</p></div>';
        exit;
    }

    echo '<!DOCTYPE html><html lang="en"><head><meta charset="utf-8">'
        . '<title>' . e($code . ' — ' . $title) . '</title>'
        . '<link rel="stylesheet" href="' . e(url('assets/css/bootstrap.min.css')) . '"></head>'
        . '<body class="bg-body-tertiary"><div class="container py-5"><div class="alert alert-danger">'
        . '<h1 class="h4 alert-heading">' . e($code . ' — ' . $title) . '</h1>'
        . '<p class="mb-0">' . e($message) . '</p></div></div></body></html>';
    exit;
}

/**
 * Scan the lang directory for available translation files.
 *
 * @return array  language codes (e.g. ['en', 'ar'])
 */
function get_available_languages()
{
    $langDir = defined('OPENFRAME_PATH') ? OPENFRAME_PATH . '/lang' : __DIR__ . '/../lang';

    if (!is_dir($langDir)) {
        return ['en'];
    }

    $langs = array();
    foreach (glob($langDir . '/*.php') as $file) {
        $langs[] = basename($file, '.php');
    }

    sort($langs);

    return $langs;
}

/**
 * Current interface language code (e.g. 'en', 'ar').
 *
 * @return string
 */
function html_lang()
{
    if (function_exists('app_session_get')) {
        return (string) app_session_get('lang', defined('OPENFRAME_DEFAULT_LANG') ? OPENFRAME_DEFAULT_LANG : 'en');
    }

    return defined('OPENFRAME_DEFAULT_LANG') ? OPENFRAME_DEFAULT_LANG : 'en';
}

/**
 * TRUE when the current interface language is written right-to-left.
 *
 * @return bool
 */
function is_rtl()
{
    return in_array(html_lang(), array('ar', 'he', 'fa', 'ur'), true);
}

/**
 * Text direction of the current interface language: 'rtl' or 'ltr'.
 *
 * @return string
 */
function html_dir()
{
    return is_rtl() ? 'rtl' : 'ltr';
}

/**
 * Load the language translations for the current request.
 *
 * The language is taken from ?lang= if provided, otherwise from the session,
 * falling back to OPENFRAME_DEFAULT_LANG (default 'ar'). The result is cached
 * for the request.
 *
 * @return array  translation strings
 */
function load_lang()
{
    static $cache = array();

    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }

    $available = get_available_languages();
    $default   = defined('OPENFRAME_DEFAULT_LANG') ? OPENFRAME_DEFAULT_LANG : 'en';
    $langCode  = isset($_GET['lang']) ? $_GET['lang'] : app_session_get('lang', $default);

    if (!in_array($langCode, $available, true)) {
        $langCode = in_array($default, $available, true) ? $default : 'en';
    }

    app_session_set('lang', $langCode);

    if (isset($cache[$langCode])) {
        return $cache[$langCode];
    }

    $langFile = defined('OPENFRAME_PATH')
        ? OPENFRAME_PATH . '/lang/' . $langCode . '.php'
        : __DIR__ . '/../lang/' . $langCode . '.php';

    if (is_file($langFile)) {
        $lang = include $langFile;
    } else {
        $lang = array();
    }

    $cache[$langCode] = $lang;

    return $lang;
}

/**
 * Translate a language key.
 *
 *   echo lang('common.save');
 *
 * @param string $key
 * @param string $default
 * @return string
 */
function lang($key, $default = '', array $params = array())
{
    $translations = load_lang();

    if (isset($translations[$key])) {
        $text = $translations[$key];
    } else {
        $text = $default !== '' ? $default : $key;
    }

    // Optional placeholder replacement: lang('key', 'default', ['{count}' => 5])
    if (!empty($params)) {
        $text = strtr($text, $params);
    }

    return $text;
}

/**
 * Current date/time in MySQL DATETIME format.
 *
 * @return string  e.g. 2026-10-25 14:30:00
 */
function now()
{
    return date('Y-m-d H:i:s');
}

/**
 * Random RFC 4122 version 4 GUID/UUID.
 *
 * Used by computed GUID fields in generated modules.
 *
 * @return string  e.g. 6f1c2b3a-9d4e-4f5a-8b7c-1d2e3f4a5b6c
 */
function of_guid()
{
    $data = random_bytes(16);
    $data[6] = chr((ord($data[6]) & 0x0f) | 0x40); // version 4
    $data[8] = chr((ord($data[8]) & 0x3f) | 0x80); // variant RFC 4122

    return vsprintf('%s%s-%s-%s-%s-%s%s%s', str_split(bin2hex($data), 4));
}

/**
 * Cut a string to a maximum length, adding an ellipsis.
 *
 * @return string
 */
function str_limit($value, $limit = 80, $end = '…')
{
    $value = (string) $value;

    if (function_exists('mb_strlen') && mb_strlen($value, 'UTF-8') <= $limit) {
        return $value;
    }

    if (!function_exists('mb_strlen') && strlen($value) <= $limit) {
        return $value;
    }

    $cut = function_exists('mb_substr')
        ? mb_substr($value, 0, $limit, 'UTF-8')
        : substr($value, 0, $limit);

    return rtrim($cut) . $end;
}

/**
 * TRUE when the current request expects JSON (AJAX/fetch).
 * Kept as an alias for readability in views.
 *
 * @return bool
 */
function wants_json()
{
    return is_ajax();
}

/**
 * Prevent direct access to a module's index.php file.
 *
 * If a user opens a module file directly (e.g.
 * http://localhost/OpenFrame/modules/home/index.php) instead of going
 * through the front controller (http://localhost/OpenFrame/?module=home),
 * this function redirects them to the root index.php.
 *
 * Call it at the very top of every module index.php file:
 *
 *   require_framework();
 *
 * @return void
 */
function require_framework()
{
    $script = $_SERVER['SCRIPT_NAME'] ?? '';
    $script = str_replace('\\', '/', $script);

    // If the requested script lives inside the modules/ folder, redirect to
    // front controller, EXCEPT for login module which needs direct access.
    if (preg_match('#/modules/[^/]+/index\.php$#i', $script)) {
        // Allow login module to be accessed directly (it's the entry point)
        if (strpos($script, 'modules/login/index.php') !== false) {
            return;
        }
        $base = rtrim(OPENFRAME_URL ?? '', '/');
        $redirectUrl = $base . '/';
        if (!headers_sent()) {
            header('Location: ' . $redirectUrl);
        } else {
            echo '<meta http-equiv="refresh" content="0;url=' . e($redirectUrl) . '">';
        }
        exit;
    }
}

/**
 * Read and load all modules from the modules directory.
 *
 * This is a wrapper around get_modules() provided so that modules can be
 * loaded from helper context as well.
 *
 * @return array<string,array> slug => module properties
 */
function load_modules()
{
    return get_modules();
}

/* ------------------------------------------------------------------
 * Authentication helpers
 * ------------------------------------------------------------------ */

/**
 * Get the currently logged-in user, or null if nobody is logged in.
 *
 * Result is cached for the request.
 *
 * @return array|null
 */
function current_user()
{
    static $user = null;

    if ($user !== null) {
        return $user;
    }

    if (empty(app_session_get('user_id'))) {
        return $user = null;
    }

    $user = db_row('SELECT * FROM ' . db_table('users') . ' WHERE id = ?', [(int) app_session_get('user_id')]);

    return $user;
}

/**
 * Require the user to be logged in. Redirects to the login module otherwise.
 *
 * @return void
 */
function require_login()
{
    if (!current_user()) {
        // Don't redirect if we're already on the login page (avoid redirect loop)
        $currentScript = $_SERVER['SCRIPT_NAME'] ?? '';
        $scriptName = str_replace('\\', '/', $currentScript);
        $isLoginPage = strpos($scriptName, 'modules/login/index.php') !== false;

        if (!$isLoginPage) {
            $landing = app_session_get('landing_page', 'login');
            redirect(url('index.php?module=' . $landing));
        }
    }
}

/**
 * Require the user to have a specific permission level.
 *
 * Levels: superadmin, admin, user
 *
 * @param string $level Required level
 * @return void
 */
function require_level($level)
{
    require_login();

    $user = current_user();

    if (!$user || $user['level'] !== $level) {
        abort(403, 'You do not have permission to open this page.');
    }
}

/**
 * Require the user to have one of several permission levels.
 *
 * @param array $levels Allowed levels
 * @return void
 */
function require_any_level(array $levels)
{
    require_login();

    $user = current_user();

    if (!$user || !in_array($user['level'], $levels, true)) {
        abort(403, 'You do not have permission to open this page.');
    }
}

/**
 * Department ids a user belongs to (cached per request).
 *
 * @param array $user
 * @return array<int>
 */
function user_department_ids($user)
{
    static $cache = array();

    $uid = (int) ($user['id'] ?? 0);
    if ($uid <= 0) {
        return array();
    }
    if (isset($cache[$uid])) {
        return $cache[$uid];
    }

    $ids = array();
    if (function_exists('db_table') && db_table_exists('department_members')) {
        foreach (db_rows('SELECT department_id FROM ' . db_table('department_members') . ' WHERE user_id = ?', array($uid)) as $row) {
            $ids[] = (int) $row['department_id'];
        }
    }

    return $cache[$uid] = $ids;
}

/**
 * Permissions granted to a user through permission profiles, either
 * assigned directly or through the departments they belong to.
 *
 * @param array $user
 * @return array{permissions:array<string,bool>,modules:array<string,array{view:bool,edit:bool}>}
 */
function user_profile_grants($user)
{
    static $cache = array();

    $uid = (int) ($user['id'] ?? 0);
    $empty = array('permissions' => array(), 'modules' => array());
    if ($uid <= 0) {
        return $empty;
    }
    if (isset($cache[$uid])) {
        return $cache[$uid];
    }

    $grants = $empty;

    if (!function_exists('db_table') || !db_table_exists('permission_profiles') || !db_table_exists('permission_assignments')) {
        return $cache[$uid] = $grants;
    }

    $clauses = array('(a.assignee_type = ? AND a.assignee_id = ?)');
    $params  = array('user', $uid);

    $deptIds = user_department_ids($user);
    if ($deptIds) {
        $clauses[] = '(a.assignee_type = ? AND a.assignee_id IN (' . implode(',', array_fill(0, count($deptIds), '?')) . '))';
        $params[] = 'department';
        foreach ($deptIds as $deptId) {
            $params[] = $deptId;
        }
    }

    $rows = db_rows(
        'SELECT p.permissions, p.module_permissions FROM ' . db_table('permission_profiles') . ' p
         JOIN ' . db_table('permission_assignments') . ' a ON a.profile_id = p.id
         WHERE p.is_active = 1 AND (' . implode(' OR ', $clauses) . ')',
        $params
    );

    foreach ($rows as $row) {
        $perms = json_decode((string) $row['permissions'], true);
        foreach ((array) $perms as $perm) {
            if (is_string($perm) && $perm !== '') {
                $grants['permissions'][$perm] = true;
            }
        }

        $mods = json_decode((string) $row['module_permissions'], true);
        foreach ((array) $mods as $modSlug => $flags) {
            if (!isset($grants['modules'][$modSlug])) {
                $grants['modules'][$modSlug] = array('view' => false, 'edit' => false);
            }
            foreach (array('view', 'edit') as $flag) {
                if (!empty($flags[$flag])) {
                    $grants['modules'][$modSlug][$flag] = true;
                }
            }
        }
    }

    return $cache[$uid] = $grants;
}

/**
 * Check whether the current user can view a module.
 * Checks the opf_module_permissions table if it exists; otherwise
 * falls back to the module's enabled flag.
 *
 * @param string $slug Module slug
 * @return bool
 */
function module_user_can_view($slug)
{
    $user = current_user();
    if (!$user) {
        return false;
    }

    // Superadmins can view everything
    if ($user['level'] === 'superadmin') {
        return true;
    }

    // Check module permissions table if it exists
    if (function_exists('db_table') && db_table_exists('module_permissions')) {
        $perm = db_row(
            'SELECT can_view FROM ' . db_table('module_permissions') .
            ' WHERE user_id = ? AND module_slug = ? LIMIT 1',
            [(int) $user['id'], $slug]
        );
        if ($perm !== null) {
            return !empty($perm['can_view']);
        }
    }

    // Permission profiles (directly or through departments)
    $grants = user_profile_grants($user);
    if (isset($grants['modules'][$slug])) {
        return !empty($grants['modules'][$slug]['view']);
    }

    // Fall back to module enabled flag
    $mod = get_module($slug);
    return $mod !== null && !empty($mod['enabled']);
}

/**
 * Check whether the current user can edit a module.
 *
 * @param string $slug Module slug
 * @return bool
 */
function module_user_can_edit($slug)
{
    $user = current_user();
    if (!$user) {
        return false;
    }

    // Superadmins can edit everything
    if ($user['level'] === 'superadmin') {
        return true;
    }

    // Explicit per-user row wins
    if (function_exists('db_table') && db_table_exists('module_permissions')) {
        $perm = db_row(
            'SELECT can_edit FROM ' . db_table('module_permissions') .
            ' WHERE user_id = ? AND module_slug = ? LIMIT 1',
            [(int) $user['id'], $slug]
        );
        if ($perm !== null) {
            return !empty($perm['can_edit']);
        }
    }

    // Permission profiles (directly or through departments)
    $grants = user_profile_grants($user);
    if (isset($grants['modules'][$slug])) {
        return !empty($grants['modules'][$slug]['edit']);
    }

    // Admins can edit enabled modules by default (explicit rows/profiles above
    // can still deny a specific module).
    if ($user['level'] === 'admin') {
        $mod = get_module($slug);
        return $mod !== null && !empty($mod['enabled']);
    }

    return false;
}

/**
 * Log the current user out and redirect to the landing page.
 *
 * @return void
 */
function logout_user()
{
    app_session_forget(
        'user_id',
        'user_level',
        'user_name',
        'otp_verified',
        'otp_pending_user_id',
        'otp_setup_secret',
        'otp_attempts'
    );
    session_regenerate_id(true);

    $landing = app_session_get('landing_page', 'login');
    redirect(url('index.php?module=' . $landing));
}

/* ------------------------------------------------------------------
 * Login throttling
 * Counters live in the system temp directory, keyed by username + IP,
 * so they survive session resets.
 * ------------------------------------------------------------------ */

/**
 * Path of the throttle state file for a username + client IP.
 *
 * @param string $username
 * @return string
 */
function login_throttle_file($username)
{
    $key = strtolower(trim((string) $username)) . '|' . ($_SERVER['REMOTE_ADDR'] ?? 'cli');

    return rtrim(sys_get_temp_dir(), '/\\') . DIRECTORY_SEPARATOR . 'openframe_login_' . hash('sha256', $key) . '.json';
}

/**
 * Seconds the caller must wait before another attempt (0 = allowed).
 *
 * @param string $username
 * @param int    $maxAttempts
 * @param int    $window
 * @return int
 */
function login_throttle_remaining($username, $maxAttempts = 5, $window = 900)
{
    $file = login_throttle_file($username);
    if (!is_file($file)) {
        return 0;
    }
    $data = json_decode((string) @file_get_contents($file), true);
    if (!is_array($data) || empty($data['count']) || empty($data['first'])) {
        return 0;
    }
    $elapsed = time() - (int) $data['first'];
    if ($elapsed >= $window) {
        @unlink($file);
        return 0;
    }
    if ((int) $data['count'] < $maxAttempts) {
        return 0;
    }

    return max(1, $window - $elapsed);
}

/**
 * Record a failed login attempt.
 *
 * @param string $username
 * @param int    $window
 * @return void
 */
function login_throttle_fail($username, $window = 900)
{
    $file = login_throttle_file($username);
    $data = array('count' => 0, 'first' => time());
    if (is_file($file)) {
        $existing = json_decode((string) @file_get_contents($file), true);
        if (is_array($existing) && !empty($existing['first']) && (time() - (int) $existing['first']) < $window) {
            $data = $existing;
        }
    }
    $data['count'] = (int) $data['count'] + 1;
    @file_put_contents($file, json_encode($data), LOCK_EX);
}

/**
 * Clear the counter after a successful login.
 *
 * @param string $username
 * @return void
 */
function login_throttle_clear($username)
{
    @unlink(login_throttle_file($username));
}

/* ------------------------------------------------------------------
 * TOTP (Time-based One-Time Password) helpers
 * Implemented with hash_hmac (SHA-1) - no openssl required.
 * ------------------------------------------------------------------ */

/**
 * Generate a random TOTP secret key (base32 encoded).
 *
 * @param int $length Number of base32 characters (default 32 = 160 bits)
 * @return string Base32-encoded secret key
 */
function otp_generate_secret($length = 32)
{
    $chars = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ234567';
    $secret = '';
    $cl = strlen($chars);
    for ($i = 0; $i < $length; $i++) {
        $secret .= $chars[random_int(0, $cl - 1)];
    }
    return $secret;
}

/**
 * Decode a base32-encoded secret to binary.
 *
 * @param string $secret Base32-encoded secret
 * @return string Binary secret
 */
function otp_base32_decode($secret)
{
    $secret = strtoupper((string) $secret);
    $chars = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ234567';
    $map = [];
    for ($i = 0; $i < strlen($chars); $i++) {
        $map[$chars[$i]] = $i;
    }

    $bin = '';
    $val = 0;
    $bits = 0;

    for ($i = 0; $i < strlen($secret); $i++) {
        $c = $secret[$i];
        if (!isset($map[$c])) {
            continue;
        }
        $val = ($val << 5) | $map[$c];
        $bits += 5;
        if ($bits >= 8) {
            $bits -= 8;
            $bin .= chr(($val >> $bits) & 0xFF);
        }
    }

    return $bin;
}

/**
 * Generate a TOTP code for the given secret.
 *
 * @param string $secret Base32-encoded secret
 * @param int|null $time Unix timestamp (defaults to current time)
 * @return string 6-digit TOTP code
 */
function otp_generate_code($secret, $time = null)
{
    $time = $time ?? (int) floor(time() / 30);
    $key = otp_base32_decode($secret);
    $msg = '';
    for ($i = 7; $i >= 0; $i--) {
        $msg .= chr(($time >> ($i * 8)) & 0xFF);
    }
    $hash = hash_hmac('sha1', $msg, $key, true);
    $offset = ord(substr($hash, -1)) & 0x0F;
    $binary = substr($hash, $offset, 4);
    $unpacked = unpack('N', $binary);
    $binary = ($unpacked[1] & 0x7FFFFFFF);
    $code = $binary % 1000000;
    return str_pad((string) $code, 6, '0', STR_PAD_LEFT);
}

/**
 * Verify a TOTP code against the secret.
 *
 * @param string $secret Base32-encoded secret
 * @param string $code 6-digit code to verify
 * @param int $window Time window tolerance (default 1 = ±30 seconds)
 * @return bool True if code is valid
 */
function otp_verify($secret, $code, $window = 1)
{
    if (empty($secret) || $code === '') {
        return false;
    }

    $now = (int) floor(time() / 30);
    $code = (string) $code;

    for ($i = -$window; $i <= $window; $i++) {
        if (hash_equals(otp_generate_code($secret, $now + $i), (string) $code)) {
            return true;
        }
    }

    return false;
}

/**
 * Generate a TOTP provisioning URI for QR code.
 *
 * @param string $secret Base32-encoded secret
 * @param string $username Username
 * @param string $issuer Issuer name (default: OpenFrame)
 * @return string otpauth:// URI
 */
function otp_provisioning_uri($secret, $username, $issuer = 'OpenFrame')
{
    return sprintf(
        'otpauth://totp/%s:%s?secret=%s&issuer=%s',
        rawurlencode($issuer),
        rawurlencode($username),
        rawurlencode($secret),
        rawurlencode($issuer)
    );
}

/**
 * TRUE when the user must complete TOTP (superadmin or admin).
 *
 * @param array|null $user
 * @return bool
 */
function otp_is_privileged($user)
{
    return is_array($user) && in_array($user['level'] ?? '', array('superadmin', 'admin'), true);
}

/**
 * TRUE when the user must complete TOTP at sign-in.
 *
 * - Any account that enabled two-factor authentication is challenged.
 * - Privileged roles (superadmin/admin) are only forced when the
 *   OPENFRAME_OTP_POLICY setting is 'admins_required'.
 *
 * @param array|null $user
 * @return bool
 */
function otp_required_for($user)
{
    if (!is_array($user)) {
        return false;
    }

    if (!empty($user['otp_enabled'])) {
        return true;
    }

    $policy = defined('OPENFRAME_OTP_POLICY') ? OPENFRAME_OTP_POLICY : 'optional';

    return $policy === 'admins_required' && otp_is_privileged($user);
}

/**
 * Complete login after password (users) or after TOTP (admins).
 *
 * @param array $user
 * @return void
 */
function otp_finish_login(array $user)
{
    session_regenerate_id(true);

    app_session_set('user_id', (int) $user['id']);
    app_session_set('user_level', $user['level']);
    app_session_set('user_name', $user['full_name']);
    app_session_set('otp_verified', 1);

    app_session_forget(
        'otp_pending_user_id',
        'otp_setup_secret',
        'otp_attempts'
    );
}

/**
 * Offline QR markup for a TOTP provisioning URI.
 * High-contrast HTML table (no CDN, no image API).
 *
 * @param string $data
 * @param int    $modulePx  Pixel size of one QR module
 * @return string
 */
function otp_qr_html($data, $modulePx = 6)
{
    $file = __DIR__ . '/qrcode.php';
    if (!function_exists('qrcode_html') && is_file($file)) {
        require_once $file;
    }

    if (!function_exists('qrcode_html')) {
        return '';
    }

    return qrcode_html($data, max(4, (int) $modulePx), 4);
}

/**
 * Encrypt a plain-text password using AES-256-CBC.
 *
 * The IV is prepended to the ciphertext and the result is base64-encoded
 * so it can be stored in a single VARCHAR column.
 *
 * @param string $plain
 * @return string  base64-encoded encrypted value (IV + ciphertext)
 */
function encrypt_password($plain)
{
    $key    = ENCRYPTION_KEY;
    $method = 'aes-256-cbc';
    $key    = substr(hash('sha256', $key, true), 0, 32);
    $iv     = openssl_random_pseudo_bytes(openssl_cipher_iv_length($method));

    $cipher = openssl_encrypt($plain, $method, $key, OPENSSL_RAW_DATA, $iv);

    return base64_encode($iv . $cipher);
}

/**
 * Decrypt a password that was encrypted with encrypt_password().
 *
 * @param string $encrypted  base64-encoded value from encrypt_password()
 * @return string|false  plain-text password, or false on failure
 */
function decrypt_password($encrypted)
{
    $key    = ENCRYPTION_KEY;
    $method = 'aes-256-cbc';
    $key    = substr(hash('sha256', $key, true), 0, 32);

    $data   = base64_decode($encrypted, true);
    if ($data === false) {
        return false;
    }

    $ivLen   = openssl_cipher_iv_length($method);
    $iv      = substr($data, 0, $ivLen);
    $cipher  = substr($data, $ivLen);

    return openssl_decrypt($cipher, $method, $key, OPENSSL_RAW_DATA, $iv);
}

/* ------------------------------------------------------------------
 * Password hashing
 *
 * New passwords are stored with password_hash() (one-way). Legacy
 * AES-encrypted values are still accepted once and upgraded on login.
 * ------------------------------------------------------------------ */

/**
 * Hash a password for storage.
 *
 * @param string $plain
 * @return string
 */
function password_store($plain)
{
    return password_hash((string) $plain, PASSWORD_DEFAULT);
}

/**
 * TRUE when a stored value is a legacy reversible (AES) value.
 *
 * @param string $stored
 * @return bool
 */
function password_needs_upgrade($stored)
{
    return !preg_match('/^\$(2[aby]|argon2)/', (string) $stored);
}

/**
 * Verify a password against a stored hash.
 *
 * Accepts modern one-way hashes and legacy AES values so accounts keep
 * working after the upgrade. Call password_needs_upgrade() and re-save
 * with password_store() on success to migrate the account.
 *
 * @param string $plain
 * @param string $stored
 * @return bool
 */
function password_check($plain, $stored)
{
    $stored = (string) $stored;
    if ($stored === '') {
        return false;
    }

    if (!password_needs_upgrade($stored)) {
        return password_verify((string) $plain, $stored);
    }

    $decrypted = decrypt_password($stored);

    return $decrypted !== false && hash_equals($decrypted, (string) $plain);
}