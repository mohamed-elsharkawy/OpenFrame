<?php
/**
 * OpenFrame — Module: Profile (view)
 * Personal profile information and self-service two-factor authentication
 * (enable / regenerate / disable OTP).
 * Action handling is delegated to modules/profile/actions/.
 */

require_framework();
require_login();

$currentUserId = (int) app_session_get('user_id', 0);
$currentUser = db_row('SELECT * FROM ' . db_table('users') . ' WHERE id = ?', [$currentUserId]);

if (!$currentUser) {
    redirect(url('index.php?module=login'));
}

// Dispatch to action handler (otp_enable, otp_verify_enable, otp_disable, otp_cancel_setup)
$action = input('action');
if ($action !== '' && is_file(__DIR__ . '/actions/' . $action . '.php')) {
    require __DIR__ . '/actions/' . $action . '.php';
    exit;
}

$otpEnabled   = !empty($currentUser['otp_enabled']) && !empty($currentUser['otp_secret']);
$setupPending = app_session_has('otp_setup_secret');
$setupSecret  = (string) app_session_get('otp_setup_secret', '');
$qrHtml       = '';

if ($setupPending && $setupSecret !== '') {
    $issuer = config('appname', 'OpenFrame');
    $otpUri = otp_provisioning_uri($setupSecret, $currentUser['username'], $issuer);
    $qrHtml = otp_qr_html($otpUri, 6);
}
?>
<div class="row g-4">
    <div class="col-lg-5">
        <div class="card shadow-sm">
            <div class="card-header bg-white">
                <h5 class="card-title mb-0">
                    <i class="bi bi-person me-2"></i><?php echo e(lang('common.profile', 'My Profile')); ?>
                </h5>
            </div>
            <div class="card-body">
                <table class="table table-borderless mb-3">
                    <tr>
                        <th style="width: 40%;"><?php echo e(lang('common.name', 'Username')); ?></th>
                        <td><?php echo e($currentUser['username']); ?></td>
                    </tr>
                    <tr>
                        <th><?php echo e(lang('common.full_name', 'Full Name')); ?></th>
                        <td><?php echo e($currentUser['full_name'] ?? ''); ?></td>
                    </tr>
                    <tr>
                        <th><?php echo e(lang('common.level', 'Level')); ?></th>
                        <td>
                            <span class="badge text-bg-<?php echo $currentUser['level'] === 'superadmin' ? 'danger' : ($currentUser['level'] === 'admin' ? 'primary' : 'info'); ?>">
                                <?php echo e(ucfirst($currentUser['level'])); ?>
                            </span>
                        </td>
                    </tr>
                    <tr>
                        <th><?php echo e(lang('common.created', 'Created')); ?></th>
                        <td><?php echo e($currentUser['created_at'] ?? ''); ?></td>
                    </tr>
                </table>
                <a href="<?php echo e(url('index.php?module=home')); ?>" class="btn btn-primary">
                    <i class="bi bi-house-door me-1"></i><?php echo e(lang('common.home', 'Home')); ?>
                </a>
                <a href="<?php echo e(url('index.php?module=login&action=logout')); ?>" class="btn btn-outline-danger">
                    <i class="bi bi-box-arrow-right me-1"></i><?php echo e(lang('login.signout', 'Sign out')); ?>
                </a>

                <hr class="my-4">
                <h6 class="mb-3"><i class="bi bi-key me-2"></i><?php echo e(lang('profile.change_password', 'Change password')); ?></h6>
                <form method="post" class="row g-2">
                    <?php echo csrf_field(); ?>
                    <input type="hidden" name="action" value="change_password">
                    <div class="col-12">
                        <input class="form-control" type="password" name="current_password"
                               placeholder="<?php echo e(lang('profile.current_password', 'Current password')); ?>"
                               required autocomplete="current-password">
                    </div>
                    <div class="col-md-6">
                        <input class="form-control" type="password" name="new_password" minlength="8"
                               placeholder="<?php echo e(lang('profile.new_password', 'New password')); ?>"
                               required autocomplete="new-password">
                    </div>
                    <div class="col-md-6">
                        <input class="form-control" type="password" name="confirm_password" minlength="8"
                               placeholder="<?php echo e(lang('profile.confirm_password', 'Confirm new password')); ?>"
                               required autocomplete="new-password">
                    </div>
                    <div class="col-12">
                        <button class="btn btn-outline-primary" type="submit">
                            <i class="bi bi-check2 me-1"></i><?php echo e(lang('common.save', 'Save')); ?>
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <div class="col-lg-7">
        <div class="card shadow-sm h-100">
            <div class="card-header bg-white d-flex justify-content-between align-items-center">
                <h5 class="card-title mb-0">
                    <i class="bi bi-shield-lock me-2"></i><?php echo e(lang('otp.manage_title', 'Two-factor authentication')); ?>
                </h5>
                <?php if ($otpEnabled): ?>
                    <span class="badge text-bg-success"><?php echo e(lang('otp.enabled', 'Enabled')); ?></span>
                <?php else: ?>
                    <span class="badge text-bg-secondary"><?php echo e(lang('otp.disabled', 'Disabled')); ?></span>
                <?php endif; ?>
            </div>
            <div class="card-body">

                <?php if ($setupPending): ?>
                    <!-- STEP 1: scan QR + verify new secret -->
                    <h6 class="mb-3">
                        <i class="bi bi-qr-code me-2"></i><?php echo e(lang('otp.setup_title', 'Set up authenticator')); ?>
                    </h6>
                    <p class="small text-muted">
                        <?php echo e(lang('otp.setup_help', 'Scan this QR code with Google Authenticator, Microsoft Authenticator or a similar app, then enter the 6-digit code.')); ?>
                    </p>
                    <style>
                        .otp-qr, .otp-qr td { border-collapse: collapse !important; border-spacing: 0 !important; }
                        .otp-qr td { padding: 0 !important; margin: 0 !important; border: 0 !important; }
                    </style>
                    <div class="text-center mb-3">
                        <div class="d-inline-block bg-white p-3 border rounded">
                            <?php echo $qrHtml; ?>
                        </div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label small text-muted"><?php echo e(lang('otp.secret_label', 'Or enter this key manually')); ?></label>
                        <input class="form-control font-monospace text-center" value="<?php echo e($setupSecret); ?>" readonly
                               onclick="this.select()">
                    </div>
                    <div class="d-grid gap-2 d-md-flex justify-content-md-end align-items-end">
                        <form method="post" class="d-inline">
                            <?php echo csrf_field(); ?>
                            <input type="hidden" name="action" value="otp_cancel_setup">
                            <button class="btn btn-outline-secondary" type="submit">
                                <?php echo e(lang('common.cancel', 'Cancel')); ?>
                            </button>
                        </form>
                        <form method="post" class="d-inline" autocomplete="off">
                            <?php echo csrf_field(); ?>
                            <input type="hidden" name="action" value="otp_verify_enable">
                            <div class="mb-2">
                                <label class="form-label"><?php echo e(lang('otp.code', 'Authentication code')); ?></label>
                                <input class="form-control form-control-lg text-center font-monospace"
                                       name="otp_code" inputmode="numeric" pattern="[0-9]{6}" maxlength="6"
                                       autocomplete="one-time-code" required autofocus>
                            </div>
                            <button class="btn btn-primary" type="submit">
                                <i class="bi bi-shield-check me-1"></i><?php echo e(lang('otp.verify', 'Verify')); ?>
                            </button>
                        </form>
                    </div>

                <?php elseif ($otpEnabled): ?>
                    <!-- Enabled: regenerate secret or disable -->
                    <p class="small text-muted mb-3">
                        <i class="bi bi-check-circle me-1 text-success"></i>
                        <?php echo e(lang('otp.enabled_ok', 'Two-factor authentication is enabled for your account.')); ?>
                    </p>
                    <form method="post" class="mb-3">
                        <?php echo csrf_field(); ?>
                        <input type="hidden" name="action" value="otp_enable">
                        <button class="btn btn-outline-primary" type="submit">
                            <i class="bi bi-arrow-clockwise me-1"></i><?php echo e(lang('otp.regenerate_btn', 'Regenerate secret')); ?>
                        </button>
                    </form>
                    <form method="post" class="border rounded p-3 bg-body-tertiary">
                        <?php echo csrf_field(); ?>
                        <input type="hidden" name="action" value="otp_disable">
                        <label class="form-label small text-muted">
                            <?php echo e(lang('otp.enter_current_code', 'Enter the current 6-digit code to disable two-factor authentication.')); ?>
                        </label>
                        <div class="input-group">
                            <input class="form-control font-monospace" name="otp_code" inputmode="numeric"
                                   pattern="[0-9]{6}" maxlength="6" autocomplete="one-time-code" required>
                            <button class="btn btn-outline-danger" type="submit">
                                <i class="bi bi-shield-x me-1"></i><?php echo e(lang('otp.disable_btn', 'Disable 2FA')); ?>
                            </button>
                        </div>
                    </form>

                <?php else: ?>
                    <!-- Disabled: enable -->
                    <p class="small text-muted mb-3">
                        <i class="bi bi-info-circle me-1"></i>
                        <?php echo e(lang('otp.setup_help', 'Scan this QR code with Google Authenticator, Microsoft Authenticator or a similar app, then enter the 6-digit code.')); ?>
                    </p>
                    <form method="post">
                        <?php echo csrf_field(); ?>
                        <input type="hidden" name="action" value="otp_enable">
                        <button class="btn btn-primary" type="submit">
                            <i class="bi bi-shield-plus me-1"></i><?php echo e(lang('otp.enable_btn', 'Enable 2FA')); ?>
                        </button>
                    </form>
                <?php endif; ?>

                <?php
                $otpPolicy = defined('OPENFRAME_OTP_POLICY') ? OPENFRAME_OTP_POLICY : 'optional';
                $otpMandatory = otp_is_privileged($currentUser) && $otpPolicy === 'admins_required';
                ?>
                <?php if ($otpEnabled && $otpMandatory): ?>
                    <div class="alert alert-warning small mt-3 mb-0">
                        <i class="bi bi-exclamation-triangle me-1"></i>
                        <?php echo e(lang('otp.privileged_re_enable', 'Your account requires two-factor authentication, so it will be requested again at your next sign-in.')); ?>
                    </div>
                <?php elseif (otp_is_privileged($currentUser) && !$otpMandatory): ?>
                    <div class="alert alert-info small mt-3 mb-0">
                        <i class="bi bi-info-circle me-1"></i>
                        <?php echo e(lang('otp.optional_note', 'Two-factor authentication is optional for your account. You can enable or disable it at any time.')); ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>
