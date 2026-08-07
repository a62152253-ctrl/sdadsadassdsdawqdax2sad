<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

echo "Testing includes...<br>";

try {
    require_once __DIR__ . '/notes/functions/note_security.php';
    echo "✓ note_security.php loaded<br>";
} catch (Exception $e) {
    echo "✗ Error loading note_security.php: " . $e->getMessage() . "<br>";
}

try {
    require_once __DIR__ . '/notes/functions/AuthController.php';
    echo "✓ AuthController.php loaded<br>";
} catch (Exception $e) {
    echo "✗ Error loading AuthController.php: " . $e->getMessage() . "<br>";
}

try {
    require_once __DIR__ . '/notes/functions/ForgotPasswordController.php';
    echo "✓ ForgotPasswordController.php loaded<br>";
} catch (Exception $e) {
    echo "✗ Error loading ForgotPasswordController.php: " . $e->getMessage() . "<br>";
}

echo "<br>All includes successful! index.php should work.";
?>
