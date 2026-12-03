<?php
declare(strict_types=1);
require __DIR__ . '/app/bootstrap.php';
try {
    if ($_SERVER['REQUEST_METHOD'] === 'POST') handle_post();
    if ($_SERVER['REQUEST_METHOD'] !== 'GET') { header('Allow: GET, POST'); http_response_code(405); render_message('Method not allowed','This request method is not supported.'); exit; }
    $page = (string)($_GET['page'] ?? 'home');
    $routes = [
        'home'=>'page_home', 'register'=>'page_register','login'=>'page_login',
        'username_available'=>'page_username_available','captcha_image'=>'page_captcha_image','verify_otp'=>'page_verify_otp','resend_otp'=>'page_resend_otp','forgot'=>'page_forgot','recovery_questions'=>'page_recovery_questions','change_password'=>'page_change_password','privacy'=>'page_privacy','security_monitor'=>'page_security_monitor','security_data'=>'page_security_data',
        'dashboard'=>'page_dashboard','facilities'=>'page_facilities','facility'=>'page_facility',
        'booking'=>'page_booking','reservations'=>'page_reservations','reservation'=>'page_reservation',
        'approvals'=>'page_approvals','manage_facilities'=>'page_manage_facilities','facility_editor'=>'page_facility_editor',
        'manage_users'=>'page_manage_users','reports'=>'page_reports','export'=>'page_export',
        'audit'=>'page_audit','profile'=>'page_profile','notifications'=>'page_notifications',
    ];
    if (!array_key_exists($page, $routes)) { http_response_code(404); render_message('Page not found','This page does not exist.'); exit; }
    $routes[$page]();
} catch (PDOException $e) {
    error_log('[SecureSpace database error] ' . $e->getMessage());
    http_response_code(503);
    /* Standalone error screen, safe even when PDO cannot connect. */
    ?><!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Database unavailable — SecureSpace</title><link rel="stylesheet" href="<?=e(asset('css/styles.css'))?>"></head><body class="public-page"><div class="ambient ambient-one"></div><div class="container message-stage"><div class="glass message-card"><h1>Database unavailable</h1><p class="muted">Start Apache and MySQL in XAMPP, import <strong>database/securespace.sql</strong> using phpMyAdmin, and check <strong>app/config.php</strong>. Make sure PHP has the pdo_mysql extension enabled.</p><a class="btn btn-primary" href="<?=e(route('home'))?>">Try again</a></div></div></body></html><?php
} catch (Throwable $e) {
    error_log('[SecureSpace unexpected error] ' . $e->getMessage());
    http_response_code(500);
    ?><!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Unexpected error — SecureSpace</title><link rel="stylesheet" href="<?=e(asset('css/styles.css'))?>"></head><body class="public-page"><div class="container message-stage"><div class="glass message-card"><h1>Something went wrong</h1><p class="muted">Please retry. If this continues, check the PHP error log in XAMPP; sensitive technical details are not shown publicly.</p><a class="btn btn-primary" href="<?=e(route('home'))?>">Return to home</a></div></div></body></html><?php
}
