<?php
// login.php - Secure and modern user login interface

declare(strict_types=1);

require_once __DIR__ . '/notes/functions/note_security.php';
require_once __DIR__ . '/notes/functions/AuthController.php';

// Redirect to dashboard if already logged in
if (!empty($_SESSION['logged_in'])) {
    header('Location: /mainapp/dashbord.php');
    exit;
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // CSRF Protection
    $postedToken = $_POST['csrf_token'] ?? '';
    if (!validate_csrf_token($postedToken)) {
        $error = 'Nieprawidłowy token CSRF. Spróbuj ponownie.';
    } else {
        $authController = new AuthController();
        $result = $authController->login();

        if ($result['success']) {
            header('Location: /mainapp/dashbord.php');
            exit;
        } else {
            $error = implode(' ', $result['errors']);
        }
    }
}

$csrfToken = get_csrf_token();
?>
<!DOCTYPE html>
<html lang="pl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Zaloguj się — NOVA</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <div class="page">
        <!-- HERO COLUMN -->
        <div class="hero">
            <div class="hero-content">
                <div class="logo">
                    <span>◆</span> NOVA
                </div>
                <div class="hero-text">
                    <span class="small-title">KREATYWNY NOTATNIK SAAŚ</span>
                    <h1>Nowoczesne notatki. <span>Bez wysiłku.</span></h1>
                    <p class="description">
                        Bezpieczna, minimalistyczna przestrzeń do przechowywania Twoich pomysłów, list zadań i kodu. Wszystko zintegrowane w jednym, ultra-szybkim edytorze.
                    </p>
                </div>
                <div class="hero-footer">
                    <span>© 2026 NOVA Inc.</span>
                    <span>Wszystkie prawa zastrzeżone.</span>
                </div>
            </div>
        </div>

        <!-- LOGIN FORM COLUMN -->
        <div class="login-section">
            <div class="login-card">
                <div class="login-header">
                    <h2>Zaloguj się</h2>
                    <p>Zaloguj się na swoje konto, aby uzyskać dostęp do notatek.</p>
                </div>

                <?php if ($error): ?>
                    <div class="error">
                        <?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?>
                    </div>
                <?php endif; ?>

                <form method="post" action="login.php" class="login-form">
                    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">

                    <div class="input-group">
                        <label for="username">Login</label>
                        <input type="text" id="username" name="username" autocomplete="username" required placeholder="Wprowadź swój login" value="<?= htmlspecialchars($_POST['username'] ?? '', ENT_QUOTES, 'UTF-8') ?>">
                    </div>

                    <div class="input-group">
                        <div class="password-label">
                            <label for="password">Hasło</label>
                            <a href="forgot-password.php">Zapomniałeś hasła?</a>
                        </div>
                        <input type="password" id="password" name="password" autocomplete="current-password" required placeholder="Wprowadź hasło">
                    </div>

                    <button type="submit">
                        Zaloguj się <span class="arrow">→</span>
                    </button>
                </form>

                <div class="divider">lub</div>

                <div class="register">
                    Nie masz konta? <a href="register.php">Zarejestruj się</a>
                </div>
            </div>
        </div>
    </div>
</body>
</html>
