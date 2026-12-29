<?php
/**
 * OpenFrame — Lightweight Event System
 * -------------------------------------
 * In-process listeners registered with business_on() are fired synchronously
 * by business_event().
 *
 * Standard events:
 *   business.record.created | updated | deleted
 */

if (!defined('OPENFRAME')) {
    http_response_code(403);
    exit('Direct access is not allowed.');
}

/**
 * Registered in-process listeners (persist only for the request).
 *
 * @var array<string,array<callable>>
 */
$GLOBALS['of_event_listeners'] = array();

/**
 * Register a listener for an event.
 *
 *   business_on('business.record.created', function ($context) { ... });
 *
 * @param string   $event
 * @param callable $listener  receives the context array
 * @return void
 */
function business_on($event, callable $listener)
{
    if (!isset($GLOBALS['of_event_listeners'][$event])) {
        $GLOBALS['of_event_listeners'][$event] = array();
    }
    $GLOBALS['of_event_listeners'][$event][] = $listener;
}

/**
 * Fire an event: runs registered listeners synchronously.
 *
 * @param string $event
 * @param array  $context
 * @return void
 */
function business_event($event, array $context = array())
{
    if (isset($GLOBALS['of_event_listeners'][$event])) {
        foreach ($GLOBALS['of_event_listeners'][$event] as $listener) {
            call_user_func($listener, $context);
        }
    }
}
