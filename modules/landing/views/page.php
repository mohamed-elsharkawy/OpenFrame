<?php
/**
 * Landing Page - public page
 *
 * @var array $page       title / subtitle / body
 * @var bool  $isAdmin
 */
$page = $page ?? array('title' => '', 'subtitle' => '', 'body' => '');
$isAdmin = $isAdmin ?? false;
?>

<?php if ($isAdmin): ?>
    <div class="d-flex justify-content-end mb-2">
        <a href="<?= url('index.php?module=landing&action=edit') ?>" class="btn btn-sm btn-outline-primary">
            <i class="bi bi-pencil-square me-1"></i><?= e(lang('landing.edit', 'Edit landing page')) ?>
        </a>
    </div>
<?php endif; ?>

<div class="text-center py-5 px-3 px-md-5 rounded-4 mb-4 position-relative overflow-hidden"
     style="background: linear-gradient(135deg, rgba(13,110,253,.14), rgba(102,16,242,.10));">
    <div class="position-absolute top-0 start-0 w-100 h-100" aria-hidden="true"
         style="background: radial-gradient(circle at 20% 20%, rgba(255,255,255,.5), transparent 45%); pointer-events: none;"></div>

    <img src="<?= e(config('applogo')) ?>" alt="<?= e(config('appname')) ?>" class="mb-4 position-relative"
         style="max-height: 80px; max-width: 160px;">

    <h1 class="display-5 fw-bold mb-3 position-relative"><?= e($page['title']) ?></h1>

    <?php if ($page['subtitle'] !== ''): ?>
        <p class="lead text-muted mx-auto mb-4 position-relative" style="max-width: 620px;"><?= e($page['subtitle']) ?></p>
    <?php endif; ?>

    <a href="<?= url('index.php?module=login') ?>" class="btn btn-primary btn-lg px-4 position-relative">
        <i class="bi bi-box-arrow-in-right me-2"></i><?= e(lang('landing.login', 'Sign in')) ?>
    </a>
</div>

<?php if ($page['body'] !== ''): ?>
    <div class="card mb-4">
        <div class="card-body p-4">
            <p class="mb-0" style="white-space: pre-line;"><?= e($page['body']) ?></p>
        </div>
    </div>
<?php endif; ?>

<!-- Extra footer with the login link (no registration link or form). -->
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 border-top mt-5 pt-3 text-muted small">
    <span>&copy; <?= date('Y') ?> <?= e(config('appname')) ?></span>
    <a href="<?= url('index.php?module=login') ?>" class="link-secondary text-decoration-none">
        <i class="bi bi-box-arrow-in-right me-1"></i><?= e(lang('landing.login', 'Sign in')) ?>
    </a>
</div>
