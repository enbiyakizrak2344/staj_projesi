<?php
// Basit güvenlik yardımcıları: güvenlik başlıkları, oturum sertleştirme, CSRF

function security_session_bootstrap(): void {
    // Cookie ve oturum ayarları (yalnızca oturum başlamadan ÖNCE)
    if (session_status() !== PHP_SESSION_ACTIVE) {
        if (PHP_SAPI !== 'cli') {
            $isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || (isset($_SERVER['SERVER_PORT']) && $_SERVER['SERVER_PORT'] == 443);
            @ini_set('session.use_strict_mode', '1');
            @ini_set('session.use_only_cookies', '1');
            @ini_set('session.cookie_httponly', '1');
            @ini_set('session.cookie_secure', $isHttps ? '1' : '0');
            // PHP 7.3+ için SameSite
            if (function_exists('session_set_cookie_params')) {
                $params = session_get_cookie_params();
                $params['httponly'] = true;
                $params['secure'] = $isHttps;
                if (!isset($params['samesite'])) { $params['samesite'] = 'Lax'; }
                @session_set_cookie_params($params);
            }
        }
        @session_start();
    }
}

function security_headers(): void {
    if (headers_sent()) return;
    header('X-Frame-Options: SAMEORIGIN');
    header('X-Content-Type-Options: nosniff');
    header('Referrer-Policy: same-origin');
    header("Permissions-Policy: geolocation=(self), camera=(), microphone=(), fullscreen=*");
    header('Cross-Origin-Opener-Policy: same-origin');
    header('Cross-Origin-Resource-Policy: same-origin');
}

function csrf_token(): string {
    if (session_status() !== PHP_SESSION_ACTIVE) { @session_start(); }
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function csrf_validate(): bool {
    if (session_status() !== PHP_SESSION_ACTIVE) { @session_start(); }
    $sent = $_POST['csrf_token'] ?? '';
    $real = $_SESSION['csrf_token'] ?? '';
    return $sent && $real && hash_equals($real, $sent);
}
