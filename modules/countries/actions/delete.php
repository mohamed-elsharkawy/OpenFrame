<?php
if (!defined('OPENFRAME')) {
    http_response_code(403);
    exit('Direct access is not allowed.');
}

if (!module_user_can_edit('countries')) {
    abort(403, lang('err.forbidden', 'You are not allowed to do that.'));
}

/**
 * OpenFrame — Module: Countries / Action: delete
 * Delete a country (cannot delete if it has cities).
 */

require_framework();
require_any_level(['superadmin', 'admin']);

csrf_check();

$id = (int) input('id');
$cityCount = db_count('cities', 'country_id = ?', array($id));

if ($cityCount > 0) {
    flash('danger', lang('countries.cannot_delete_has_cities', 'Cannot delete: country has cities.'));
} else {
    $deleted = db_delete('countries', 'id = ?', array($id));
    flash($deleted ? 'success' : 'warning', $deleted
        ? lang('countries.deleted_ok', 'Country deleted.')
        : lang('msg.not_found', 'Not found.'));
}

redirect(url('index.php?module=countries'));
