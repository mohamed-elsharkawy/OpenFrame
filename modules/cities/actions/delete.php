<?php
if (!defined('OPENFRAME')) {
    http_response_code(403);
    exit('Direct access is not allowed.');
}

if (!module_user_can_edit('cities')) {
    abort(403, lang('err.forbidden', 'You are not allowed to do that.'));
}

/**
 * OpenFrame — Module: Cities / Action: delete
 * Delete a city.
 */

require_framework();
require_any_level(['superadmin', 'admin']);

csrf_check();

$id = (int) input('id');
$deleted = db_delete('cities', 'id = ?', array($id));
flash($deleted ? 'success' : 'warning', $deleted
    ? lang('cities.deleted_ok', 'City deleted.')
    : lang('msg.not_found', 'Not found.'));

redirect(url('index.php?module=cities'));
