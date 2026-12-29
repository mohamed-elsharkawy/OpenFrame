<?php
if (!defined('OPENFRAME')) {
    http_response_code(403);
    exit('Direct access is not allowed.');
}

/**
 * OpenFrame — Module: Profile / Action: otp_enable
 * Start two-factor authentication setup for the current user.
 * Generates a fresh secret into the session; the profile page then shows
 * the QR code and a verification form (used for both first-time enable and
 * regenerating the secret).
 */

require_framework();
require_login();
csrf_check();

$user = current_user();
if (!$user) {
    redirect(url('index.php?module=login'));
}

$secret = otp_generate_secret();
app_session_set('otp_setup_secret', $secret);

flash('info', lang('otp.setup_help', 'Scan this QR code with Google Authenticator, Microsoft Authenticator or a similar app, then enter the 6-digit code.'));
redirect(url('index.php?module=profile'));
