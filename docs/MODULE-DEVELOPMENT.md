# OpenFrame Lite — Module Development Guide

This guide takes you from an empty folder to a finished module with a database
table, forms, validation, permissions and bilingual labels. Every step has a
complete, copy-pasteable example.

- [1. How modules work](#1-how-modules-work)
- [2. Your first module (Hello)](#2-your-first-module-hello)
- [3. `info.php` reference](#3-infophp-reference)
- [4. Adding a database table](#4-adding-a-database-table)
- [5. Handling actions](#5-handling-actions)
- [6. Building a full CRUD module](#6-building-a-full-crud-module)
- [7. Permissions and roles](#7-permissions-and-roles)
- [8. Bilingual labels](#8-bilingual-labels)
- [9. Managing modules at runtime](#9-managing-modules-at-runtime)
- [10. Common errors](#10-common-errors)
- [11. Checklist before shipping](#11-checklist-before-shipping)

---

## 1. How modules work

A module is **one folder** inside `modules/`. The folder name is the URL slug.

```text
modules/
└── hello/
    ├── info.php     ← metadata (required)
    └── index.php    ← the page (required)
```

When a request arrives:

1. `includes/modules.php` scans `modules/` and reads every `info.php`.
2. `includes/routes.php` builds a route for each enabled module.
3. `index.php?module=hello` runs `modules/hello/index.php` between the header
   (navbar + sidemenu) and the footer.

There is no registration file and no cache to clear: create the folder and it
appears on the next request.

> **Slug rules:** lowercase letters, digits, `_` and `-` only.

---

## 2. Your first module (Hello)

### Step 1 — Create the folder

```text
modules/hello/
```

### Step 2 — Create `info.php`

```php
<?php
return [
    'name_en'        => 'Hello',
    'name_ar'        => 'مرحبا',
    'description_en' => 'My first module.',
    'description_ar' => 'وحدتي الأولى.',
    'version'        => '1.0.0',
    'icon'           => 'bi-emoji-smile',
    'enabled'        => true,
    'order'          => 10,
];
```

### Step 3 — Create `index.php`

```php
<?php
require_framework();
?>
<h1 class="h3">Hello, OpenFrame Lite!</h1>
<p class="text-muted">Rendered at <?php echo e(date('H:i:s')); ?>.</p>
```

### Step 4 — Open it

```text
http://localhost/openframe/?module=hello
```

The module is now in the navbar and the sidemenu automatically.

> `require_framework()` blocks direct access to
> `modules/hello/index.php` and sends the visitor back to the front
> controller.

---

## 3. `info.php` reference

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
    'system'         => false,
    'order'          => 20,
    'group_en'       => 'Finance',
    'group_ar'       => 'المالية',
    'group'          => 'Finance',
    'menu'           => true,
    'submenu'        => true,
    'author'         => 'Finance team',
];
```

| Key | Type | Default | Meaning |
|---|---|---|---|
| `name` | string | Title-cased folder | Fallback label |
| `name_en` / `name_ar` | string | `name` | Language-specific label |
| `description` / `_en` / `_ar` | string | `''` | Shown on the Home module |
| `version` | string | `1.0.0` | Informational |
| `icon` | string | `bi-puzzle` | Bootstrap Icons class |
| `enabled` | bool | `true` | `false` → no route, no menu, HTTP 404 |
| `system` | bool | `false` | System modules cannot be disabled from App Modules |
| `order` | int | `100` | Ascending sort |
| `group` / `group_en` / `group_ar` | string | `''` | Navbar dropdown. Empty = ungrouped |
| `menu` | bool | `true` | `false` = routable but hidden from navbar |
| `submenu` | bool | `true` | `false` = hidden from sidemenu |
| `author` | string | — | Informational |
| custom keys | mixed | — | Available as `$module['your_key']` |

Always overwritten by the loader: `slug`, `folder`, `path`, `file`.

> `info.php` is also **written** by App Modules when you toggle a module or
> edit its settings, so keep it valid PHP with a plain `return [...]` array.

---

## 4. Adding a database table

Tables use the configured prefix (`opf_` by default). The CRUD helpers add it
for you; in raw SQL wrap the name with `db_table()`.

### Option A — Ship a `schema.sql` (recommended for real installations)

```sql
CREATE TABLE IF NOT EXISTS `opf_invoices` (
  `id`         INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `title`      VARCHAR(120) NOT NULL,
  `amount`     DECIMAL(12,2) NOT NULL DEFAULT 0,
  `created_at` DATETIME NULL,
  `updated_at` DATETIME NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
```

Import it once, then use the helpers:

```php
db_insert('invoices', ['title' => 'First', 'amount' => 10, 'created_at' => now()]);
$invoices = db_rows('SELECT * FROM ' . db_table('invoices') . ' ORDER BY id DESC');
```

### Option B — Create the table on first use

Good for demos and small modules that must work by simply copying the folder:

```php
db_exec(
    'CREATE TABLE IF NOT EXISTS ' . db_table('notes') . ' (
        id INT UNSIGNED NOT NULL AUTO_INCREMENT,
        title VARCHAR(120) NOT NULL,
        body TEXT NULL,
        created_at DATETIME NULL,
        updated_at DATETIME NULL,
        PRIMARY KEY (id)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci'
);
```

### CRUD helpers

| Function | Example |
|---|---|
| `db_insert('notes', $data)` | Returns the new id |
| `db_update('notes', $data, 'id = ?', [$id])` | Returns affected rows |
| `db_delete('notes', 'id = ?', [$id])` | Returns deleted rows |
| `db_find('notes', $id)` | One row by primary key, or `null` |
| `db_find_all('notes', ['status' => 'open'])` | Every matching row |
| `db_exists('notes', 'title = ?', [$title])` | `true` when a row matches |
| `db_count('notes')` | Row count |
| `db_paginate($sql, [], $page, 10)` | `rows`, `total`, `page`, `per_page`, `pages` |
| `db_table_exists('notes')` | `true` when the table exists |
| `db_transaction($callback)` | Commit or roll back as one unit |

Full reference: [DEVELOPER.md §4](DEVELOPER.md#4-crud--includesdbphp).

---

## 5. Handling actions

A module can handle everything in `index.php`, or (recommended once it grows)
split write actions into an `actions/` folder:

```text
modules/notes/
├── info.php
├── index.php
└── actions/
    ├── save.php
    └── delete.php
```

`index.php` dispatches to the matching file:

```php
$action = input('action');
if ($action !== '' && is_file(__DIR__ . '/actions/' . $action . '.php')) {
    require __DIR__ . '/actions/' . $action . '.php';
    exit;
}
```

The form sends the action name in a hidden field:

```html
<input type="hidden" name="action" value="save">
```

### Rules

1. Every write action starts with `csrf_check();`.
2. Validate before writing; on error `flash('danger', '…')` and redirect back.
3. Redirect after every write (Post/Redirect/Get).
4. `input()` returns a trimmed string — cast ids with `(int)`.
5. Use `$_POST['name']` when you need an array (multi-select, checkbox group).

---

## 6. Building a full CRUD module

This is the complete `notes` module. Copy it as-is and rename things.

### 6.1 `modules/notes/info.php`

```php
<?php
return [
    'name_en'        => 'Notes',
    'name_ar'        => 'الملاحظات',
    'description_en' => 'Simple notes with create, edit, delete and pagination.',
    'description_ar' => 'ملاحظات بسيطة مع إنشاء وتعديل وحذف وتقسيم الصفحات.',
    'version'        => '1.0.0',
    'icon'           => 'bi-journal-text',
    'enabled'        => true,
    'order'          => 90,
    'group_en'       => 'System Configuration',
    'group_ar'       => 'إعدادات النظام',
    'menu'           => true,
    'submenu'        => true,
];
```

### 6.2 `modules/notes/index.php`

```php
<?php
/**
 * Notes module: list + form. Write actions live in actions/.
 */
require_framework();
require_login();

// Self-install: create the table on first visit.
db_exec(
    'CREATE TABLE IF NOT EXISTS ' . db_table('notes') . ' (
        id INT UNSIGNED NOT NULL AUTO_INCREMENT,
        title VARCHAR(120) NOT NULL,
        body TEXT NULL,
        created_at DATETIME NULL,
        updated_at DATETIME NULL,
        PRIMARY KEY (id)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci'
);

// Dispatch write actions.
$action = input('action');
if ($action !== '' && is_file(__DIR__ . '/actions/' . $action . '.php')) {
    require __DIR__ . '/actions/' . $action . '.php';
    exit;
}

// Read.
$editId  = (int) input('edit');
$editing = $editId > 0 ? db_find('notes', $editId) : null;
$page    = db_paginate(
    'SELECT * FROM ' . db_table('notes') . ' ORDER BY id DESC',
    [],
    (int) input('page', 1),
    10
);
$notes = $page['rows'];
?>
<h1 class="h4 mb-3"><i class="bi bi-journal-text me-1"></i>Notes</h1>

<div class="row g-4">
    <div class="col-lg-4">
        <div class="card shadow-sm">
            <div class="card-body">
                <h2 class="h6 card-title"><?php echo $editing ? 'Edit note' : 'New note'; ?></h2>
                <form method="post">
                    <?php echo csrf_field(); ?>
                    <input type="hidden" name="action" value="save">
                    <input type="hidden" name="id" value="<?php echo $editing ? (int) $editing['id'] : 0; ?>">
                    <div class="mb-3">
                        <label class="form-label" for="title">Title</label>
                        <input class="form-control" id="title" name="title" required
                               value="<?php echo e($editing ? $editing['title'] : ''); ?>">
                    </div>
                    <div class="mb-3">
                        <label class="form-label" for="body">Body</label>
                        <textarea class="form-control" id="body" name="body" rows="4"><?php echo e($editing ? $editing['body'] : ''); ?></textarea>
                    </div>
                    <button class="btn btn-primary" type="submit">
                        <i class="bi bi-save me-1"></i><?php echo $editing ? 'Update' : 'Create'; ?>
                    </button>
                    <?php if ($editing): ?>
                        <a class="btn btn-outline-secondary" href="<?php echo e(url('index.php?module=notes')); ?>">Cancel</a>
                    <?php endif; ?>
                </form>
            </div>
        </div>
    </div>

    <div class="col-lg-8">
        <div class="card shadow-sm">
            <div class="table-responsive">
                <table class="table table-striped align-middle mb-0">
                    <thead>
                        <tr><th>#</th><th>Title</th><th>Body</th><th>Created</th><th></th></tr>
                    </thead>
                    <tbody>
                        <?php if (!$notes): ?>
                            <tr><td colspan="5" class="text-center text-muted py-4">No notes yet.</td></tr>
                        <?php endif; ?>
                        <?php foreach ($notes as $note): ?>
                            <tr>
                                <td><?php echo (int) $note['id']; ?></td>
                                <td><?php echo e($note['title']); ?></td>
                                <td class="small text-muted"><?php echo e(str_limit($note['body'], 60)); ?></td>
                                <td class="small"><?php echo e($note['created_at']); ?></td>
                                <td class="text-nowrap">
                                    <a class="btn btn-sm btn-outline-secondary"
                                       href="<?php echo e(url('index.php?module=notes&edit=' . (int) $note['id'])); ?>">
                                        <i class="bi bi-pencil"></i>
                                    </a>
                                    <form method="post" class="d-inline"
                                          onsubmit="return confirm('Delete this note?');">
                                        <?php echo csrf_field(); ?>
                                        <input type="hidden" name="action" value="delete">
                                        <input type="hidden" name="id" value="<?php echo (int) $note['id']; ?>">
                                        <button class="btn btn-sm btn-outline-danger" type="submit">
                                            <i class="bi bi-trash"></i>
                                        </button>
                                    </form>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <?php if ($page['pages'] > 1): ?>
                <div class="card-footer d-flex justify-content-between align-items-center">
                    <span class="small text-muted">
                        Page <?php echo (int) $page['page']; ?> of <?php echo (int) $page['pages']; ?>
                        (<?php echo (int) $page['total']; ?> notes)
                    </span>
                    <span>
                        <?php for ($i = 1; $i <= $page['pages']; $i++): ?>
                            <a class="btn btn-sm <?php echo $i === $page['page'] ? 'btn-primary' : 'btn-outline-secondary'; ?>"
                               href="<?php echo e(url('index.php?module=notes&page=' . $i)); ?>"><?php echo $i; ?></a>
                        <?php endfor; ?>
                    </span>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>
```

### 6.3 `modules/notes/actions/save.php`

```php
<?php
csrf_check();

$id    = (int) input('id');
$title = input('title');
$body  = input('body');

if ($title === '') {
    flash('danger', 'Title is required.');
    redirect(url('index.php?module=notes'));
}

$data = ['title' => $title, 'body' => $body, 'updated_at' => now()];

if ($id > 0 && db_find('notes', $id)) {
    db_update('notes', $data, 'id = ?', [$id]);
    flash('success', 'Note updated.');
} else {
    $data['created_at'] = now();
    db_insert('notes', $data);
    flash('success', 'Note created.');
}

redirect(url('index.php?module=notes'));
```

### 6.4 `modules/notes/actions/delete.php`

```php
<?php
csrf_check();

$id = (int) input('id');
$deleted = db_delete('notes', 'id = ?', [$id]);

flash($deleted ? 'success' : 'warning', $deleted ? 'Note deleted.' : 'Note not found.');
redirect(url('index.php?module=notes'));
```

### 6.5 What you learned

- `require_framework()` + `require_login()` at the top.
- Table creation is idempotent (`CREATE TABLE IF NOT EXISTS`).
- `actions/` keeps write logic in small files.
- `csrf_field()` in the form, `csrf_check()` in the action.
- `flash()` + `redirect()` after every write.
- `e()` around every printed value.
- `db_paginate()` gives you the page window for free.

A ready-to-copy version ships in [examples/notes](examples/notes).

---

## 7. Permissions and roles

### 7.1 Account levels

```php
require_login();                              // any signed-in user
require_any_level(['superadmin', 'admin']);    // 403 for regular users
require_level('superadmin');                  // exact level only
```

### 7.2 Per-module permissions

`App Modules → Permissions` stores one row per user and module in
`opf_module_permissions` (`can_view`, `can_edit`). The framework already
enforces `can_view` when routing and in the menus. Inside a module you can
branch on the edit permission:

```php
<?php if (module_user_can_edit('notes')): ?>
    <a class="btn btn-primary" href="...">New note</a>
<?php endif; ?>
```

On the action side:

```php
if (!module_user_can_edit('notes')) {
    abort(403, 'You do not have permission to edit notes.');
}
```

### 7.3 Permission profiles

`Permissions` module profiles bundle module permissions and can be assigned to
users or departments. Check a fine-grained permission with:

```php
if (!of_user_can('notes.approve')) {
    abort(403);
}
```

Superadmin always passes; other users get the key from their `permissions` CSV
column or from an assigned profile.

---

## 8. Bilingual labels

Two translations files: `lang/en.php` and `lang/ar.php`.

```php
// lang/en.php
return [
    'notes.title' => 'Notes',
    'notes.saved' => 'Note saved.',
];

// lang/ar.php
return [
    'notes.title' => 'الملاحظات',
    'notes.saved' => 'تم حفظ الملاحظة.',
];
```

Use them with a fallback:

```php
<h1><?php echo e(lang('notes.title', 'Notes')); ?></h1>
```

Placeholders are supported:

```php
lang('notes.count', '{count} note(s)', ['{count}' => 5]);
```

In `info.php` provide both `name_en` and `name_ar` (and `group_en` /
`group_ar`) so the menus switch language too.

---

## 9. Managing modules at runtime

`App Modules` (`?module=appmodules`) is the administration screen:

| Control | What it does |
|---|---|
| **Refresh from filesystem** | Runs `sync_modules_to_db()` + regenerates `includes/groups.php` |
| **Enabled / Disabled** | Writes `enabled` to `info.php` and `opf_modules` |
| **Edit** | Changes name, group, visibility, icon, order and the `system` flag in both `info.php` and `opf_modules` |
| **Permissions** | Matrix of `can_view` / `can_edit` per user |

Every module's `info.php` carries an explicit `'system' => true|false` line.
System modules cannot be disabled; marking a module as system also enables it.

Programmatically:

```php
module_set_flags('notes', ['enabled' => false]);        // info.php + DB
module_set_info_values('notes', ['name_en' => 'My notes']); // info.php only
sync_modules_to_db(true);                              // rescan folders
```

> Modules with `'system' => true` cannot be disabled from the UI.

---

## 10. Common errors

| Symptom | Cause | Fix |
|---|---|---|
| 404 "Module not found" | Folder missing `info.php`, slug mismatch, or `enabled => false` | Check the folder name and `info.php` |
| Blank page | PHP error hidden | Check the server log / enable `display_errors` |
| "Direct access is not allowed" | Opened `modules/x/index.php` directly | Use `?module=x` |
| `Undefined variable` | A variable from `header.php` is not visible inside the module | Module views run inside `load_module()`; define what you need locally |
| Form does nothing | Missing hidden `action` field or missing dispatch block | Add both |
| "Invalid or expired form token" | Missing `csrf_field()` or stale page | Reload the form |
| Module missing from menu | `menu => false` or `submenu => false` | Set them to `true` |
| Arabic still English | Missing `name_ar` / `group_ar` | Add the Arabic values |

---

## 11. Checklist before shipping

- [ ] `require_framework()` at the top of `index.php`.
- [ ] `require_login()` or a level guard.
- [ ] `csrf_field()` in every form, `csrf_check()` in every action.
- [ ] Every printed value wrapped in `e()`.
- [ ] SQL values passed as placeholders; identifiers via `db_table()` / `db_ident()`.
- [ ] Redirect after every POST.
- [ ] Validation errors shown with `flash('danger', …)`.
- [ ] `info.php` has `name_en`, `name_ar`, `group_en`, `group_ar`, `enabled`.
- [ ] Test the module in both English and Arabic.
- [ ] Test with a regular user account (permissions).
