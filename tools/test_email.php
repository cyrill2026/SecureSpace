<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/app/bootstrap.php';
require_once dirname(__DIR__) . '/app/final_auth.php';

$email = readline('Enter your Gmail address: ');

try {
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        throw new RuntimeException('Invalid email address.');
    }

    send_security_mail(
        $email,
        'SecureSpace SMTP Test',
        'Congratulations! Your SecureSpace email system is working.'
    );

    echo "SUCCESS: Test email sent.\n";
} catch (Throwable $e) {
    echo "FAILED: " . $e->getMessage() . "\n";
}