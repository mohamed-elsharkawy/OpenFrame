<?php
/**
 * Notes example / Action: delete
 */

csrf_check();

$id      = (int) input('id');
$deleted = db_delete('notes', 'id = ?', array($id));

flash($deleted ? 'success' : 'warning', $deleted
    ? lang('notes.deleted', 'Note deleted.')
    : lang('msg.not_found', 'Not found.'));

redirect(url('index.php?module=notes'));
