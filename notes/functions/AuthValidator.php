<?php
// notes/functions/AuthValidator.php
// Input validation rules for authentication forms

declare(strict_types=1);

class AuthValidator {
    public static function validateLogin(array $data): array {
        $errors = [];
        $username = strtolower(trim($data['username'] ?? ''));
        $password = $data['password'] ?? '';

        if ($username === '') {
            $errors[] = 'Nazwa użytkownika jest wymagana.';
        }
        if ($password === '') {
            $errors[] = 'Hasło jest wymagane.';
        }

        return $errors;
    }

    public static function validateRegister(array $data): array {
        $errors = [];
        $username = strtolower(trim($data['username'] ?? ''));
        $password = $data['password'] ?? '';
        $confirm = $data['confirm'] ?? '';

        if ($username === '' || $password === '' || $confirm === '') {
            $errors[] = 'Wszystkie pola są wymagane.';
        }
        if (strlen($username) < 3) {
            $errors[] = 'Login musi mieć co najmniej 3 znaki.';
        }
        if (strlen($username) > 64) {
            $errors[] = 'Login może mieć maksymalnie 64 znaki.';
        }
        if (strlen($password) < 6) {
            $errors[] = 'Hasło musi mieć co najmniej 6 znaków.';
        }
        if (strlen($password) > 255) {
            $errors[] = 'Hasło jest za długie.';
        }
        if ($password !== $confirm) {
            $errors[] = 'Hasła nie są identyczne.';
        }

        return $errors;
    }

    public static function validateForgotPassword(array $data): array {
        $errors = [];
        $username = strtolower(trim($data['username'] ?? ''));
        $recoveryCode = trim($data['recovery_code'] ?? '');
        $newPassword = $data['new_password'] ?? '';
        $confirmPassword = $data['confirm_password'] ?? '';

        if ($username === '' || $recoveryCode === '' || $newPassword === '' || $confirmPassword === '') {
            $errors[] = 'Wszystkie pola są wymagane do odzyskania konta.';
        }
        if (strlen($newPassword) < 6) {
            $errors[] = 'Nowe hasło musi mieć co najmniej 6 znaków.';
        }
        if ($newPassword !== $confirmPassword) {
            $errors[] = 'Nowe hasła nie są identyczne.';
        }

        return $errors;
    }
}
?>
