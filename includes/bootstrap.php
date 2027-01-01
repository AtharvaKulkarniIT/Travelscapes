<?php

if (session_status() !== PHP_SESSION_ACTIVE) {
    $https = isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off';
    ini_set('session.use_strict_mode', '1');
    ini_set('session.use_only_cookies', '1');
    ini_set('session.use_trans_sid', '0');
    session_set_cookie_params([
        'httponly' => true,
        'secure' => $https,
        'samesite' => 'Lax',
        'path' => '/',
    ]);
    session_start();
}

header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: strict-origin-when-cross-origin');
header('X-Frame-Options: SAMEORIGIN');

$appBaseUrl = rtrim(getenv('APP_BASE_URL') ?: '', '/');

function app_url($path = '')
{
    global $appBaseUrl;

    return $appBaseUrl . '/' . ltrim($path, '/');
}

function app_absolute_url($path = '')
{
    $baseUrl = rtrim(getenv('APP_BASE_URL') ?: '', '/');
    if ($baseUrl === '') {
        throw new RuntimeException('APP_BASE_URL must be configured for payment redirects.');
    }
    $parts = parse_url($baseUrl);
    if ($parts === false || !isset($parts['scheme'], $parts['host']) || !in_array($parts['scheme'], ['http', 'https'], true) || isset($parts['user']) || isset($parts['pass'])) {
        throw new RuntimeException('APP_BASE_URL must be a valid HTTP(S) URL.');
    }

    return $baseUrl . '/' . ltrim($path, '/');
}

function h($value)
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function csrf_token()
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }

    return $_SESSION['csrf_token'];
}

function verify_csrf()
{
    $token = isset($_POST['csrf_token']) ? (string) $_POST['csrf_token'] : '';
    if ($token === '' || !hash_equals(csrf_token(), $token)) {
        http_response_code(403);
        exit('Invalid request token.');
    }
}

function local_redirect_target($target)
{
    if (!is_string($target) || $target === '' || $target[0] !== '/' || strpos($target, '//') === 0 || preg_match('/[\r\n\\\\]/', $target)) {
        return app_url('cities.php');
    }

    $parts = parse_url($target);
    if ($parts === false || isset($parts['scheme']) || isset($parts['host']) || preg_match('/[\r\n]/', $target)) {
        return app_url('cities.php');
    }

    return $target;
}
