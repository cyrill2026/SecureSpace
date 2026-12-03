<?php
declare(strict_types=1);
if (PHP_SAPI !== 'cli') { http_response_code(403); exit('Forbidden'); }
require_once dirname(__DIR__) . '/app/config.php';
require_once dirname(__DIR__) . '/app/helpers.php';
require_once dirname(__DIR__) . '/app/security.php';
require_once dirname(__DIR__) . '/app/actions.php';
require_once dirname(__DIR__) . '/app/pages.php';
date_default_timezone_set(APP_TIMEZONE);
$_SESSION=[];
$_SERVER['SCRIPT_NAME']='/SecureSpace_XAMPP/index.php';
$checks=0;$failures=0;
function check_test(bool $ok,string $title): void{global $checks,$failures;$checks++;if(!$ok)$failures++;echo ($ok?'PASS':'FAIL').' - '.$title."\n";}
function throws_domain(callable $f): bool {try{$f();return false;}catch(DomainException){return true;}}
$f=['opens_at'=>'07:00:00','closes_at'=>'21:00:00'];
$now=new DateTimeImmutable('now',new DateTimeZone(APP_TIMEZONE));
$start=$now->modify('+2 days')->setTime(9,0);
$end=$start->modify('+1 hour');
check_test(validate_booking_window($start->format('Y-m-d\TH:i'),$end->format('Y-m-d\TH:i'),$f)===null,'Valid one-hour daytime reservation');
check_test(validate_booking_window($start->format('Y-m-d\TH:i'),$start->format('Y-m-d\TH:i'),$f)!==null,'Reject zero-duration reservation');
check_test(validate_booking_window($start->format('Y-m-d\TH:i'),$start->modify('+10 minutes')->format('Y-m-d\TH:i'),$f)!==null,'Reject bookings shorter than 30 minutes');
check_test(validate_booking_window($start->format('Y-m-d\TH:i'),$start->modify('+9 hours')->format('Y-m-d\TH:i'),$f)!==null,'Reject bookings longer than 8 hours');
check_test(validate_booking_window($start->setTime(2,0)->format('Y-m-d\TH:i'),$start->setTime(3,0)->format('Y-m-d\TH:i'),$f)!==null,'Reject bookings outside facility hours');
check_test(validate_booking_window($start->format('Y-m-d\TH:i'),$start->modify('+1 day')->format('Y-m-d\TH:i'),$f)!==null,'Reject multi-day bookings');
check_test(validate_booking_window('2025-02-30T12:00','2025-02-30T13:00',$f)!==null,'Reject invalid calendar dates');
check_test(validate_booking_window($now->modify('-1 day')->format('Y-m-d\TH:i'),$now->format('Y-m-d\TH:i'),$f)!==null,'Reject past reservations');
check_test(validate_booking_window($now->modify('+95 days')->format('Y-m-d\TH:i'),$now->modify('+95 days +1 hour')->format('Y-m-d\TH:i'),$f)!==null,'Reject reservations too far in future');
check_test(throws_domain(fn()=>registration_rules('Alex Rivera','alex@example.com','alex','short','short')),'Reject weak passwords');
check_test(throws_domain(fn()=>registration_rules('Alex Rivera','not-email','alexname','GoodPassword123','GoodPassword123')),'Reject invalid email');
check_test(throws_domain(fn()=>registration_rules('Alex Rivera','alex@example.com','bad username','GoodPassword123','GoodPassword123')),'Reject invalid usernames');
check_test(throws_domain(fn()=>registration_rules('Alex Rivera','alex@example.com','alexname','GoodPassword123','DifferentPassword123')),'Reject unmatched password confirmation');
check_test(!throws_domain(fn()=>registration_rules('Alex Rivera','alex@example.com','alex.name','GoodPassword123','GoodPassword123')),'Accept good registration fields');
check_test(csv_safe('=SUM(1,1)')==="'=SUM(1,1)",'Escape CSV formula injection');
check_test(csv_safe('   @cmd')==="'   @cmd",'Escape whitespace-prefixed CSV formula injection');
check_test(csv_safe('Normal content')==='Normal content','Preserve normal CSV values');
check_test(e('<script>alert(1)</script>')==='&lt;script&gt;alert(1)&lt;/script&gt;','Escape HTML script content');
check_test(str_contains(route('facility',['id'=>12]),'page=facility&id=12'),'Generate safe internal navigation URL');
check_test(strlen(csrf_token())===64,'CSRF token 256-bit hex length');
check_test(hash_equals(csrf_token(),csrf_token()),'Consistent CSRF token per session');
$schema=file_get_contents(dirname(__DIR__).'/database/securespace.sql');
check_test(str_contains($schema,'ENGINE=InnoDB'),'Use transaction-capable InnoDB database tables');
check_test(str_contains($schema,'idx_res_facility_time'),'Index reservation time ranges');
check_test(str_contains(file_get_contents(dirname(__DIR__).'/app/security.php'),'PDO::ATTR_EMULATE_PREPARES => false'),'Disable emulated prepared statements');
check_test(str_contains(file_get_contents(dirname(__DIR__).'/app/actions.php'),'FOR UPDATE'),'Use transactional row locks for approval');
check_test(str_contains(file_get_contents(dirname(__DIR__).'/app/bootstrap.php'),'Content-Security-Policy'),'Send a restrictive CSP');
check_test(str_contains(file_get_contents(dirname(__DIR__).'/app/bootstrap.php'),"'httponly' => true"),'Enable HttpOnly session cookies');
echo "\n$checks checks; $failures failures.\n";exit($failures?1:0);
