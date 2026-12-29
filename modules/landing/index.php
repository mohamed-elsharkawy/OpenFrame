<?php
/**
 * OpenFrame - Landing Page
 *
 * Public welcome page (no login required). Administrators can edit the
 * content inline. The page always ends with an extra footer holding a
 * login link - there is no registration form or link.
 */
require_framework();

$user = current_user();
$isAdmin = is_array($user) && in_array($user['level'], array('superadmin', 'admin'), true);
$action = input('action', '');

if ($isAdmin && $action === 'save') {
    require __DIR__ . '/actions/save.php';
    exit;
}

$lang = html_lang();
$fallback = function ($key, $default) use ($lang) {
    $value = of_setting($key . '_' . $lang, '');
    if ($value === '' && $lang !== 'en') {
        $value = of_setting($key . '_en', '');
    }
    return $value !== '' ? $value : $default;
};

$page = array(
    'title'    => $fallback('landing_title', config('appname', 'OpenFrame Lite')),
    'subtitle' => $fallback('landing_subtitle', lang('landing.default_subtitle', 'A high-level, module-driven PHP framework.')),
    'body'     => $fallback('landing_body', ''),
);

if ($isAdmin && $action === 'edit') {
    $editor = array(
        'title_en'    => of_setting('landing_title_en', ''),
        'title_ar'    => of_setting('landing_title_ar', ''),
        'subtitle_en' => of_setting('landing_subtitle_en', ''),
        'subtitle_ar' => of_setting('landing_subtitle_ar', ''),
        'body_en'     => of_setting('landing_body_en', ''),
        'body_ar'     => of_setting('landing_body_ar', ''),
    );
    $page_title = lang('landing.edit', 'Edit landing page');
    include __DIR__ . '/views/editor.php';
} else {
    $page_title = $page['title'];
    include __DIR__ . '/views/page.php';
}
