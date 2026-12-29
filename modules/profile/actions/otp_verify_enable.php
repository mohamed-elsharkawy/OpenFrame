<?php
if (!defined('OPENFRAME')) {
    http_response_code(403);
    exit('Direct access is not allowed.');
}

/**
 * OpenFrame — Module: Profile / Action: otp_verify_enable
 * Verify the freshly generated TOTP secret with a 6-digit code and persist it,
 * turning on two-factor authentication for the current user.
 */

require_framework();
require_login();
csrf_check();

$user = current_user();
if (!$user) {
    redirect(url('index.php?module=login'));
}

$secret = (string) app_session_get('otp_setup_secret', '');
if ($secret === '') {
    flash('danger', lang('msg.error', 'An error occurred.'));
    redirect(url('index.php?module=profile'));
    exit;
}

$code = preg_replace('/\D+/', '', input('otp_code'));
if ($code === '' || !otp_verify($secret, $code)) {
    flash('danger', lang('otp.invalid', 'Invalid or expired code. Try again.'));
    redirect(url('index.php?module=profile'));
    exit;
}

db_update('users', array(
    'otp_secret'  => $secret,
    'otp_enabled' => 1,
    'updated_at'  => now(),
), 'id = ?', array((int) $user['id']));

app_session_forget('otp_setup_secret');

flash('success', lang('otp.enabled_ok', 'Two-factor authentication enabled.'));
redirect(url('index.php?module=profile'));
