# OpenFrame Lite — Developer reference

This is the complete function and module reference. For install and a shorter index, see [README.md](../README.md).
For a step-by-step tutorial with full modules, see [MODULE-DEVELOPMENT.md](MODULE-DEVELOPMENT.md).

---

## Contents

1. [Architecture](#1-architecture)
2. [Create a new module](#2-create-a-new-module)
3. [Create an action inside a module](#3-create-an-action-inside-a-module)
4. [CRUD — `includes/db.php`](#4-crud--includesdbphp)
5. [Helpers — `includes/helpers.php`](#5-helpers--includeshelpersphp)
6. [Config — `includes/config.php`](#6-config--includesconfigphp)
7. [Modules — `includes/modules.php`](#7-modules--includesmodulesphp)
8. [Routes — `includes/routes.php`](#8-routes--includesroutesphp)
9. [QR codes — `includes/qrcode.php`](#9-qr-codes--includesqrcodephp)
10. [Constants](#10-constants)
11. [Conventions](#11-conventions)
12. [OpenFrame Lite 2.x additions](#12-openframe-lite-2x-additions)

---

## 1. Architecture

Every request enters `index.php`. Modules never bootstrap the framework themselves.

```
Browser
  → index.php
      → config.php, helpers.php, db.php, modules.php, routes.php
      → language + OTP / landing-page gates
      → header.php (navbar + sidemenu + flash)
      → modules/<slug>/index.php
      → footer.php
```

Inside a module view you can call any function from `config.php`, `helpers.php`, `db.php`, `modules.php` and `routes.php`. The active module metadata is `$GLOBALS['openframe_module']` (and often `$module` if you assign it).

`load_module()` does `require $file` inside a function. Variables you create in the module stay in that file’s scope unless you write to `$GLOBALS`.

---

## 2. Create a new module

### 2.1 Files

```text
modules/<slug>/
├── info.php     return [ ...metadata ]
└── index.php    the screen + its actions
```

`<slug>` may contain only `a-z`, `0-9`, `_` and `-`. That slug is the value of `?module=`.

A folder without `info.php` is ignored.

### 2.2 `info.php` keys

```php
<?php
return [
    'name_en'        => 'Invoices',
    'name_ar'        => 'الفواتير',
    'name'           => 'Invoices',
    'description_en' => 'Create and print invoices.',
    'description_ar' => 'إنشاء وطباعة الفواتير.',
    'description'    => 'Create and print invoices.',
    'version'        => '1.0.0',
    'icon'           => 'bi-receipt',
    'enabled'        => true,
    'order'          => 20,
    'group_en'       => 'Finance',
    'group_ar'       => 'المالية',
    'group'          => 'Finance',
    'menu'           => true,
    'author'         => 'Finance team',
    'permission'     => 'invoices.manage',  // custom — OpenFrame stores it, does not enforce it
];
```

| Key | Type | Default | Meaning |
|---|---|---|---|
| `name` | string | Title-cased folder | Fallback label |
| `name_en` / `name_ar` | string | `name` | Language-specific label |
| `description` / `_en` / `_ar` | string | `''` | Home module text |
| `version` | string | `1.0.0` | Informational |
| `icon` | string | `bi-puzzle` | Bootstrap Icons class |
| `enabled` | bool | `true` | `false` → no route, no menu, HTTP 404 |
| `system` | bool | `false` | System modules cannot be disabled from App Modules |
| `order` | int | `100` | Sort (ascending) |
| `group` / `group_en` / `group_ar` | string | `''` | Navbar dropdown. Empty = ungrouped |
| `menu` | bool | `true` | `false` = routable but hidden from navbar |
| `submenu` | bool | `true` | `false` = hidden from sidemenu |
| `author` | string | — | Informational |
| custom keys | mixed | — | Available as `$module['your_key']` |

Always overwritten by the loader: `slug`, `folder`, `path`, `file`.

### 2.3 `index.php` skeleton

```php
<?php
require_framework();
require_login();
// require_any_level(['superadmin', 'admin']);

$rows = db_rows('SELECT * FROM ' . db_table('invoices') . ' ORDER BY id DESC');
?>
<h1 class="h4 mb-3">
    <i class="bi <?php echo e($GLOBALS['openframe_module']['icon']); ?> me-1"></i>
    <?php echo e($GLOBALS['openframe_module']['name']); ?>
</h1>

<table class="table">
    <?php foreach ($rows as $row): ?>
        <tr><td><?php echo e($row['title']); ?></td></tr>
    <?php endforeach; ?>
</table>
```

### 2.4 Hide from the menu but keep the URL

Used by `login` and `otp`:

```php
'menu'    => false,
'enabled' => true,
```

`index.php?module=otp` still works; the link is not in the navbar.

### 2.5 Disable a module

```php
'enabled' => false,
```

The slug 404s. No need to delete the folder. Admins can also toggle it in
App Modules; the value is written to both `info.php` and `opf_modules`.

### 2.6 Split actions into `actions/`

For anything larger than a demo, keep write handlers in separate files:

```text
modules/notes/
├── info.php
├── index.php
└── actions/
    ├── save.php
    └── delete.php
```

```php
// index.php
$action = input('action');
if ($action !== '' && is_file(__DIR__ . '/actions/' . $action . '.php')) {
    require __DIR__ . '/actions/' . $action . '.php';
    exit;
}
```

See [MODULE-DEVELOPMENT.md](MODULE-DEVELOPMENT.md) for a complete worked example.

---

## 3. Create an action inside a module

There is one file per module. Actions are branches at the top of that file.

### 3.1 Naming

| Kind | How | Example |
|---|---|---|
| Write | POST + hidden `action` | `save`, `delete`, `reset_otp`, `login` |
| Read / navigate | GET query | `?edit=3`, `?page=2`, `?action=logout` |

Use POST for anything that changes data.

### 3.2 Pattern

```php
<?php
require_framework();
require_login();

if (is_post()) {
    csrf_check();
    $action = input('action');

    if ($action === 'save') {
        // validate → insert or update → flash → redirect
    }

    if ($action === 'delete') {
        // delete → flash → redirect
    }
}

// GET: load data for the form / table
$editId  = (int) input('edit');
$editing = $editId > 0 ? db_find('notes', $editId) : null;
$list    = db_rows('SELECT * FROM ' . db_table('notes') . ' ORDER BY id DESC');
```

### 3.3 Save (create or update)

```php
if ($action === 'save') {
    $id    = (int) input('id');
    $title = input('title');

    if ($title === '') {
        flash('danger', 'Title is required.');
        redirect(url('index.php?module=notes'));
    }

    $data = [
        'title'      => $title,
        'updated_at' => now(),
    ];

    if ($id > 0 && db_find('notes', $id)) {
        db_update('notes', $data, 'id = ?', [$id]);
        flash('success', 'Updated.');
    } else {
        $data['created_at'] = now();
        db_insert('notes', $data);
        flash('success', 'Created.');
    }

    redirect(url('index.php?module=notes'));
}
```

Form:

```html
<form method="post">
    <?php echo csrf_field(); ?>
    <input type="hidden" name="action" value="save">
    <input type="hidden" name="id" value="<?php echo $editing ? (int) $editing['id'] : 0; ?>">
    <input class="form-control" name="title"
           value="<?php echo e($editing ? $editing['title'] : ''); ?>" required>
    <button class="btn btn-primary" type="submit">
        <?php echo $editing ? 'Update' : 'Create'; ?>
    </button>
</form>
```

### 3.4 Delete

```php
if ($action === 'delete') {
    $id = (int) input('id');
    db_delete('notes', 'id = ?', [$id]);
    flash('success', 'Deleted.');
    redirect(url('index.php?module=notes'));
}
```

```html
<form method="post" class="d-inline" onsubmit="return confirm('Delete this row?');">
    <?php echo csrf_field(); ?>
    <input type="hidden" name="action" value="delete">
    <input type="hidden" name="id" value="<?php echo (int) $row['id']; ?>">
    <button class="btn btn-sm btn-outline-danger" type="submit">Delete</button>
</form>
```

### 3.5 GET “open editor” action

```php
<a href="<?php echo e(url('index.php?module=notes&edit=' . (int) $row['id'])); ?>">Edit</a>
```

```php
$editId  = (int) input('edit');
$editing = $editId > 0 ? db_find('notes', $editId) : null;
```

### 3.6 GET logout (built-in)

```text
index.php?module=login&action=logout
```

`modules/login/index.php` calls `logout_user()` when `input('action') === 'logout'`.

### 3.7 Rules

- Call `csrf_check()` once per POST, before reading fields.
- Redirect after every successful (and usually every failed) write.
- `flash()` survives the redirect; `header.php` prints it.
- `input()` never returns arrays — use `$_POST['permissions']` if you need a multi-select.
- Integer ids: `(int) input('id')`.

Working references: `modules/users/index.php`, `docs/examples/notes_crud/index.php`.

---

## 4. CRUD — `includes/db.php`

All CRUD helpers apply `DB_PREFIX` (`opf_` by default). Pass `users`, not `opf_users`.

Raw SQL does **not** auto-prefix. Wrap names with `db_table('users')`.

### `db(): PDO`

Shared PDO connection. Opens on first call. `ERRMODE_EXCEPTION`, `FETCH_ASSOC`, native prepares.

```php
$pdo = db();
$pdo->exec('SET time_zone = "+00:00"');
```

### `db_ident($name): string`

Validates `^[A-Za-z_][A-Za-z0-9_]*$` and wraps in backticks. Throws `InvalidArgumentException` otherwise.

```php
db_ident('full_name');   // `full_name`
```

### `db_table($name): string`

```php
db_table('users');   // `opf_users`
```

Use this in every hand-written SQL string.

### `db_row($sql, $params = []): ?array`

One row, or `null`.

```php
$user = db_row(
    'SELECT * FROM ' . db_table('users') . ' WHERE username = ?',
    [$username]
);
```

### `db_rows($sql, $params = []): array`

All rows (empty array if none).

```php
$users = db_rows('SELECT * FROM ' . db_table('users') . ' ORDER BY username');
```

### `db_exec($sql, $params = []): int`

INSERT / UPDATE / DELETE / DDL. Returns affected row count.

```php
db_exec(
    'UPDATE ' . db_table('users') . ' SET full_name = ? WHERE id = ?',
    ['Sara', 3]
);
```

### `db_column($sql, $params = []): mixed`

First column of the first row, or `null`.

```php
$total = (int) db_column('SELECT COUNT(*) FROM ' . db_table('users'));
```

### `db_insert($table, array $data): int`

Inserts `$data` keys as columns. Returns `lastInsertId`. Throws if `$data` is empty.

```php
$id = db_insert('users', [
    'username'      => 'sara',
    'full_name'     => 'Sara',
    'password_hash' => encrypt_password('secret'),
    'level'         => 'user',
    'created_at'    => now(),
    'updated_at'    => now(),
]);
```

### `db_update($table, array $data, $where = '', array $whereParams = []): int`

```php
db_update('users', [
    'full_name'  => 'Sara A.',
    'updated_at' => now(),
], 'id = ?', [$id]);
```

Empty `$where` updates **every row**. Always pass a condition.

### `db_delete($table, $where = '', array $params = []): int`

```php
db_delete('users', 'id = ?', [$id]);
```

Empty `$where` deletes **every row**.

### `db_find($table, $id, $key = 'id'): ?array`

```php
$user = db_find('users', 3);
$city = db_find('cities', 'CAI', 'code');
```

### `db_find_all($table, array $where = []): array`

Every row matching a `column => value` map (ANDed), or all rows when the map is
empty. The table name is logical (the prefix is applied for you).

```php
$all    = db_find_all('users');                        // every user
$admins = db_find_all('users', ['level' => 'admin']);  // WHERE level = 'admin'
```

### `db_table_exists($table): bool`

TRUE when the (prefixed) table exists in the database schema. Use it before
querying an optional table; unlike `db_exists()` it checks the table itself, not
its rows.

```php
if (db_table_exists('module_permissions')) { /* ... */ }
```

### `db_exists($table, $where = '', array $params = []): bool`

TRUE when at least one **row** matches. Note: without a `$where` clause this only
tells you whether the table has rows, not whether the table exists.

```php
if (db_exists('users', 'username = ?', ['sara'])) {
    flash('danger', 'Username already exists.');
}
```

### `db_count($table, $where = '', array $params = []): int`

```php
$total = db_count('users');
$admins = db_count('users', 'level = ?', ['admin']);
```

### `db_transaction(callable $callback): mixed`

Begins a transaction, runs `$callback($pdo)`, commits. Any `Throwable` rolls back and is rethrown. Returns the callback’s return value.

```php
db_transaction(function () use ($order, $lines) {
    $id = db_insert('orders', $order);
    foreach ($lines as $line) {
        $line['order_id'] = $id;
        db_insert('order_lines', $line);
    }
    return $id;
});
```

### `db_paginate($sql, array $params = [], $page = 1, $perPage = 20): array`

`$sql` must **not** include `LIMIT`. Returns:

```php
[
    'rows'     => [ /* rows */ ],
    'total'    => 42,
    'page'     => 2,
    'per_page' => 20,
    'pages'    => 3,
]
```

```php
$page = db_paginate(
    'SELECT * FROM ' . db_table('users') . ' ORDER BY username',
    [],
    (int) input('page', '1'),
    20
);

foreach ($page['rows'] as $row) { /* ... */ }
```

Write the table name with `db_table()` inside `$sql`.

### `db_next_id($table): int`

Reads `information_schema` (or `MAX(id)+1`) so you can preview a record number before insert. Not a reservation — concurrent inserts can skip that number.

---

## 5. Helpers — `includes/helpers.php`

### 5.0 Per-app session namespace

The server may host several OpenFrame applications at once, and they all share
the browser's session cookie. To keep their data apart, nothing is ever stored
in a top-level `$_SESSION` key. Everything lives in a nested array:

```
$_SESSION['openframe_apps'][OPENFRAME_APP_KEY][...]
```

`OPENFRAME_APP_KEY` defaults to the application's URL path (e.g. `/openframe`,
or `root` at the webroot) and can be forced by defining it before
`includes/config.php` is included. Two apps on the same server therefore never
overwrite each other's login, language, flash or CSRF state.

Use these helpers (defined in `includes/config.php`) instead of touching
`$_SESSION` directly:

| Helper | Purpose |
| --- | --- |
| `app_session_get($key, $default)` | Read a value from this app's namespace |
| `app_session_set($key, $value)` | Write a value |
| `app_session_has($key)` | TRUE when the key exists |
| `app_session_forget(...$keys)` | Remove one or more keys |
| `app_session_all()` | Copy of this app's whole namespace |
| `app_session_flush()` | Remove ALL of this app's keys (other apps unaffected) |

```php
app_session_set('cart', []);
$count = app_session_get('cart_count', 0);
```

An automatic one-time migration moves legacy flat keys (`user_id`, `lang`,
`flash`, ...) into the namespace, so sessions survive the upgrade.

### 5.1 Request and flow

#### `redirect($url): void`

Sends `Location` if headers are still open; otherwise a meta refresh. Always `exit`s.

```php
redirect(url('index.php?module=home'));
```

#### `input($key, $default = ''): string`

POST wins over GET. Arrays are ignored (returns `$default`). Value is cast to string and trimmed.

```php
$title = input('title');
$page  = (int) input('page', '1');
```

Multi-select: read `$_POST['permissions']` directly.

#### `is_post(): bool`

```php
if (is_post()) {
    csrf_check();
}
```

#### `is_ajax(): bool` / `wants_json(): bool`

True when `X-Requested-With: XMLHttpRequest` or `Accept` contains `application/json`.

#### `json_response($data, $status = 200): void`

JSON-encodes `$data` (`JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES`) and exits.

```php
json_response(['ok' => true, 'id' => $id]);
```

#### `abort($code = 404, $message = ''): void`

HTTP error page. If the layout already started, prints a Bootstrap alert inside it.

```php
abort(403, 'You are not allowed to view this page.');
```

Known titles: 400, 401, 403, 404, 405, 500.

#### `now(): string`

`date('Y-m-d H:i:s')` for DATETIME columns.

#### `str_limit($value, $limit = 80, $end = '…'): string`

UTF-8 aware when `mbstring` is loaded.

```php
echo e(str_limit($row['body'], 60));
```

#### `require_framework(): void`

If the script URL is `.../modules/<slug>/index.php`, redirect to the app root (except the login module). Call it as the first line of every module `index.php`.

#### `js_json($data): string`

JSON encoded for embedding inside a `<script>` block. Hex-escapes quotes, tags, ampersands and apostrophes, so it is XSS-safe. Never use `e(json_encode(...))` inside a script.

```html
<script>const fields = <?php echo js_json($fields); ?>;</script>
```

#### `of_guid(): string`

Random RFC 4122 v4 GUID, e.g. `6f1c2b3a-9d4e-4f5a-8b7c-1d2e3f4a5b6c`.

#### `of_department_code($name): string`

Derives a 3-letter department code from an English name (`Finance` → `FIN`).

### 5.2 CSRF and flash

#### `csrf_token(): string`

32-byte hex token stored in the app's session namespace (`app_session_get('csrf_token')`).

#### `csrf_field(): string`

```html
<form method="post">
    <?php echo csrf_field(); ?>
```

#### `csrf_check(): void`

Compares `$_POST['csrf_token']` with `hash_equals`. On failure: `abort(403, ...)`.

#### `flash($type, $message): void`

`$type`: `success`, `danger`, `warning`, `info`. Queued until the next layout render.

```php
flash('success', lang('msg.created', 'Created.'));
redirect(url('index.php?module=notes'));
```

#### `flash_render(): string`

Renders dismissible Bootstrap alerts and clears the queue. `header.php` calls this; you normally do not.

### 5.3 Language

#### `get_available_languages(): array`

Basenames of `lang/*.php`, sorted (`['ar', 'en']`).

#### `load_lang(): array`

Resolves `?lang=` → session → `en`. Caches for the request. Invalid codes fall back to `en`.

#### `lang($key, $default = '', array $params = array()): string`

```php
echo lang('common.save', 'Save');
echo lang('appmodules.modules_synced', '{count} module(s) synced.', array('{count}' => 8));
```

If the key is missing, returns `$default`, or the key itself when `$default` is `''`.
`$params` are replaced with `strtr()` (placeholders such as `{count}`).

#### `html_lang(): string` / `is_rtl(): bool` / `html_dir(): string`

The current interface language, whether it is right-to-left, and `rtl`/`ltr`
for the `dir` attribute.

```php
<html lang="<?php echo e(html_lang()); ?>" dir="<?php echo e(html_dir()); ?>">
<?php if (is_rtl()): ?> ... <?php endif; ?>
```

### 5.4 Authentication

#### `current_user(): ?array`

Loads `SELECT * FROM opf_users WHERE id = ?` from the session (`app_session_get('user_id')`). Cached. `null` when not logged in.

#### `require_login(): void`

If there is no user, redirect to `app_session_get('landing_page')` (default `login`). Does not redirect when already on the login module file.

#### `require_level($level): void`

Calls `require_login()`, then `abort(403)` unless `$user['level'] === $level`.

```php
require_level('superadmin');
```

#### `require_any_level(array $levels): void`

```php
require_any_level(['superadmin', 'admin']);
```

#### `logout_user(): void`

Unsets `user_id`, `user_level`, `user_name`, and OTP session keys; regenerates the session id; redirects to the landing module.

#### `module_user_can_view($slug): bool` / `module_user_can_edit($slug): bool`

Resolve access to one module, in order: explicit `opf_module_permissions` row →
permission profiles → level defaults. Used by the menus, routes and pages.

#### `user_profile_grants($user): array` / `user_department_ids($user): array`

The merged profile grants for a user (`['permissions' => [...], 'modules' => [...]]`)
and the ids of their departments. Cached per request.

### 5.5 TOTP

Used by `modules/otp` and the gate in `index.php`. Only **superadmin** and **admin** must complete OTP. Regular users skip it.

#### `otp_generate_secret($length = 16): string`

Random base32 (`A–Z2–7`) secret.

#### `otp_base32_decode($secret): string`

Binary HMAC key.

#### `otp_generate_code($secret, $time = null): string`

6-digit TOTP, SHA-1, 30-second steps. `$time` is a counter (`floor(unix / 30)`), not a unix timestamp, when passed explicitly.

#### `otp_verify($secret, $code, $window = 1): bool`

Accepts the current step ± `$window` (default ±30 seconds).

#### `otp_provisioning_uri($secret, $username, $issuer = 'OpenFrame'): string`

```text
otpauth://totp/Issuer:user?secret=...&issuer=Issuer
```

#### `otp_is_privileged($user): bool`

`true` when `$user['level']` is `superadmin` or `admin`.

#### `otp_required_for($user): bool`

`true` when the account has OTP enabled, or when it is privileged
(`superadmin`/`admin`) and `OPENFRAME_OTP_POLICY` is `admins_required`
(the default policy is `optional`).

#### `otp_finish_login(array $user): void`

Regenerates session id, sets `user_id`, `user_level`, `user_name`, `otp_verified = 1`, clears pending OTP keys.

#### `otp_qr_html($data, $modulePx = 6): string`

Loads `qrcode.php` if needed and returns an HTML table QR (quiet zone included). Empty string if the encoder is missing.

### 5.6 Password storage

New passwords are stored with `password_hash()` (one-way). Older installations
may still contain reversible AES-256-CBC values; they are accepted once and
upgraded automatically at the next successful login.

#### `password_store($plain): string`

Returns a `password_hash()` value using PHP's default algorithm.

#### `password_check($plain, $stored): bool`

Verifies a password against a modern hash or a legacy AES value.

#### `password_needs_upgrade($stored): bool`

TRUE when `$stored` is a legacy value that should be re-saved with
`password_store()` after a successful check.

#### `encrypt_password($plain): string` / `decrypt_password($encrypted): string|false`

Legacy AES-256-CBC helpers, kept only for old values. `ENCRYPTION_KEY` now
lives in `includes/config.local.php` and can be removed once every account has
logged in once.

### 5.7 `load_modules(): array`

Alias of `get_modules()`.

---

## 6. Config — `includes/config.php`

### `config($key = null, $default = null): mixed`

```php
config();                 // all settings
config('appname');        // 'OpenFrame'
config('theme', 'light'); // default if missing
```

Stored in the session namespace under the `openframe` key. `apppath`, `appurl` and `applogo` are refreshed every request.

### `set_config($key, $value): void`

Persists for the rest of the session. To change a value for everyone, edit `config.php`.

### `e($value): string`

`htmlspecialchars(..., ENT_QUOTES, 'UTF-8')`. Use at print time:

```php
echo e($row['full_name']);
```

### `url($path = ''): string`

Builds a path under the app base. Strips a leading `index.php?` so links look like `/?module=home`.

```php
url('');                              // /openframe/
url('assets/css/bootstrap.min.css');  // /openframe/assets/css/bootstrap.min.css
url('index.php?module=users&edit=3'); // /openframe/?module=users&edit=3
```

Do not prepend a slash yourself.

---

## 7. Modules — `includes/modules.php`

### `get_modules(): array`

`slug => metadata`, sorted by `order` then `name`. Cached for the request. Resolves `name` / `description` / `group` from `*_ar` or `*_en` using `app_session_get('lang')`.

### `get_module($slug): ?array`

One module or `null`.

### `enabled_modules(): array`

Subset with `enabled` truthy. Used by the router and menus.

### `get_modules_by_group(): array`

```php
[
    'ungrouped' => [ 'home' => [...], ... ],
    'groups'    => [
        'System Configuration' => [ 'users' => [...], 'profile' => [...] ],
    ],
]
```

“System Configuration” / “إعدادات النظام” is sorted first. Navbar and sidemenu consume this.

Modules with `'menu' => false` are still in this list; the navbar skips them with `if ($module['menu'] === false) continue;`.

### `sync_modules_to_db($force = false): int`

Scans `modules/` and upserts each module into `opf_modules`. New modules are inserted; existing rows are only refreshed when `$force` is true. The `enabled` flag is always preserved. Called by the App Modules refresh button.

### `module_set_flags($slug, array $flags): bool`

Writes `enabled` and/or `system` to **both** `modules/<slug>/info.php` and `opf_modules`.

```php
module_set_flags('notes', ['enabled' => false]);
```

### `module_set_info_values($slug, array $values): bool`

Writes arbitrary string/boolean values into `info.php` (used by the App Modules editor).

```php
module_set_info_values('notes', ['name_en' => 'My notes', 'menu' => false]);
```

### Group visibility helpers

| Function | Purpose |
|---|---|
| `get_groups_config()` | Contents of `includes/groups.php`. |
| `find_group_config($name)` | One group by key, English or Arabic name. |
| `is_group_visible_in_menu($name)` | Navbar visibility flag. |
| `is_group_visible_in_submenu($name)` | Sidemenu visibility flag. |

Regenerate `includes/groups.php` with `cron_generate_groups_file()` in `cron.php` (or App Modules → Refresh).

---

## 8. Routes — `includes/routes.php`

### `get_routes(): array`

`slug => absolute path to index.php` for enabled modules only.

### `current_module(): string`

- No `?module=` → `home` if enabled, else the first enabled slug.
- Valid slug → that slug.
- Unknown or disabled → `''` (then `load_module()` prints 404).

The query value is stripped to `[a-z0-9_-]`.

### `load_module(): void`

Requires the view, setting `$GLOBALS['openframe_module']`. Missing file or empty slug → HTTP 404 alert inside the layout.

---

## 9. QR codes — `includes/qrcode.php`

Offline encoder (byte mode, ECC M, versions 1–16). No GD, no Composer, no network.

### Public API

```php
$matrix = qrcode_matrix('otpauth://totp/...');          // [row][col] => 0|1
echo qrcode_svg($text, 6, 4);                           // <svg>…
echo qrcode_html($text, 6, 4);                          // <table class="otp-qr">…
```

Prefer `otp_qr_html($uri)` from helpers in application code.

### Internal helpers (not for modules)

`qr_blank`, `qr_append_bits`, `qr_ecc_per_block`, `qr_num_ecc_blocks`, `qr_num_raw_data_modules`, `qr_num_data_codewords`, `qr_ccbits`, `qr_encode_payload`, `qr_rs_multiply`, `qr_rs_divisor`, `qr_rs_remainder`, `qr_add_ecc_and_interleave`, `qr_alignment_positions`, `qr_set_function`, `qr_draw_finder`, `qr_draw_alignment`, `qr_format_bits`, `qr_draw_format_bits`, `qr_draw_version`, `qr_draw_function_patterns`, `qr_draw_codewords`, `qr_mask_bit`, `qr_apply_mask`, `qr_penalty_score`.

---

## 10. Constants

| Constant | Source | Meaning |
|---|---|---|
| `OPENFRAME` | `index.php` | Framework booted (guards layout files). |
| `OPENFRAME_PATH` | `config.php` | Absolute filesystem root. |
| `OPENFRAME_URL` | `config.php` | Base URL, no trailing slash (`''` at domain root). |
| `APP_NAME` | `config.php` | Default `OpenFrame Lite`. |
| `APP_VERSION` | `config.php` | Default `2.1.1`. |
| `APP_LOGO_PATH` | `config.php` | Logo URL. |
| `APP_LOGO_MAX_WIDTH` / `_HEIGHT` | `config.php` | Navbar logo box. |
| `DB_HOST` `DB_PORT` `DB_NAME` `DB_USER` `DB_PASS` `DB_CHARSET` | `config.php` | PDO DSN. |
| `DB_PREFIX` | `config.php` | Default `opf_`. |
| `ENCRYPTION_KEY` | `config.php` | AES key material for `encrypt_password()`. |
| `OPENFRAME_OTP_POLICY` | `config.php` | `optional` (default) or `admins_required`. |
| `OPENFRAME_DEFAULT_LANG` | `config.php` | Default interface language (`ar`). |

Session extras (not constants): `landing_page` (default `login`), `module_selector`, `devtool_disabled`, `lang`.

---

## 11. Conventions

1. **Escape on the way out:** `echo e($value);`
2. **CSRF on every write:** `csrf_field()` in the form, `csrf_check()` in the POST branch.
3. **Prefix in CRUD, not in your argument:** `db_insert('users', $data)` → table `opf_users`.
4. **Prefix in raw SQL yourself:** `'SELECT * FROM ' . db_table('users')`.
5. **Redirect after POST.**
6. **`require_framework()`** at the top of every module `index.php`.
7. **Roles:** `require_login()` / `require_level()` / `require_any_level()`.
8. **OTP** is only for admin and superadmin. Superadmin resets secrets from the Users module.

Built-in table `opf_users` columns: `id`, `username`, `full_name`, `password_hash`, `level`, `permissions`, `otp_secret`, `otp_enabled`, `created_at`, `updated_at`.

## 12. OpenFrame Lite 2.x additions

Functions added with the permissions, departments, export/import and module
administration features.

### 12.1 Engine helpers (`includes/engine.php`)

| Function | Purpose |
|---|---|
| `of_engine_ensure()` | Install/upgrade the engine tables (idempotent). |
| `of_db_column_exists($table, $column)` | TRUE when a column exists on a logical table. |
| `of_db_add_column($table, $column, $definition)` | Add a column when missing. |
| `of_departments_schema_ensure()` | Upgrade the departments table. |

### 12.2 Events (`includes/events.php`)

`business_on($event, callable $listener)` registers an in-process listener and
`business_event($event, array $context = [])` fires it synchronously:

```php
business_on('business.record.created', function ($context) {
    // $context['record_id'], $context['record'], ...
});

business_event('business.record.created', ['record_id' => $id, 'record' => $data]);
```

### 12.3 Export & import

Self-contained, offline exporters/importers - no Composer packages. Require the files where
you need them:

```php
require_once OPENFRAME_PATH . '/includes/export.php';
require_once OPENFRAME_PATH . '/includes/import.php';
```

#### `of_export_formats(): array` / `of_export_meta($format): array`

Supported formats (`csv`, `xlsx`, `docx`, `pdf`) and their metadata (extension, MIME type).

#### `of_export_send($format, $basename, array $columns, array $rows, $title = 'Data'): void`

Sends a download and stops. `$columns` maps `db_column => label`.

```php
$rows = db_rows('SELECT * FROM ' . db_table('countries'));
of_export_send('xlsx', 'countries', ['id' => 'ID', 'name_en' => 'Name'], $rows, 'Countries');
```

#### `of_export_build($format, $columns, $rows, $title): string`

Same formats, returned as a string instead of being sent.

#### `of_import_formats(): array`

Supported import formats.

#### `of_import_read($path, $ext = null): array`

Rows of a CSV, XLSX or DOCX file (array of arrays; the first row is usually the header).
XLSX understands shared strings, inline strings and date cells; DOCX reads the first table
(or paragraphs when there is no table).

#### `of_import_map(array $rows, array $columns): array`

Maps the header row onto allowed columns (matched case-insensitively by column name *or*
label). Returns `records`, `mapped`, `ignored` and `skipped`.

#### `of_import_coerce($value, $columnType): mixed`

Converts a string to int/float/date/datetime/bool/null for a database column type
(e.g. `int(11)`, `date`, `tinyint(1)`).

> PDF export uses the PDF standard fonts (single byte), so non-Latin text appears as `?`.
> Use XLSX, DOCX or CSV for Arabic.

### 12.4 Notifications (`includes/notifications.php`)

| Function | Purpose |
|---|---|
| `notify_user($userId, $type, $title, $message, $data = [])` | Queue an in-app notification. |
| `notify_inbox($userId, $limit = 20)` | Latest notifications for a user. |
| `notify_unread_count($userId)` | Unread notifications. |
| `notify_mark_read($id, $userId)` / `notify_mark_all_read($userId)` | Mark as read. |
| `notify_process_queue($limit = 100)` | Deliver queued notifications (cron). |
