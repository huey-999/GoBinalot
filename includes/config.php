<?php

$server = "localhost";
$username = "root";
$password = "";
$database = "gobinalot";

// SMTP configuration for password reset emails
if (!defined('SMTP_HOST')) {
    define('SMTP_HOST', 'smtp.gmail.com');
    define('SMTP_PORT', 587);
    define('SMTP_USERNAME', 'gobinalotdev@gmail.com');
    define('SMTP_PASSWORD', 'qiyudjtvwgghmydh');
    define('SMTP_ENCRYPTION', 'tls');
    define('MAIL_FROM_EMAIL', 'gobinalotdev@gmail.com');
    define('MAIL_FROM_NAME', 'Binalot sa Bukid');
    define('DEBUG_SMTP', false);
    define('ACCOUNT_VERIFY_EXPIRE_HOURS', 24);
}

try {
    $conn = new PDO("mysql:host=$server;dbname=$database", $username, $password);
    $conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch (PDOException $e) {
    error_log('Database connection failed: ' . $e->getMessage());
    http_response_code(500);
    echo 'Database connection failed. Please try again later.';
    exit;
}

if (session_status() === PHP_SESSION_NONE) {
    // Basic session hardening
    ini_set('session.use_strict_mode', '1');
    session_set_cookie_params([
        'lifetime' => 0,
        'path' => '/',
        'secure' => (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off'),
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();

    // CSRF token per session
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
}

/**
 * Return the current CSRF token, regenerating if missing.
 */
if (!function_exists('csrfToken')) {
function csrfToken(): string
{
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}
}

/**
 * Validate a submitted CSRF token against the session token.
 */
if (!function_exists('csrfValid')) {
function csrfValid(string $token): bool
{
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
    $sessionToken = $_SESSION['csrf_token'] ?? '';
    if (empty($sessionToken) || empty($token)) {
        return false;
    }
    return hash_equals($sessionToken, $token);
}
}

/**
 * Send a JSON response and exit.
 */
if (!function_exists('jsonResponse')) {
function jsonResponse(array $data, int $status = 200): void
{
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($data);
    exit;
}
}

/**
 * Set a session toast message.
 */
if (!function_exists('setToast')) {
function setToast(string $type, string $message): void
{
    $_SESSION['toast'] = ['type' => $type, 'message' => $message];
}
}

/**
 * Require a valid CSRF token for state-changing requests.
 * Sends a JSON error for AJAX requests or redirects with a danger toast otherwise.
 */
if (!function_exists('requireCsrf')) {
function requireCsrf(bool $isAjax, string $redirect = ''): void
{
    $token = $_POST['csrf_token'] ?? '';
    if (!csrfValid($token)) {
        if ($isAjax) {
            jsonResponse(['success' => false, 'message' => 'Invalid security token.'], 400);
        }
        setToast('danger', 'Invalid security token. Please try again.');
        if ($redirect !== '') {
            header('Location: ' . $redirect);
        } elseif (isset($_SERVER['HTTP_REFERER'])) {
            header('Location: ' . $_SERVER['HTTP_REFERER']);
        } else {
            header('Location: ../gb/dashboard.php');
        }
        exit;
    }
}
}

/**
 * Render a hidden CSRF token input for HTML forms.
 */
if (!function_exists('csrfField')) {
function csrfField(): string
{
    return '<input type="hidden" name="csrf_token" value="' . htmlspecialchars(csrfToken(), ENT_QUOTES, 'UTF-8') . '">';
}
}

include_once __DIR__ . '/settings_helper.php';