<?php
/**
 * System Settings - view
 *
 * @var array $current
 */
$current = $current ?? array();
?>

<div class="d-flex justify-content-between align-items-center mb-3">
    <h1 class="h3 mb-0"><i class="bi bi-sliders me-2"></i><?= e(lang('system_settings.title', 'System Settings')) ?></h1>
</div>

<div class="row g-4">
    <div class="col-lg-8">

        <!-- General + landing -->
        <form method="post" action="<?= url('index.php?module=system_settings&action=save') ?>" enctype="multipart/form-data">
            <?= csrf_field() ?>

            <div class="card mb-4">
                <div class="card-header"><h5 class="mb-0"><i class="bi bi-gear me-2"></i><?= e(lang('system_settings.general', 'General')) ?></h5></div>
                <div class="card-body">
                    <div class="row mb-3">
                        <label class="col-sm-3 col-form-label"><?= e(lang('system_settings.app_name', 'Application name')) ?></label>
                        <div class="col-sm-9">
                            <input type="text" class="form-control" name="app_name" value="<?= e($current['app_name']) ?>">
                        </div>
                    </div>

                    <div class="row mb-3">
                        <label class="col-sm-3 col-form-label"><?= e(lang('system_settings.logo', 'Logo')) ?></label>
                        <div class="col-sm-9">
                            <div class="d-flex align-items-center gap-3 mb-2">
                                <img src="<?= e($current['app_logo']) ?>" alt="Logo" style="max-height: 56px; max-width: 120px;" class="border rounded p-1 bg-white">
                                <input type="file" class="form-control" name="logo_file" accept=".png,.jpg,.jpeg,.gif,.svg,.webp">
                            </div>
                            <input type="text" class="form-control" name="app_logo_path" value="<?= e($current['app_logo']) ?>" placeholder="assets/img/logo.png">
                            <div class="form-text"><?= e(lang('system_settings.logo_help', 'Upload a file or keep an existing path. Stored in assets/img/.')) ?></div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="card mb-4">
                <div class="card-header"><h5 class="mb-0"><i class="bi bi-signpost-split me-2"></i><?= e(lang('system_settings.visitors', 'Visitors')) ?></h5></div>
                <div class="card-body">
                    <p class="text-muted small mb-3"><?= e(lang('system_settings.landing_help', 'Where should anonymous visitors go when they open the application?')) ?></p>

                    <div class="form-check mb-2">
                        <input class="form-check-input" type="radio" name="landing_mode" id="landing_login" value="login"
                               <?= $current['landing_mode'] !== 'landing' ? 'checked' : '' ?>>
                        <label class="form-check-label" for="landing_login">
                            <strong><?= e(lang('system_settings.to_login', 'Login page')) ?></strong>
                            <br><small class="text-muted"><?= e(lang('system_settings.to_login_desc', 'Visitors see the sign-in form directly.')) ?></small>
                        </label>
                    </div>
                    <div class="form-check">
                        <input class="form-check-input" type="radio" name="landing_mode" id="landing_page" value="landing"
                               <?= $current['landing_mode'] === 'landing' ? 'checked' : '' ?>>
                        <label class="form-check-label" for="landing_page">
                            <strong><?= e(lang('system_settings.to_landing', 'Landing page')) ?></strong>
                            <br><small class="text-muted"><?= e(lang('system_settings.to_landing_desc', 'Visitors see the landing page with a login link.')) ?></small>
                        </label>
                    </div>

                    <div class="mt-3">
                        <a href="<?= url('index.php?module=landing&action=edit') ?>" class="btn btn-sm btn-outline-primary">
                            <i class="bi bi-pencil-square me-1"></i><?= e(lang('landing.edit', 'Edit landing page')) ?>
                        </a>
                    </div>
                </div>
            </div>

            <div class="card mb-4">
                <div class="card-body text-end">
                    <button type="submit" class="btn btn-primary"><i class="bi bi-save me-1"></i><?= e(lang('save', 'Save')) ?></button>
                </div>
            </div>
        </form>

        <!-- Database prefix -->
        <div class="card mb-4">
            <div class="card-header"><h5 class="mb-0"><i class="bi bi-database-gear me-2"></i><?= e(lang('system_settings.database', 'Database')) ?></h5></div>
            <div class="card-body">
                <p class="mb-3">
                    <?= e(lang('system_settings.current_prefix', 'Current table prefix')) ?>:
                    <code><?= e($current['db_prefix']) ?></code>
                    <span class="text-muted small">(<?= e($current['db_name']) ?> @ <?= e($current['db_host']) ?>)</span>
                </p>

                <form method="post" action="<?= url('index.php?module=system_settings&action=change_prefix') ?>">
                    <?= csrf_field() ?>
                    <div class="row g-2 align-items-end">
                        <div class="col-md-5">
                            <label class="form-label small"><?= e(lang('system_settings.new_prefix', 'New prefix')) ?></label>
                            <input type="text" class="form-control font-monospace" name="new_prefix" value="<?= e($current['db_prefix']) ?>" pattern="[a-z][a-z0-9_]{0,20}">
                        </div>
                        <div class="col-md-7">
                            <button type="submit" class="btn btn-warning"
                                    onclick="return confirm('<?= e(lang('system_settings.prefix_confirm', 'Rename every table and update the configuration? Make a backup first.')) ?>')">
                                <i class="bi bi-arrow-repeat me-1"></i><?= e(lang('system_settings.change_prefix', 'Rename tables')) ?>
                            </button>
                        </div>
                    </div>
                    <div class="form-check mt-2">
                        <input class="form-check-input" type="checkbox" name="confirm_prefix" value="1" id="confirm_prefix">
                        <label class="form-check-label small" for="confirm_prefix">
                            <?= e(lang('system_settings.prefix_warning', 'I understand every table will be renamed and the app restarts with the new prefix.')) ?>
                        </label>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <div class="col-lg-4">
        <div class="card">
            <div class="card-header"><h5 class="mb-0"><i class="bi bi-info-circle me-2"></i><?= e(lang('system_settings.environment', 'Environment')) ?></h5></div>
            <div class="card-body">
                <dl class="row small mb-0">
                    <dt class="col-5"><?= e(lang('version', 'Version')) ?></dt><dd class="col-7"><?= e($current['app_version']) ?></dd>
                    <dt class="col-5">PHP</dt><dd class="col-7"><?= e($current['php_version']) ?></dd>
                    <dt class="col-5"><?= e(lang('mb_slug', 'Slug')) ?> URL</dt><dd class="col-7 text-break"><?= e($current['app_url']) ?></dd>
                    <dt class="col-5"><?= e(lang('system_settings.path', 'Path')) ?></dt><dd class="col-7 text-break"><?= e($current['app_path']) ?></dd>
                    <dt class="col-5"><?= e(lang('system_settings.default_lang', 'Default language')) ?></dt><dd class="col-7"><?= e($current['default_lang']) ?></dd>
                </dl>
            </div>
        </div>
    </div>
</div>
