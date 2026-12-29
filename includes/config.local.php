<?php
/**
 * OpenFrame Lite - local configuration (NOT distributed).
 * Contains environment secrets; keep it out of version control and releases.
 */

/* Database password */
define('DB_PASS', 'AdminNewp@ss01');

/* Legacy key for old reversible password values (removed after migration) */
define('ENCRYPTION_KEY', 'OpenFrameEncKey2026!@#$');

/* Application identity */
define('APP_NAME', 'OpenFrame Lite');
define('APP_LOGO_PATH', '/openframe/assets/img/OpenFrame_Logo.png');
define('OPENFRAME_LANDING_PAGE', 'login');
