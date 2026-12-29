# Changelog

All notable changes to OpenFrame Lite are recorded here.
The format follows [Keep a Changelog](https://keepachangelog.com/) and the
project uses [Semantic Versioning](https://semver.org/).

## [2.1.1] — 2026-12-13

### Security
- Removed the publicly executable `reencrypt_passwords.php` (could reset every password).
- Added `.htaccess` hardening: no directory listing, no direct access to `.sql`
  dumps, `docs/`, `includes/` or `lang/`.
- Passwords now use `password_hash()`; legacy reversible values upgrade on login.
- `DB_PASS` and `ENCRYPTION_KEY` moved out of the source into `config.local.php`.
- Users module: admins can no longer edit/delete/impersonate superadmins or grant
  that level; invalid levels and the last superadmin are rejected.
- Data Export/Import: sensitive tables require superadmin; user secrets are
  masked in exports.
- Session cookie hardening (HttpOnly, SameSite=Lax, strict mode, Secure on HTTPS).
- PHP error display is off unless `OPENFRAME_DEBUG` is enabled.
- Logo uploads accept only verified raster images (no SVG), max 2 MB.
- App Modules validates the module slug before writing `info.php`.
- `can_edit` module permission is now enforced for write actions.
- Login throttling after repeated failures.
- CSV exports neutralise spreadsheet formulas.
- Security headers (`X-Frame-Options`, `nosniff`, `Referrer-Policy`).

## [2.1.0] — 2026-12-07

### Added
- **Optional two-factor authentication for every account.** Users can enable,
  regenerate or disable OTP from **Profile → Two-factor authentication**;
  disabling still requires a valid current code.
- `OPENFRAME_OTP_POLICY` configuration constant:
  - `optional` (default) — OTP is requested only when the account enabled it.
  - `admins_required` — superadmin/admin must always verify OTP.
  Set it in `includes/config.local.php`.
- **Explicit `system` flag in every module's `info.php`.** App Modules can now
  edit it (plus name, group, visibility, icon and order) and writes every
  change to both `info.php` and `opf_modules`. Marking a module as system also
  enables it.

### Changed
- A forced module refresh (`sync_modules_to_db(true)`) now removes database
  rows for modules that no longer exist on disk.

### Fixed
- Home page subtitle is fully translated; the Arabic UI no longer mixes in an
  English sentence.
- Arabic wording fixes in the home module description and the About text.

### Documentation
- New **User Manual** covering every bundled module.
- New **Module Development Guide** with a complete CRUD example.
- Updated Developer Reference, README, INSTALL and the beginner User Guide.
- Removed the obsolete OpenFrame HL / Workflow / Module Builder documents.

### Published
- `published/openframe-lite-2.1.0/` and `openframe-lite-2.1.0.zip`.

## [2.0.0] — 2026-12-06

### Added
- Rebuilt from OpenFrame HL 2.0 **without** the Workflow, Module Builder and
  Business modules.
- Bundled modules: home, login, otp, profile, users, countries, cities,
  appmodules, permissions, departments, system_settings, data_export, landing.
- Permission profiles, department hierarchy, system settings, generic data
  export/import (CSV, XLSX, DOCX, PDF) and an editable landing page.
- `openframe2` schema with 13 tables and reference data (250 countries,
  ~209,000 cities).

### Notes
- The application was renamed **OpenFrame Lite** to distinguish it from
  OpenFrame HL (High Level).

## [1.x] — earlier

- Original OpenFrame framework: module auto-discovery, routing, PDO CRUD
  helpers, login/OTP, users, countries and cities.
- See `docs/OpenFrame-User-Guide.md` for the long tutorial.
