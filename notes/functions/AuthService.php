<?php
// notes/functions/AuthService.php
// Service handling authentication, registration, recovery codes, and safe database mutations.

declare(strict_types=1);

require_once __DIR__ . '/../../db.php';

class AuthService {
    private PDO $pdo;
    private const RATE_LIMIT_WINDOW = 300; // 5 minutes
    private const RATE_LIMIT_MAX_ATTEMPTS = 5;

    public function __construct() {
        $this->pdo = getPDO();
    }

    /**
     * Check rate limit for login attempts
     */
    private function checkRateLimit(string $identifier, string $type): bool {
        $key = "ratelimit_{$type}_{$identifier}";
        $attempts = $_SESSION[$key] ?? ['count' => 0, 'first_attempt' => time()];
        $now = time();

        // Reset if window expired
        if ($now - $attempts['first_attempt'] > self::RATE_LIMIT_WINDOW) {
            $_SESSION[$key] = ['count' => 0, 'first_attempt' => $now];
            return true;
        }

        // Check if exceeded
        if ($attempts['count'] >= self::RATE_LIMIT_MAX_ATTEMPTS) {
            return false;
        }

        // Increment counter
        $attempts['count']++;
        $_SESSION[$key] = $attempts;
        return true;
    }

    /**
     * Authenticates a user securely.
     */
    public function authenticate(string $username, string $password): ?array {
        $username = strtolower(trim($username));

        // Rate limiting
        if (!$this->checkRateLimit($username, 'login')) {
            error_log("Rate limit exceeded for login attempt: {$username}");
            return null;
        }

        try {
            $stmt = $this->pdo->prepare('SELECT id, username, password_hash FROM users WHERE LOWER(username) = :username');
            $stmt->execute([':username' => $username]);
            $user = $stmt->fetch();

            if ($user && password_verify($password, $user['password_hash'])) {
                // Clear rate limit on success
                unset($_SESSION["ratelimit_login_{$username}"]);
                return $user;
            }
        } catch (PDOException $e) {
            error_log('Authentication service failure: ' . $e->getMessage());
        }
        return null;
    }

    /**
     * Registers a new user and generates a recovery code.
     * Returns array with [success, errors, recovery_code, user_id]
     */
    public function registerUser(string $username, string $password): array {
        $username = strtolower(trim($username));

        try {
            // Check uniqueness (case-insensitive)
            $stmt = $this->pdo->prepare('SELECT id FROM users WHERE LOWER(username) = :username');
            $stmt->execute([':username' => $username]);
            if ($stmt->fetch()) {
                return ['success' => false, 'errors' => ['Nazwa użytkownika jest już zajęta.']];
            }

            // Generate user-friendly safe recovery code (e.g. NOVA-XXXX-XXXX)
            $chars = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ0123456789';
            $p1 = '';
            $p2 = '';
            for ($i = 0; $i < 4; $i++) {
                $p1 .= $chars[random_int(0, strlen($chars) - 1)];
                $p2 .= $chars[random_int(0, strlen($chars) - 1)];
            }
            $rawRecoveryCode = "NOVA-{$p1}-{$p2}";
            $recoveryHash = password_hash($rawRecoveryCode, PASSWORD_DEFAULT);

            // Hash password
            $passwordHash = password_hash($password, PASSWORD_DEFAULT);

            // Insert user with transaction safety
            $this->pdo->beginTransaction();

            $stmtInsert = $this->pdo->prepare('INSERT INTO users (username, password_hash, recovery_hash) VALUES (:username, :password_hash, :recovery_hash)');
            $stmtInsert->execute([
                ':username' => $username,
                ':password_hash' => $passwordHash,
                ':recovery_hash' => $recoveryHash
            ]);

            $userId = (int)$this->pdo->lastInsertId();
            $this->pdo->commit();

            return [
                'success' => true,
                'user_id' => $userId,
                'recovery_code' => $rawRecoveryCode
            ];

        } catch (PDOException $e) {
            $this->pdo->rollBack();
            error_log('Registration service failure: ' . $e->getMessage());
            return ['success' => false, 'errors' => ['Błąd serwera. Spróbuj ponownie później.']];
        }
    }

    /**
     * Resets password using the unique recovery code.
     */
    public function resetPasswordWithRecoveryCode(string $username, string $recoveryCode, string $newPassword): bool {
        $username = strtolower(trim($username));

        // Rate limiting for password reset
        if (!$this->checkRateLimit($username, 'reset')) {
            error_log("Rate limit exceeded for password reset: {$username}");
            return false;
        }

        try {
            // Retrieve recovery hash
            $stmt = $this->pdo->prepare('SELECT id, recovery_hash FROM users WHERE LOWER(username) = :username');
            $stmt->execute([':username' => $username]);
            $user = $stmt->fetch();

            if (!$user || empty($user['recovery_hash'])) {
                return false;
            }

            // Verify recovery code
            if (!password_verify($recoveryCode, $user['recovery_hash'])) {
                return false;
            }

            // Update password and invalidate recovery code
            $newPasswordHash = password_hash($newPassword, PASSWORD_DEFAULT);

            $this->pdo->beginTransaction();

            $stmtUpdate = $this->pdo->prepare('UPDATE users SET password_hash = :pass_hash, recovery_hash = NULL WHERE id = :id');
            $result = $stmtUpdate->execute([
                ':pass_hash' => $newPasswordHash,
                ':id' => $user['id']
            ]);

            $this->pdo->commit();

            // Clear rate limit on success
            unset($_SESSION["ratelimit_reset_{$username}"]);

            return $result;

        } catch (PDOException $e) {
            $this->pdo->rollBack();
            error_log('Password reset service failure: ' . $e->getMessage());
            return false;
        }
    }
}
?>
