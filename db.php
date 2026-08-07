<?php
// db.php - SQLite PDO helper with environmental variables support and production configurations

/**
 * Loads .env file and populates environmental variables.
 */
function loadEnv() {
    $envFile = __DIR__ . '/.env';
    if (file_exists($envFile)) {
        $lines = file($envFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
        foreach ($lines as $line) {
            if (strpos(trim($line), '#') === 0) {
                continue;
            }
            list($name, $value) = explode('=', $line, 2);
            $name = trim($name);
            $value = trim($value);
            if (!array_key_exists($name, $_SERVER) && !array_key_exists($name, $_ENV)) {
                putenv(sprintf('%s=%s', $name, $value));
                $_ENV[$name] = $value;
                $_SERVER[$name] = $value;
            }
        }
    }
}

// Automatically load environment variables if available
loadEnv();

function getEnvVar(string $key, $default = null) {
    $val = getenv($key);
    return $val !== false ? $val : $default;
}

function getPDO() {
    $dataDir = __DIR__ . '/data';
    if (!is_dir($dataDir)) {
        mkdir($dataDir, 0755, true);
    }

    $dbRelativePath = getEnvVar('DB_PATH', 'data/database.sqlite');
    $dbPath = __DIR__ . '/' . $dbRelativePath;
    $dsn = "sqlite:" . $dbPath;

    try {
        // Production error settings: hide errors on screen, log them to log file
        $debug = getEnvVar('APP_DEBUG', 'false') === 'true';
        ini_set('display_errors', $debug ? '1' : '0');
        ini_set('display_startup_errors', $debug ? '1' : '0');
        ini_set('log_errors', '1');
        ini_set('error_log', $dataDir . '/php_errors.log');
        error_reporting(E_ALL);

        $pdo = new PDO($dsn);
        $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

        // Execute table initializations safely
        $pdo->exec("CREATE TABLE IF NOT EXISTS users (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                username TEXT UNIQUE NOT NULL,
                password_hash TEXT NOT NULL,
                recovery_hash TEXT,
                created_at DATETIME DEFAULT CURRENT_TIMESTAMP
            )");

        $pdo->exec("CREATE TABLE IF NOT EXISTS notes (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                user_id INTEGER NOT NULL,
                title TEXT NOT NULL,
                content TEXT NOT NULL,
                status TEXT DEFAULT 'Robocza',
                color TEXT DEFAULT 'blue',
                is_pinned INTEGER DEFAULT 0,
                updated_at DATETIME DEFAULT CURRENT_TIMESTAMP,
                FOREIGN KEY(user_id) REFERENCES users(id)
            )");

        $pdo->exec("CREATE TABLE IF NOT EXISTS note_versions (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                note_id INTEGER NOT NULL,
                title TEXT NOT NULL,
                content TEXT NOT NULL,
                status TEXT DEFAULT 'Robocza',
                color TEXT DEFAULT 'blue',
                is_pinned INTEGER DEFAULT 0,
                saved_at DATETIME DEFAULT CURRENT_TIMESTAMP,
                FOREIGN KEY(note_id) REFERENCES notes(id)
            )");

        // Self-healing database migrations to support existing SQLite databases
        try {
            @$pdo->exec("ALTER TABLE users ADD COLUMN recovery_hash TEXT");
        } catch (PDOException $e) {}

        try {
            @$pdo->exec("ALTER TABLE notes ADD COLUMN status TEXT DEFAULT 'Robocza'");
        } catch (PDOException $e) {}

        try {
            @$pdo->exec("ALTER TABLE notes ADD COLUMN color TEXT DEFAULT 'blue'");
        } catch (PDOException $e) {}

        try {
            @$pdo->exec("ALTER TABLE notes ADD COLUMN is_pinned INTEGER DEFAULT 0");
        } catch (PDOException $e) {}

        try {
            @$pdo->exec("ALTER TABLE note_versions ADD COLUMN status TEXT DEFAULT 'Robocza'");
        } catch (PDOException $e) {}

        try {
            @$pdo->exec("ALTER TABLE note_versions ADD COLUMN color TEXT DEFAULT 'blue'");
        } catch (PDOException $e) {}

        try {
            @$pdo->exec("ALTER TABLE note_versions ADD COLUMN is_pinned INTEGER DEFAULT 0");
        } catch (PDOException $e) {}

        $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
        return $pdo;
    } catch (PDOException $e) {
        error_log('Database connection failed: ' . $e->getMessage());
        die('Wystąpił błąd podczas połączenia z bazą danych. Spróbuj ponownie później.');
    }
}
?>
