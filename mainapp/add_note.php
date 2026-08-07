<?php
// mainapp/add_note.php - Redirect to the modern modular notes editor to prevent duplication.

declare(strict_types=1);

require_once __DIR__ . '/../notes/functions/note_security.php';

enforce_login();

$noteId = isset($_GET['note_id']) ? (int)$_GET['note_id'] : null;
$location = '/notes/add_note.php';
if ($noteId !== null && $noteId > 0) {
    $location .= '?note_id=' . $noteId;
}

header('Location: ' . $location);
exit;
