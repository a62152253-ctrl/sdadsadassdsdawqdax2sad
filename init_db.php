<?php
// init_db.php - initialize SQLite database and tables using db.php as single source of truth
require_once __DIR__ . '/db.php';
$pdo = getPDO();
echo "Database initialized successfully.";
?>
