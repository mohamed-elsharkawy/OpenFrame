<?php
/**
 * Landing Page - editor
 *
 * @var array $editor  title_en / title_ar / subtitle_en / subtitle_ar / body_en / body_ar
 */
$editor = $editor ?? array();
?>

<div class="d-flex justify-content-between align-items-center mb-3">
    <h1 class="h3 mb-0"><i class="bi bi-window me-2"></i><?= e(lang('landing.edit', 'Edit landing page')) ?></h1>
    <a href="<?= url('index.php?module=landing') ?>" class="btn btn-outline-secondary">
        <i class="bi bi-eye me-1"></i><?= e(lang('preview', 'Preview')) ?>
    </a>
</div>

<form method="post" action="<?= url('index.php?module=landing&action=save') ?>">
    <?= csrf_field() ?>

    <div class="row g-4">
        <div class="col-lg-6">
            <div class="card h-100">
                <div class="card-header"><h5 class="mb-0">English</h5></div>
                <div class="card-body">
                    <div class="mb-3">
                        <label class="form-label"><?= e(lang('landing.title', 'Title')) ?></label>
                        <input type="text" class="form-control" name="landing_title_en" value="<?= e($editor['title_en']) ?>">
                    </div>
                    <div class="mb-3">
                        <label class="form-label"><?= e(lang('landing.subtitle', 'Subtitle')) ?></label>
                        <input type="text" class="form-control" name="landing_subtitle_en" value="<?= e($editor['subtitle_en']) ?>">
                    </div>
                    <div class="mb-0">
                        <label class="form-label"><?= e(lang('landing.body', 'Body')) ?></label>
                        <textarea class="form-control" name="landing_body_en" rows="6"><?= e($editor['body_en']) ?></textarea>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-lg-6">
            <div class="card h-100">
                <div class="card-header"><h5 class="mb-0">العربية</h5></div>
                <div class="card-body">
                    <div class="mb-3">
                        <label class="form-label"><?= e(lang('landing.title', 'Title')) ?></label>
                        <input type="text" class="form-control" name="landing_title_ar" value="<?= e($editor['title_ar']) ?>" dir="rtl">
                    </div>
                    <div class="mb-3">
                        <label class="form-label"><?= e(lang('landing.subtitle', 'Subtitle')) ?></label>
                        <input type="text" class="form-control" name="landing_subtitle_ar" value="<?= e($editor['subtitle_ar']) ?>" dir="rtl">
                    </div>
                    <div class="mb-0">
                        <label class="form-label"><?= e(lang('landing.body', 'Body')) ?></label>
                        <textarea class="form-control" name="landing_body_ar" rows="6" dir="rtl"><?= e($editor['body_ar']) ?></textarea>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-12">
            <div class="card">
                <div class="card-body d-flex justify-content-between align-items-center">
                    <span class="text-muted small">
                        <i class="bi bi-info-circle me-1"></i>
                        <?= e(lang('landing.footer_note', 'The page always ends with a footer containing a login link. There is no registration form.')) ?>
                    </span>
                    <button type="submit" class="btn btn-primary"><i class="bi bi-save me-1"></i><?= e(lang('save', 'Save')) ?></button>
                </div>
            </div>
        </div>
    </div>
</form>
