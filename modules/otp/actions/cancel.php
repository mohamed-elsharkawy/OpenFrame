<?php
if (!defined('OPENFRAME')) {
    http_response_code(403);
    exit('Direct access is not allowed.');
}

/**
 * OpenFrame — Module: OTP / Action: cancel
 * Cancel OTP setup and return to login.
 */

require_framework();

app_session_forget(
    'otp_pending_user_id',
    'otp_setup_secret',
    'otp_attempts'
);
redirect(url('index.php?module=login'));
