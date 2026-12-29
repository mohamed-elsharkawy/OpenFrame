<?php
if (!defined('OPENFRAME')) {
    http_response_code(403);
    exit('Direct access is not allowed.');
}

/**
 * OpenFrame — Module: Profile / Action: otp_disable
 * Disable two-factor authentication for the current user.
 * Requires a valid current TOTP code so an attacker with a stolen session
 * alone cannot silently disable 2FA. When OPENFRAME_OTP_POLICY is
 * 'admins_required', privileged users (superadmin/admin) stay subject to
 * the mandatory OTP policy and are re-challenged at the next sign-in.
 */

require_framework();
require_login();
csrf_check();

$user = current_user();
if (!$user) {
    redirect(url('index.php?module=login'));
}

$code = preg_replace('/\D+/', '', input('otp_code'));
if (empty($user['otp_secret']) || $code === '' || !otp_verify($user['otp_secret'], $code)) {
    flash('danger', lang('otp.invalid', 'Invalid or expired code. Try again.'));
    redirect(url('index.php?module=profile'));
    exit;
}

db_update('users', array(
    'otp_secret'  => null,
    'otp_enabled' => 0,
    'updated_at'  => now(),
), 'id = ?', array((int) $user['id']));

flash('success', lang('otp.disabled_ok', 'Two-factor authentication disabled.'));

$otpPolicy = defined('OPENFRAME_OTP_POLICY') ? OPENFRAME_OTP_POLICY : 'optional';
if (otp_is_privileged($user) && $otpPolicy === 'admins_required') {
    flash('warning', lang('otp.privileged_re_enable', 'Your account requires two-factor authentication, so it will be requested again at your next sign-in.'));
}

redirect(url('index.php?module=profile'));
