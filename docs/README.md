# OpenFrame Lite documentation

| File | Audience | Contents |
|---|---|---|
| [../README.md](../README.md) | Everyone | Overview: install, structure, modules, actions, function index |
| [../INSTALL.md](../INSTALL.md) | Administrators | Installing OpenFrame Lite manually or from a package |
| [USER-MANUAL.md](USER-MANUAL.md) | Users & admins | Every bundled module explained (users, countries, cities, App Modules, Permissions, Departments, Settings, Export, Landing) |
| [MODULE-DEVELOPMENT.md](MODULE-DEVELOPMENT.md) | Developers | Step-by-step: build a module, add tables, actions, CRUD, permissions, bilingual labels, examples |
| [DEVELOPER.md](DEVELOPER.md) | Developers | Full function reference (CRUD, helpers, routing, OTP, QR, export/import, permissions) |
| [OpenFrame-User-Guide.md](OpenFrame-User-Guide.md) | Beginners | Long tutorial walkthrough (install, first module, CRUD, exports) |
| [examples/notes](examples/notes) | Developers | Copy this folder into `modules/` for a working CRUD screen |
| [../CHANGELOG.md](../CHANGELOG.md) | Everyone | Version history and notable changes |

## Start here

1. Install: copy the files into your web root, import `schema.sql`, set the
   database credentials in `includes/config.local.php` (or
   `includes/config.php`). See [INSTALL.md](../INSTALL.md).
2. Sign in with an account in `opf_users` (default: `superadmin` / `password`).
3. Read the [User Manual](USER-MANUAL.md) to learn the screens.
4. Build your first module with [MODULE-DEVELOPMENT.md](MODULE-DEVELOPMENT.md):
   folder + `info.php` + `index.php`.
5. Look up any function in [DEVELOPER.md](DEVELOPER.md).
