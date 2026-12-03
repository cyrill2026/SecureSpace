<?php
declare(strict_types=1);

// Command-line only: never accessible from a browser.
if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit('Page Not Found');
}

require_once dirname(__DIR__) . '/app/bootstrap.php';

echo "SecureSpace - Administrator Security Questions\n";
echo "----------------------------------------------\n";

$username = trim(readline('Administrator username: '));

$stmt = db()->prepare(
    "SELECT id, username, password_hash, role, status
     FROM users
     WHERE username = ?
     LIMIT 1"
);
$stmt->execute([$username]);
$admin = $stmt->fetch(PDO::FETCH_ASSOC);

if (
    !$admin ||
    $admin['role'] !== 'admin' ||
    $admin['status'] !== 'active'
) {
    exit("Administrator account not found or inactive.\n");
}

echo "Verify your administrator password.\n";

echo "Password (input will be visible): ";
$password = rtrim(fgets(STDIN), "\r\n");

if (!password_verify($password, $admin['password_hash'])) {
    exit("Administrator verification failed.\n");
}

unset($password);

$questions = [
    7 => 'What was the name of your elementary school?',
    2 => 'Who was your best friend in elementary school?',
    4 => "What is your mother's maiden first name?"
];

$answers = [];

foreach ($questions as $number => $question) {
    echo "\nQ{$number}: {$question}\n";

    while (true) {
        $answer = trim(readline('Your answer: '));

        if (
            strlen($answer) >= 2 &&
            strlen($answer) <= 50 &&
            preg_match('/^[A-Za-z]+(?: [A-Za-z]+)*$/D', $answer)
        ) {
            $answers[$number] = password_hash(
                strtolower($answer),
                PASSWORD_DEFAULT
            );
            break;
        }

        echo "Use 2-50 letters and single spaces only.\n";
    }
}

$pdo = db();

try {
    $pdo->beginTransaction();

    $stmt = $pdo->prepare(
        "INSERT INTO security_answers
         (user_id, question_number, answer_hash)
         VALUES (?, ?, ?)
         ON DUPLICATE KEY UPDATE answer_hash = VALUES(answer_hash)"
    );

    foreach ($answers as $number => $hash) {
        $stmt->execute([
            (int)$admin['id'],
            $number,
            $hash
        ]);
    }

    $pdo->commit();

    echo "\nSUCCESS: Three security answers saved securely.\n";
    echo "You may now test Forgot Password.\n";

} catch (Throwable $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }

    error_log($e->getMessage());
    exit("FAILED: Could not save security answers.\n");
}
