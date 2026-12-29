<?php
if (!defined('OPENFRAME')) {
    http_response_code(403);
    exit('Direct access is not allowed.');
}

/**
 * OpenFrame — Module: Login / Action: login
 * Handle sign-in form submission.
 */

require_framework();

if (current_user()) {
    $landing = app_session_get('landing_page', 'login');
    if ($landing !== 'login') {
        redirect(url('index.php?module=' . $landing));
    }
    exit;
}

csrf_check();

$username = input('username');
$password = input('password');

// Throttle brute-force attempts (per username + IP, survives session resets).
$wait = login_throttle_remaining($username);
if ($wait > 0) {
    flash('danger', lang(
        'login.throttled',
        'Too many failed attempts. Try again in {minutes} minute(s).',
        array('{minutes}' => (int) ceil($wait / 60))
    ));
    redirect(url('index.php?module=login'));
}

if ($username === '' || $password === '') {
    login_throttle_fail($username);
    flash('danger', lang('msg.wrong_credentials', 'Wrong username or password.'));
    redirect(url('index.php?module=login'));
}

$user = db_row('SELECT * FROM ' . db_table('users') . ' WHERE username = ?', [$username]);

if ($user && password_check($password, $user['password_hash'])) {
    login_throttle_clear($username);

    // Warn when the account still uses the well-known default password.
    if (password_check('password', $user['password_hash'])) {
        flash('warning', lang('login.default_password', 'You are using the default password. Change it in Profile.'));
    }

    // Upgrade legacy reversible hashes to a one-way hash on successful login.
    if (password_needs_upgrade($user['password_hash'])) {
        db_update('users', array(
            'password_hash' => password_store($password),
            'updated_at'    => now(),
        ), 'id = ?', array((int) $user['id']));
    }

    session_regenerate_id(true);

    if (otp_required_for($user)) {
        app_session_forget('user_id', 'user_level', 'user_name', 'otp_verified');
        app_session_set('otp_pending_user_id', (int) $user['id']);
        app_session_set('otp_attempts', 0);
        app_session_forget('otp_setup_secret');
        redirect(url('index.php?module=otp'));
    }

    otp_finish_login($user);
    flash('success', lang('msg.welcome_back', 'Welcome back.'));

    $landing = app_session_get('landing_page', 'login');
    if ($landing === 'login' || $landing === 'landing') {
        $landing = 'home';
    }

    redirect(url('index.php?module=' . $landing));
}

login_throttle_fail($username);
flash('danger', lang('msg.wrong_credentials', 'Wrong username or password.'));
redirect(url('index.php?module=login'));
