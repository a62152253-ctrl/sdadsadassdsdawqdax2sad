<?php
// notes/functions/AuthController.php
// Controller managing auth logins, credentials validation, and session initialization.

declare(strict_types=1);

require_once __DIR__ . '/AuthValidator.php';
require_once __DIR__ . '/AuthService.php';

class AuthController {
    private AuthService $authService;

    public function __construct() {
        $this->authService = new AuthService();
    }

    /**
     * Handles credentials verification and sets session variables safely.
     */
    public function login(): array {
        $errors = AuthValidator::validateLogin($_POST);
        if (!empty($errors)) {
            return ['success' => false, 'errors' => $errors];
        }

        $username = trim($_POST['username'] ?? '');
        $password = $_POST['password'] ?? '';

        $user = $this->authService->authenticate($username, $password);

        if ($user) {
            // Set secure session parameters
            $_SESSION['logged_in'] = true;
            $_SESSION['username'] = $user['username'];
            $_SESSION['user_id'] = (int)$user['id'];
            $_SESSION['user'] = $user['username']; // Compatibility

            // Session fixation defense + CSRF rotation
            session_regenerate_id(true);
            rotate_csrf_token();

            return ['success' => true];
        }

        // Return a secure error message that doesn't leak account existence
        return ['success' => false, 'errors' => ['Nieprawidłowy login lub hasło.']];
    }

    /**
     * Handles secure user registration.
     */
    public function register(): array {
        $errors = AuthValidator::validateRegister($_POST);
        if (!empty($errors)) {
            return ['success' => false, 'errors' => $errors];
        }

        $username = trim($_POST['username'] ?? '');
        $password = $_POST['password'] ?? '';

        $result = $this->authService->registerUser($username, $password);

        if ($result['success']) {
            // Auto-login registered user safely
            $_SESSION['logged_in'] = true;
            $_SESSION['username'] = $username;
            $_SESSION['user_id'] = $result['user_id'];
            $_SESSION['user'] = $username;

            // Session fixation defense + CSRF rotation
            session_regenerate_id(true);
            rotate_csrf_token();

            // Store recovery code in session for display on this page only
            $_SESSION['recovery_code'] = $result['recovery_code'];
        }

        return $result;
    }
}
?>
