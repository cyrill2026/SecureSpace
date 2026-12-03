<?php
declare(strict_types=1);
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/helpers.php';
require_once __DIR__ . '/security.php';
require_once __DIR__ . '/data.php';
require_once __DIR__ . '/layout.php';
require_once __DIR__ . '/final_auth.php';
require_once __DIR__ . '/actions.php';
require_once __DIR__ . '/pages.php';

date_default_timezone_set(APP_TIMEZONE);
error_reporting(E_ALL);
ini_set('display_errors', '0');
ini_set('log_errors', '1');
ini_set('session.use_strict_mode', '1');
ini_set('session.use_only_cookies', '1');
ini_set('session.cookie_httponly', '1');
$https = !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off';
$basePath = base_path();
session_name('SECURESPACESESSID');
session_set_cookie_params([
    'lifetime' => 0,
    'path' => $basePath === '' ? '/' : $basePath . '/',
    'secure' => $https,
    'httponly' => true,
    'samesite' => 'Lax',
]);
session_start();
header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: DENY');
header('Referrer-Policy: strict-origin-when-cross-origin');
header('Permissions-Policy: camera=(), microphone=(), geolocation=()');
header("Content-Security-Policy: default-src 'self'; img-src 'self' data:; script-src 'self'; style-src 'self'; font-src 'self'; connect-src 'self'; form-action 'self'; base-uri 'self'; object-src 'none'; frame-ancestors 'none'");
header('Cache-Control: private, no-store, max-age=0');

if (isset($_SESSION['user_id'])) {
    if (isset($_SESSION['last_active']) && time() - (int)$_SESSION['last_active'] > SESSION_IDLE_SECONDS) {
        unset($_SESSION['user_id'], $_SESSION['last_active']);
        session_regenerate_id(true);
        flash('warning', 'Your session timed out. Please sign in again.');
    } else {
        $_SESSION['last_active'] = time();
    }
}
