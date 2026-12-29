# Installing OpenFrame Lite 2.1

## Requirements

| Component | Minimum |
|---|---|
| PHP | 8.0 (8.3+ recommended) with `pdo_mysql`, `mbstring`, `fileinfo`, `openssl`, `json`, `session` |
| Database | MySQL 5.7+ / MariaDB 10.3+ |
| Web server | Apache 2.4 / Nginx / PHP built-in server |

Everything the interface needs (Bootstrap, Bootstrap Icons, Select2, jQuery, fonts) ships
inside `assets/` - **no internet connection is required**.

## Install

1. Copy the application folder into your web root, e.g.
   `D:\wamp64\www\openframe` (WAMP) or `/var/www/html/openframe` (Linux).
2. Create a MySQL database (utf8mb4) and import the schema:

   ```bash
   mysql -h 127.0.0.1 -u root -p -e "CREATE DATABASE IF NOT EXISTS openframe_lite CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"
   mysql -h 127.0.0.1 -u root -p openframe_lite < schema.sql
   ```

   `schema.sql` ships the full reference data (250 countries, ~209,000 cities) plus
   three default accounts.

3. Configure the database. Either edit the constants in `includes/config.php`, or
   copy `includes/config.local.php.example` to `includes/config.local.php` and set:

   ```php
   define('DB_HOST', '127.0.0.1');
   define('DB_NAME', 'openframe_lite');
   define('DB_USER', 'root');
   define('DB_PASS', 'your-password');
   define('ENCRYPTION_KEY', 'a random 32-character string');
   ```

   `includes/config.local.php` is optional and is loaded automatically when present -
   it keeps credentials out of the main file and out of version control.

4. Open `http://localhost/openframe/` and sign in.

## Default accounts

| Username | Level | Password |
|---|---|---|
| `superadmin` | superadmin | `password` |
| `admin` | admin | `password` |
| `user` | user | `password` |

**Change every password immediately** on a shared or production server. Admins must
also complete the OTP (authenticator) challenge on first sign-in.

## Upgrading

Copy the new files over the old installation but **keep**
`includes/config.local.php` and your own modules. New database tables are created
automatically by `of_engine_ensure()` on first use.

## Notes

- Cron: run `php cron.php` periodically for queued notifications, and
  `cron_generate_groups_file()` (also run by **App Modules → Refresh**) when modules change.
- The application is bilingual: English (LTR) and Arabic (RTL).
- Removing the `docs/`, `examples/` or `README.md` files does not affect the application.
