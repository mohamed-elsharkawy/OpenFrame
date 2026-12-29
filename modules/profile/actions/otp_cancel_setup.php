<?php
if (!defined('OPENFRAME')) {
    http_response_code(403);
    exit('Direct access is not allowed.');
}

/**
 * OpenFrame — Module: Profile / Action: otp_cancel_setup
 * Abandon a pending two-factor authentication setup without changing
 * anything on the account.
 */

require_framework();
require_login();
csrf_check();

app_session_forget('otp_setup_secret');

flash('info', lang('otp.setup_cancelled', 'Two-factor authentication setup cancelled.'));
redirect(url('index.php?module=profile'));
