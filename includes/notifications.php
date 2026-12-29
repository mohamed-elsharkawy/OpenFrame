<?php
/**
 * OpenFrame — Notification Layer
 * -------------------------------
 * Queues notifications into notification_queue. In-app notifications are
 * read live from the table; e-mail is delivered through an optional adapter
 * registered with notify_register_email_adapter() (not mandatory).
 */

if (!defined('OPENFRAME')) {
    http_response_code(403);
    exit('Direct access is not allowed.');
}

/**
 * Registered e-mail adapter (callable), or null.
 *
 * @var callable|null
 */
$GLOBALS['of_email_adapter'] = null;

/**
 * Translation text for an explicit language code.
 *
 * Notification rows store both English and Arabic variants, so they cannot
 * rely on lang() (which only knows the current request language). This
 * helper loads the requested language file directly (cached per request).
 *
 * @param string $langCode 'en' or 'ar'
 * @param string $key      lang file key
 * @param string $default  fallback when the key is missing
 * @param array  $params   optional {placeholder} replacements
 * @return string
 */
function of_engine_lang($langCode, $key, $default = '', array $params = array())
{
    static $cache = array();

    $langCode = $langCode === 'ar' ? 'ar' : 'en';
    if (!isset($cache[$langCode])) {
        $file = OPENFRAME_PATH . '/lang/' . $langCode . '.php';
        $cache[$langCode] = is_file($file) ? (array) include $file : array();
    }

    $text = isset($cache[$langCode][$key]) ? $cache[$langCode][$key] : ($default !== '' ? $default : $key);
    if (!empty($params)) {
        $text = strtr($text, $params);
    }
    return $text;
}

/**
 * Register an e-mail delivery adapter.
 *
 *   notify_register_email_adapter(function ($to, $subject, $body) { ... });
 *
 * @param callable $adapter
 * @return void
 */
function notify_register_email_adapter(callable $adapter)
{
    $GLOBALS['of_email_adapter'] = $adapter;
}

/**
 * Queue a notification for a user.
 *
 * @param int|string $userId    recipient user id (0/null = no in-app row)
 * @param string     $type      event type key (task.assigned, approval.required, ...)
 * @param string     $titleEn
 * @param string     $titleAr
 * @param string     $messageEn
 * @param string     $messageAr
 * @param array      $data      extra JSON data (task id, record id, links)
 * @param string     $channel   in_app | email
 * @return int notification id
 */
function notify_user($userId, $type, $titleEn, $titleAr, $messageEn, $messageAr, array $data = array(), $channel = 'in_app')
{
    $id = db_insert('notification_queue', array(
        'user_id'    => $userId > 0 ? (int) $userId : null,
        'channel'    => in_array($channel, array('in_app', 'email'), true) ? $channel : 'in_app',
        'type'       => (string) $type,
        'title_en'   => (string) $titleEn,
        'title_ar'   => (string) $titleAr,
        'message_en' => (string) $messageEn,
        'message_ar' => (string) $messageAr,
        'data'       => $data ? json_encode($data, JSON_UNESCAPED_UNICODE) : null,
        'status'     => 'pending',
        'created_at' => now(),
    ));

    return (int) $id;
}

/**
 * The current user's notification inbox (paged, newest first).
 *
 * @param int $userId
 * @param int $page
 * @param int $perPage
 * @return array
 */
function notify_inbox($userId, $page = 1, $perPage = 20)
{
    return db_paginate(
        'SELECT * FROM ' . db_table('notification_queue')
        . ' WHERE user_id = ? ORDER BY created_at DESC',
        array((int) $userId),
        $page,
        $perPage
    );
}

/**
 * Unread in-app notification count for a user.
 *
 * @param int $userId
 * @return int
 */
function notify_unread_count($userId)
{
    return (int) db_count('notification_queue', 'user_id = ? AND channel = ? AND status = ? AND read_at IS NULL',
        array((int) $userId, 'in_app', 'sent'));
}

/**
 * Mark a notification as read (ownership enforced).
 *
 * @param int $id
 * @param int $userId
 * @return bool
 */
function notify_mark_read($id, $userId)
{
    return db_update('notification_queue',
        array('read_at' => now()),
        'id = ? AND user_id = ?',
        array((int) $id, (int) $userId)) > 0;
}

/**
 * Mark all of a user's in-app notifications as read.
 *
 * @param int $userId
 * @return void
 */
function notify_mark_all_read($userId)
{
    db_exec('UPDATE ' . db_table('notification_queue')
        . ' SET read_at = ? WHERE user_id = ? AND channel = ? AND read_at IS NULL',
        array(now(), (int) $userId, 'in_app'));
}

/**
 * Process the notification queue (run from cron.php).
 *
 * - in_app rows become "sent" immediately (they are read live).
 * - email rows are handed to the registered adapter when available.
 *
 * @param int $limit
 * @return int  rows processed
 */
function notify_process_queue($limit = 100)
{
    $rows = db_rows(
        'SELECT * FROM ' . db_table('notification_queue')
        . ' WHERE status = ? ORDER BY id ASC LIMIT ' . (int) $limit,
        array('pending')
    );

    $processed = 0;
    foreach ($rows as $row) {
        if ($row['channel'] === 'email' && is_callable($GLOBALS['of_email_adapter'] ?? null)) {
            $data = json_decode((string) ($row['data'] ?? ''), true);
            $data = is_array($data) ? $data : array();
            $lang = !empty($data['lang'])
                ? (string) $data['lang']
                : app_session_get('lang', OPENFRAME_DEFAULT_LANG);
            $subject = $lang === 'ar' ? $row['title_ar'] : $row['title_en'];
            $body = $lang === 'ar' ? $row['message_ar'] : $row['message_en'];
            $user = $row['user_id'] > 0 ? db_find('users', (int) $row['user_id']) : null;
            // Resolve the recipient address: the user row when it has an
            // "email" column, otherwise an explicit address in the payload.
            $to = '';
            if (is_array($user) && !empty($user['email'])) {
                $to = (string) $user['email'];
            } elseif (!empty($data['email'])) {
                $to = (string) $data['email'];
            }
            if ($to !== '') {
                try {
                    call_user_func($GLOBALS['of_email_adapter'], $to, $subject, $body);
                    db_update('notification_queue', array('status' => 'sent', 'sent_at' => now()), 'id = ?', array((int) $row['id']));
                    $processed++;
                    continue;
                } catch (Throwable $ex) {
                    db_update('notification_queue', array('status' => 'failed'), 'id = ?', array((int) $row['id']));
                    continue;
                }
            }
            // No adapter / no e-mail on file: leave pending, do not fail permanently.
            continue;
        }

        // in_app (or email without adapter) -> mark sent
        db_update('notification_queue', array('status' => 'sent', 'sent_at' => now()), 'id = ?', array((int) $row['id']));
        $processed++;
    }

    return $processed;
}
