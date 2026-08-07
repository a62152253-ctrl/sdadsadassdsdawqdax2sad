<?php
// forgot-password.php - Secure password reset via recovery code

declare(strict_types=1);

require_once __DIR__ . '/notes/functions/note_security.php';
require_once __DIR__ . '/notes/functions/ForgotPasswordController.php';

// Redirect to dashboard if already logged in
if (!empty($_SESSION['logged_in'])) {
    header('Location: /mainapp/dashbord.php');
    exit;
}

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // CSRF Protection
    $postedToken = $_POST['csrf_token'] ?? '';
    if (!validate_csrf_token($postedToken)) {
        $error = 'Nieprawidłowy token CSRF. Spróbuj ponownie.';
    } else {
        $controller = new ForgotPasswordController();
        $result = $controller->reset();

        if ($result['success']) {
            $success = 'Hasło zostało pomyślnie zresetowane! Możesz się teraz zalogować.';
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
    <title>Resetuj hasło — NOVA</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="style.css">
    <style>
        .success-msg {
            margin-bottom: 20px;
            padding: 12px 14px;
            color: #8efca5;
            background: rgba(62, 207, 142, 0.08);
            border: 1px solid rgba(62, 207, 142, 0.2);
            border-radius: 10px;
            font-size: 13px;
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

        <!-- RESET FORM COLUMN -->
        <div class="login-section">
            <div class="login-card">
                <div class="login-header">
                    <h2>Odzyskaj hasło</h2>
                    <p>Wprowadź swój login, kod odzyskiwania oraz nowe hasło, aby odzyskać dostęp do konta.</p>
                </div>

                <?php if ($error): ?>
                    <div class="error">
                        <?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?>
                    </div>
                <?php endif; ?>

                <?php if ($success): ?>
                    <div class="success-msg">
                        <?= htmlspecialchars($success, ENT_QUOTES, 'UTF-8') ?>
                    </div>
                    <a class="btn-link" href="login.php" style="display: block; text-decoration: none;">
                        <button type="button" onclick="window.location.href='login.php'">Przejdź do logowania</button>
                    </a>
                <?php else: ?>
                    <form method="post" action="forgot-password.php" class="login-form">
                        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">

                        <div class="input-group">
                            <label for="username">Login</label>
                            <input type="text" id="username" name="username" required placeholder="Twój login" value="<?= htmlspecialchars($_POST['username'] ?? '', ENT_QUOTES, 'UTF-8') ?>">
                        </div>

                        <div class="input-group">
                            <label for="recovery_code">Kod odzyskiwania</label>
                            <input type="text" id="recovery_code" name="recovery_code" required placeholder="NOVA-XXXX-XXXX" value="<?= htmlspecialchars($_POST['recovery_code'] ?? '', ENT_QUOTES, 'UTF-8') ?>">
                        </div>

                        <div class="input-group">
                            <label for="new_password">Nowe hasło</label>
                            <input type="password" id="new_password" name="new_password" required placeholder="Min. 6 znaków" minlength="6">
                        </div>

                        <div class="input-group">
                            <label for="confirm_password">Potwierdź nowe hasło</label>
                            <input type="password" id="confirm_password" name="confirm_password" required placeholder="Powtórz nowe hasło" minlength="6">
                        </div>

                        <button type="submit">
                            Resetuj hasło <span class="arrow">→</span>
                        </button>
                    </form>

                    <div class="divider">lub</div>

                    <div class="register">
                        Pamiętasz hasło? <a href="login.php">Zaloguj się</a>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</body>
</html>
