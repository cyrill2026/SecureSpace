<?php
declare(strict_types=1);
/* Run on the local command line ONLY. Never expose this script as a webpage. */
if (PHP_SAPI !== 'cli') { http_response_code(403); exit('Forbidden'); }
require_once dirname(__DIR__).'/app/config.php';
require_once dirname(__DIR__).'/app/helpers.php';
require_once dirname(__DIR__).'/app/security.php';
require_once dirname(__DIR__).'/app/final_auth.php';
require_once dirname(__DIR__).'/app/actions.php';
date_default_timezone_set(APP_TIMEZONE);
$_SESSION=[];
function ask(string $label): string { echo $label; return trim((string)fgets(STDIN)); }
echo "\n===============================================\n";
echo " SecureSpace | First Administrator Setup (CLI)\n";
echo "===============================================\n";
echo "Prerequisite: import database/securespace.sql.\n";
echo "Passwords may be visible while typing in some Windows consoles.\n\n";
try {
    $pdo=db();
    $exists=(int)$pdo->query("SELECT COUNT(*) FROM users WHERE role='admin'")->fetchColumn();
    if($exists>0) { fwrite(STDERR,"An administrator already exists. Additional administrators must be added via a trusted database process.\n"); exit(1); }
    $name=ask('Full name: ');
    $email=strtolower(ask('Email: '));
    $username=strtolower(ask('Username: '));
    echo 'Password (10–72 bytes, including letters and digits): ';
    $password=rtrim((string)fgets(STDIN),"\r\n");
    echo 'Confirm password: ';
    $confirm=rtrim((string)fgets(STDIN),"\r\n");
    if (!password_valid($password) || $password!==$confirm || !preg_match('/^[A-Za-z][A-Za-z0-9]{6,16}$/D',$username)) throw new DomainException('Use a 7–17 letter/digit username and a strong matching password.');
    $pdo->prepare("INSERT INTO users(full_name,email,username,password_hash,role,status,verified_at) VALUES(?,?,?,?, 'admin','active',NOW())")
        ->execute([$name,$email,$username,password_hash($password,PASSWORD_DEFAULT)]);
    echo "\nSUCCESS: Administrator created. Sign in at http://localhost/SecureSpace_XAMPP/\n";
    echo "Keep this command-line script private and never create shared default passwords.\n";
} catch(DomainException $e){fwrite(STDERR,"VALIDATION ERROR: ".$e->getMessage()."\n");exit(1);}
catch(PDOException $e){
    error_log('[SecureSpace admin bootstrap error] '.$e->getMessage());
    fwrite(STDERR,"DATABASE ERROR: Check that MySQL is running, database is imported, and app/config.php credentials are correct.\n");exit(1);
}
