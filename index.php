<?php
// index.php - Main routing gateway for the application

declare(strict_types=1);

require_once __DIR__ . '/notes/functions/note_security.php';

if (!empty($_SESSION['logged_in']) && !empty($_SESSION['user_id'])) {
    header('Location: /mainapp/dashbord.php');
} else {
    header('Location: /login.php');
}
exit;
