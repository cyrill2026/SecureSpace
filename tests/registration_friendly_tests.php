<?php
declare(strict_types=1);
if (PHP_SAPI!=='cli') {http_response_code(403); exit('Forbidden');}
require_once dirname(__DIR__).'/app/config.php';
require_once dirname(__DIR__).'/app/helpers.php';
require_once dirname(__DIR__).'/app/security.php';
require_once dirname(__DIR__).'/app/final_auth.php';
$_SESSION=[];$pass=0;$fail=0;
function assert_v4(bool $ok,string $name):void {global $pass,$fail;echo ($ok?'PASS':'FAIL')." - $name\n"; $ok?$pass++:$fail++;}
foreach (['09171234567','0917 123 4567','+63 917 123 4567','639171234567','917-123-4567','(0917) 123 4567'] as $item)
 assert_v4(normalize_mobile_registration($item)==='09171234567','Flexible mobile '.$item);
foreach(['','not-a-number','123'] as $item) assert_v4(normalize_mobile_registration($item)===null,'Optional or invalid mobile ignored');
foreach(["D'Souza",'Anne-Marie','de la Cruz','José','M.','ño'] as $item){try{validate_name_field($item,'Family Name');assert_v4(true,'Flexible name '.$item);}catch(DomainException){assert_v4(false,'Flexible name '.$item);}}
assert_v4(registration_password_valid('abcdefgh'),'8-character signup passwords allowed');
assert_v4(registration_password_valid('No Special Characters Needed'),'Password complexity not required for signup');
assert_v4(!registration_password_valid('short'),'Passwords shorter than eight refused');
assert_v4(normalize_security_answer('  My   School ') === 'my school','Recover answers normalize case and spacing');
assert_v4(!securespace_local_demo(),'No localhost bypass on CLI without request context');
$_SERVER['REMOTE_ADDR']='127.0.0.1';$_SERVER['HTTP_HOST']='localhost:8000';
assert_v4(securespace_local_demo(),'Localhost and local peer enable demo flow');
$_SERVER['REMOTE_ADDR']='192.168.1.50';
assert_v4(!securespace_local_demo(),'Remote peer cannot use password-only demo flow');
$_SERVER['REMOTE_ADDR']='127.0.0.1';$_SERVER['HTTP_HOST']='example.com';
assert_v4(!securespace_local_demo(),'Non-local host cannot use password-only demo flow');
assert_v4(function_exists('encrypt_mobile'),'Encryption helper available');
assert_v4(str_contains(file_get_contents(dirname(__DIR__).'/app/final_auth.php'),"password_verify(\$pass,\$u['password_hash'])"),'Existing password hashes verified unchanged');
echo "\n$pass passed, $fail failed.\n";exit($fail?1:0);
