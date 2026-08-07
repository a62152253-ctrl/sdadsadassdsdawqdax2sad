<?php
// register.php - Secure and modern user registration interface

declare(strict_types=1);

require_once __DIR__ . '/notes/functions/note_security.php';
require_once __DIR__ . '/notes/functions/AuthController.php';

$recoveryCode = $_SESSION['recovery_code'] ?? '';

// Redirect to dashboard if already logged in AND we do not need to show the recovery code
if (!empty($_SESSION['logged_in']) && empty($recoveryCode)) {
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
        $result = $authController->register();

        if ($result['success']) {
            $recoveryCode = $_SESSION['recovery_code'] ?? '';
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
    <title>Zarejestruj się — NOVA</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="style.css">
    <style>
        .code {
            margin: 20px 0;
            padding: 16px;
            background: #0c0e13;
            border: 2px dashed var(--accent);
            border-radius: 10px;
            font-family: monospace;
            font-size: 22px;
            text-align: center;
            color: white;
            letter-spacing: 2px;
        }
        .btn-link {
            text-decoration: none;
            text-align: center;
        }
    </style>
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

        <!-- REGISTRATION FORM COLUMN -->
        <div class="login-section">
            <div class="login-card">
                <?php if ($recoveryCode): ?>
                    <div class="login-header">
                        <h2>Zapisz swój kod</h2>
                        <p style="color: #8efca5;">Konto zostało utworzone pomyślnie!</p>
                        <p style="margin-top: 10px;">To jest Twój jedyny kod odzyskiwania hasła. Zapisz go w bezpiecznym miejscu. Nie będziesz mógł go odczytać później!</p>
                    </div>

                    <div class="code"><?= htmlspecialchars($recoveryCode, ENT_QUOTES, 'UTF-8') ?></div>

                    <a class="btn-link" href="/mainapp/dashbord.php" style="display: block;">
                        <button type="button" onclick="window.location.href='/mainapp/dashbord.php'">Przejdź do Dashboardu</button>
                    </a>
                <?php else: ?>
                    <div class="login-header">
                        <h2>Utwórz konto</h2>
                        <p>Zarejestruj się, aby rozpocząć tworzenie nowoczesnych notatek.</p>
                    </div>

                    <?php if ($error): ?>
                        <div class="error">
                            <?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?>
                        </div>
                    <?php endif; ?>

                    <form method="post" action="register.php" class="login-form">
                        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">

                        <div class="input-group">
                            <label for="username">Login</label>
                            <input type="text" id="username" name="username" autocomplete="username" required placeholder="Min. 3 znaki" minlength="3" value="<?= htmlspecialchars($_POST['username'] ?? '', ENT_QUOTES, 'UTF-8') ?>">
                        </div>

                        <div class="input-group">
                            <label for="password">Hasło</label>
                            <input type="password" id="password" name="password" autocomplete="new-password" required placeholder="Min. 6 znaków" minlength="6">
                        </div>

                        <div class="input-group">
                            <label for="confirm">Potwierdź hasło</label>
                            <input type="password" id="confirm" name="confirm" autocomplete="new-password" required placeholder="Powtórz hasło" minlength="6">
                        </div>

                        <button type="submit">
                            Zarejestruj się <span class="arrow">→</span>
                        </button>
                    </form>

                    <div class="divider">lub</div>

                    <div class="register">
                        Masz już konto? <a href="login.php">Zaloguj się</a>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</body>
</html>
