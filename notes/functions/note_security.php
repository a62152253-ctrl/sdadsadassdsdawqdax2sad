<?php
// notes/functions/note_security.php
// Security mechanisms for safe sessions, CSRF, and user authorization validation.

declare(strict_types=1);

// Configure secure session parameters before starting session
if (session_status() === PHP_SESSION_NONE) {
    ini_set('session.cookie_httponly', '1');
    ini_set('session.cookie_use_only_cookies', '1');
    ini_set('session.cookie_path', '/');

    // In local dev without HTTPS, setting cookie_secure might break session. Let's make it conditional or secure.
    $isSecure = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || ($_SERVER['SERVER_PORT'] == 443);
    ini_set('session.cookie_secure', $isSecure ? '1' : '0');
    ini_set('session.cookie_samesite', 'Lax');

    $host = strtolower($_SERVER['HTTP_HOST'] ?? '');
    $host = preg_replace('/:\d+$/', '', $host);
    if ($host === 'searchpoint.pl' || $host === 'www.searchpoint.pl') {
        ini_set('session.cookie_domain', '.searchpoint.pl');
    }

    session_start();
}

// Regenerate session ID periodically to prevent session fixation
if (!isset($_SESSION['last_regeneration'])) {
    session_regenerate_id(true);
    $_SESSION['last_regeneration'] = time();
} elseif (time() - $_SESSION['last_regeneration'] > 1800) { // regenerate every 30 mins
    session_regenerate_id(true);
    $_SESSION['last_regeneration'] = time();
    $_SESSION['csrf_token'] = null; // Force new CSRF token on regeneration
}

/**
 * Validate that the user is logged in, otherwise redirect.
 */
function enforce_login(): void {
    if (empty($_SESSION['logged_in']) || empty($_SESSION['user_id'])) {
        header('Location: /register.php');
        exit;
    }
}

/**
 * Generate a CSRF token if one doesn't exist, and return it.
 */
function get_csrf_token(): string {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

/**
 * Rotate CSRF token after state change (login/register/password reset)
 */
function rotate_csrf_token(): void {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

/**
 * Validate a posted CSRF token. Returns true if valid, false otherwise.
 */
function validate_csrf_token(string $token): bool {
    $sessionToken = $_SESSION['csrf_token'] ?? '';
    if (empty($sessionToken) || empty($token)) {
        return false;
    }
    return hash_equals($sessionToken, $token);
}

/**
 * Sanitize output to prevent XSS.
 */
function xss_clean(string $data): string {
    return htmlspecialchars($data, ENT_QUOTES, 'UTF-8');
}

/**
 * Clean rich text content to prevent Stored XSS while preserving formatting tags.
 */
function clean_rich_text(?string $html): string {
    if ($html === null) {
        return '';
    }

    // Remove scripts, styles, iframes, etc.
    $html = preg_replace('/<script\b[^>]*>(.*?)<\/script>/is', '', $html);
    $html = preg_replace('/<style\b[^>]*>(.*?)<\/style>/is', '', $html);
    $html = preg_replace('/<iframe\b[^>]*>(.*?)<\/iframe>/is', '', $html);
    $html = preg_replace('/<object\b[^>]*>(.*?)<\/object>/is', '', $html);
    $html = preg_replace('/<embed\b[^>]*>(.*?)<\/embed>/is', '', $html);

    // Remove event handlers like onload, onclick, onerror, etc.
    $html = preg_replace('/\bon[a-z]+\s*=\s*("[^"]*"|\'[^\']*\'|[^\s>]*)/i', '', $html);

    // Remove javascript: URLs inside href or src
    $html = preg_replace('/\bhref\s*=\s*["\']\s*javascript:[^"\']*["\']/i', 'href="#"', $html);
    $html = preg_replace('/\bsrc\s*=\s*["\']\s*javascript:[^"\']*["\']/i', 'src="#"', $html);

    // Whitelist only safe tags
    $allowed_tags = '<b><i><u><s><a><ul><li><strong><em><p><br><span><div><h1><h2><h3><h4><h5><h6>';
    return strip_tags($html, $allowed_tags);
}
?>
