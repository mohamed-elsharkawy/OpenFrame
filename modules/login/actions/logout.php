<?php
if (!defined('OPENFRAME')) {
    http_response_code(403);
    exit('Direct access is not allowed.');
}

/**
 * OpenFrame — Module: Login / Action: logout
 * Log the current user out and redirect to the landing page.
 */

require_framework();

logout_user();
