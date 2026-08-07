<?php
// notes/functions/ForgotPasswordController.php
// Controller managing password resets with unique recovery codes.

declare(strict_types=1);

require_once __DIR__ . '/AuthValidator.php';
require_once __DIR__ . '/AuthService.php';

class ForgotPasswordController {
    private AuthService $authService;

    public function __construct() {
        $this->authService = new AuthService();
    }

    /**
     * Handles forgot password and recovery code reset validation.
     */
    public function reset(): array {
        $errors = AuthValidator::validateForgotPassword($_POST);
        if (!empty($errors)) {
            return ['success' => false, 'errors' => $errors];
        }

        $username = trim($_POST['username'] ?? '');
        $recoveryCode = trim($_POST['recovery_code'] ?? '');
        $newPassword = $_POST['new_password'] ?? '';

        $success = $this->authService->resetPasswordWithRecoveryCode($username, $recoveryCode, $newPassword);

        if ($success) {
            return ['success' => true];
        }

        // Return secure error messages
        return ['success' => false, 'errors' => ['Nieprawidłowy kod odzyskiwania, nazwa użytkownika lub kod został już zużyty/wygasł.']];
    }
}
?>
