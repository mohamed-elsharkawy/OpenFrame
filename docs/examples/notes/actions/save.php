<?php
/**
 * Notes example / Action: save
 * Create a note or update an existing one.
 */

csrf_check();

$id    = (int) input('id');
$title = input('title');
$body  = input('body');

if ($title === '') {
    flash('danger', lang('notes.title_required', 'Title is required.'));
    redirect(url('index.php?module=notes'));
}

$data = array('title' => $title, 'body' => $body, 'updated_at' => now());

if ($id > 0 && db_find('notes', $id)) {
    db_update('notes', $data, 'id = ?', array($id));
    flash('success', lang('notes.updated', 'Note updated.'));
} else {
    $data['created_at'] = now();
    db_insert('notes', $data);
    flash('success', lang('notes.created', 'Note created.'));
}

redirect(url('index.php?module=notes'));
