# OpenFrame Lite — User Manual

OpenFrame Lite is a small, module-driven PHP framework. This manual explains
how to use every screen that ships with it.

- [1. Getting started](#1-getting-started)
- [2. The interface](#2-the-interface)
- [3. Roles and access](#3-roles-and-access)
- [4. Home](#4-home)
- [5. Profile](#5-profile)
- [6. Users](#6-users)
- [7. Countries](#7-countries)
- [8. Cities](#8-cities)
- [9. App Modules](#9-app-modules)
- [10. Permissions](#10-permissions)
- [11. Departments](#11-departments)
- [12. System Settings](#12-system-settings)
- [13. Data Export & Import](#13-data-export--import)
- [14. Landing Page](#14-landing-page)
- [15. Login and OTP](#15-login-and-otp)
- [16. Troubleshooting](#16-troubleshooting)

---

## 1. Getting started

Open the application URL, for example:

```text
http://localhost/openframe/
```

You are redirected to the **Login** page. Sign in with an account created during
installation. Privileged accounts (superadmin/admin) must also enter a 6-digit
code from an authenticator app.

Switch language at any time with the globe menu: **English (LTR)** or
**العربية (RTL)**. The whole layout flips direction.

---

## 2. The interface

Every page shares one layout:

- **Navbar** (top): module links grouped into dropdowns, language menu, user menu.
- **Side menu**: the same modules as a collapsible tree. Toggle with the ☰ button.
- **Main content**: the current module.
- **Footer**: About dialog, DevTools toggle (admins), version.

Module groups come from each module's `info.php`. In OpenFrame Lite everything
ships in **System Configuration**, but any module can define its own group and
it will appear as a new dropdown automatically.

---

## 3. Roles and access

There are three account levels:

| Level | Typical use |
|---|---|
| `superadmin` | Everything, including all system modules |
| `admin` | Manages users, modules, permissions, departments and settings |
| `user` | Day-to-day use of the modules granted to them |

Access to one module is decided by:

1. The account level (superadmin always passes).
2. The per-user module permission (`can_view` / `can_edit`) in **App Modules**.
3. Permission profiles assigned to the user or their department in **Permissions**.

When nothing is configured, the module's `enabled` flag decides.

---

## 4. Home

The landing page after login. It lists every installed module with its
description, version, group and enabled state. Click a card to open it.

---

## 5. Profile

Shows your username, full name, level and creation date, and lets you manage
your authenticator (enable/disable OTP). Use the buttons in the card.

---

## 6. Users

**System Configuration → Users** (superadmin/admin).

- **Create**: fill username, full name, level and password, choose optional
  permissions and press **Create User**.
- **Edit**: press the pencil next to a user.
- **Delete**: trash icon (you cannot delete yourself).
- **Reset OTP**: shield icon. Clears the user's authenticator; they scan a new
  QR code at the next sign-in.
- Admins cannot edit or reset a superadmin.

Passwords are stored encrypted (AES-256-CBC), not in plain text.

---

## 7. Countries

**System Configuration → Countries**.

- Add or edit a country: 2-letter code, English and Arabic name.
- The list is paginated (15 per page).
- A country cannot be deleted while cities reference it.

The default database contains 250 countries.

---

## 8. Cities

**System Configuration → Cities**.

- Add or edit a city: country, English and Arabic name.
- Filter by country, or search through pages.
- The list is paginated and designed for very large tables (200k+ rows).
- The default database contains ~209,000 populated places.

---

## 9. App Modules

**System Configuration → App Modules** is the module administration screen.

### 9.1 Module list

Each row shows the module, status, type (system/regular), group and order.

- **Refresh from filesystem** rescans `modules/`, syncs the database and
  regenerates `includes/groups.php`.
- **Enabled/Disabled** toggles a module. The value is written to both
  `info.php` and the database.
- **Edit** changes name (English/Arabic), group (English/Arabic), visibility
  (navbar and side menu), icon, order and the **System module** switch. Every
  change is written to both `info.php` and the database.
- **Permissions** (shield icon) opens the per-user matrix.

A module marked as **System** cannot be disabled: it shows a badge instead of
the enable/disable toggle. Marking a module as system also enables it.

System modules shipped by default: login, OTP, App Modules, System Settings,
Landing, Departments and Data Export.

### 9.2 Permissions matrix

One row per user with two checkboxes:

| Column | Effect |
|---|---|
| **View** | User sees the module in the menus and can open it |
| **Edit** | Module code can allow the user to change data |

Unchecked boxes are saved as `0`; every user gets an explicit row.

---

## 10. Permissions

**System Configuration → Permissions** (superadmin/admin).

Permission profiles bundle module access and fine-grained permission keys and
are assigned to users or departments.

### Create a profile

1. Press **New profile**.
2. Enter English name (required), Arabic name, and an optional slug.
3. Tick the modules (View/Edit) the profile grants.
4. Tick fine-grained permissions (the list is scanned from the code).
5. Select users and/or departments to assign it to.
6. Save.

### Notes

- A profile can be deactivated without deleting it.
- Delete a profile with the trash icon.
- Explicit per-user module rows (App Modules) win over profiles.

---

## 11. Departments

**System Configuration → Departments**.

- Create a department with English/Arabic name, optional parent (hierarchy)
  and members.
- A 3-letter code is derived from the English name (`Finance` → `FIN`).
- Departments can be assigned permission profiles in the Permissions module.
- A department cannot be its own ancestor (the parent picker blocks cycles).

---

## 12. System Settings

**System Configuration → System Settings** (superadmin/admin).

| Section | What you can change |
|---|---|
| General | Application name, logo (upload or path), landing mode (Landing page or Login) |
| Database | Table prefix (changing it is a destructive operation with confirmation) |

Settings are stored in `opf_settings` and mirrored into
`includes/config.local.php` for boot-time constants. The info panel shows the
version, database, PHP version and paths.

---

## 13. Data Export & Import

**System Configuration → Data Export & Import** (superadmin/admin).

- **Export**: choose a table and a format (CSV, XLSX, DOCX, PDF), then download.
- **Import**: choose a table and a CSV/XLSX/DOCX file, preview the mapped
  columns, then import. Column names are matched against the table columns.
- Everything works offline: no Composer packages.

---

## 14. Landing Page

**System Configuration → Landing Page**.

A public welcome page with a login link. Admins can edit the title, subtitle
and body (English and Arabic) with the **Edit** button. Set **Landing mode** in
System Settings to show it to visitors instead of going straight to login.

---

## 15. Login and OTP

- **Login**: username + password.
- **OTP (optional)**: any account can enable two-factor authentication from
  **Profile**. When it is enabled, the 6-digit authenticator code is requested at
  sign-in; first-time setup shows a QR code to scan.
- **Admins**: by default OTP is optional for them too. A deployment can force it
  for superadmin/admin by setting `OPENFRAME_OTP_POLICY` to `admins_required` in
  `includes/config.local.php`.
- **Sign out**: user menu → Sign out, or `?module=login&action=logout`.

Sessions are per application (several OpenFrame apps can share one browser
session without mixing data).

---

## 16. Troubleshooting

| Problem | Solution |
|---|---|
| Redirect loop / cannot see login | Check that `modules/login/info.php` is enabled |
| 404 after login | The requested module is disabled or not permitted |
| Empty menu | No modules enabled, or the user has no `can_view` rows |
| "Invalid or expired form token" | Reload the page and submit again |
| Arabic texts stay English | Add `name_ar` / `group_ar` to `info.php` |
| Database connection error | Check `includes/config.local.php` or the constants in `includes/config.php` |
| Changes to `info.php` not visible | Press **Refresh from filesystem** in App Modules |

For developer topics see [MODULE-DEVELOPMENT.md](MODULE-DEVELOPMENT.md) and
[DEVELOPER.md](DEVELOPER.md).
