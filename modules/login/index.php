<?php
/**
 * OpenFrame — Module: Login (view)
 * Simple sign in / sign out with role-based access control.
 * Action handling is delegated to modules/login/actions/.
 */

require_framework();

// Dispatch to action handler
$action = input('action');
if ($action !== '' && is_file(__DIR__ . '/actions/' . $action . '.php')) {
    require __DIR__ . '/actions/' . $action . '.php';
    exit;
}

// If already logged in, redirect away from the sign-in form
if (current_user()) {
    $landing = app_session_get('landing_page', 'login');
    if ($landing === 'login' || $landing === 'landing') {
        $landing = 'home';
    }
    redirect(url('index.php?module=' . $landing));
}

$error = '';
$username = '';

?>
<div class="row justify-content-center">
    <div class="col-md-6 col-lg-4">
        <div class="card shadow-sm mt-5">
            <div class="card-body p-4">
                <div class="text-center mb-4">
                    <img src="<?php echo e(config('applogo')); ?>" alt="<?php echo e(config('appname')); ?> logo" height="48" class="mb-2">
                    <h2 class="h4 card-title mb-0"><?php echo e(config('appname', 'OpenFrame')); ?></h2>
                    <p class="small text-muted"><?php echo e(lang('nav.home', 'Sign in to continue.')); ?></p>
                </div>

                <?php if ($error !== ''): ?>
                    <div class="alert alert-danger"><?php echo e($error); ?></div>
                <?php endif; ?>

                <form method="post">
                    <?php echo csrf_field(); ?>
                    <input type="hidden" name="action" value="login">

                    <div class="mb-3">
                        <label class="form-label"><?php echo e(lang('common.name', 'Username')); ?></label>
                        <input class="form-control" name="username" required autofocus
                               value="<?php echo e($username); ?>">
                    </div>

                    <div class="mb-3">
                        <label class="form-label"><?php echo e(lang('app.password', 'Password')); ?></label>
                        <input class="form-control" name="password" type="password" required>
                    </div>

                    <div class="d-grid gap-2">
                        <button class="btn btn-primary" type="submit"><?php echo e(lang('login.signin', 'Sign in')); ?></button>
                    </div>
                </form>

                <hr class="my-3">

                <p class="small text-muted text-center mb-0">
                    <?php echo e(lang('common.general', 'General')); ?> |
                    <a href="<?php echo e(url('index.php?module=home')); ?>"><?php echo e(lang('nav.home', 'Home')); ?></a>
                </p>
            </div>
        </div>
    </div>
</div>
