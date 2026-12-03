<?php
declare(strict_types=1);
/** CLI-only in-memory test. It does not connect to or modify MySQL. */
if (PHP_SAPI !== 'cli') exit('CLI only');
ob_start();
require_once dirname(__DIR__).'/app/config.php';
class MockRedirect extends RuntimeException {}
class MockStatement extends PDOStatement {
    public function __construct(public string $sql) {}
    public function execute(?array $params = null): bool { $GLOBALS['queries'][]=['sql'=>$this->sql,'params'=>$params];return true; }
}
class MockPDO extends PDO {
    private bool $tx=false;
    public function __construct() {}
    public function beginTransaction(): bool {return $this->tx=true;}
    public function inTransaction(): bool {return $this->tx;}
    public function commit(): bool {$this->tx=false;return true;}
    public function rollBack(): bool {$this->tx=false;return true;}
    public function prepare(string $query, array $options=[]): PDOStatement|false {return new MockStatement($query);}
    public function lastInsertId(?string $name=null): string|false {return '41';}
}
$GLOBALS['mockdb']=new MockPDO();$GLOBALS['queries']=[];
function db(): PDO {return $GLOBALS['mockdb'];}
function current_user(): ?array {return null;}
function fetch_one(string $query,array $args=[]): ?array {
 if (str_contains($query,'FROM ip_blocks')) return null;
 if (str_contains($query,'SELECT * FROM users')) return $GLOBALS['existing'];
 return null;
}
function scalar(string $sql,array $p=[]): int {return 0;}
function ip_address():string {return '127.0.0.1';}
function go(string $page,array $params=[]): never {throw new MockRedirect($page);}
function flash(string $type,string $message):void {$_SESSION['flashes'][]=[$type,$message];}
function route(string $name):string {return '/index.php?page='.$name;}
require_once dirname(__DIR__).'/app/final_auth.php';
session_start();$_SERVER['HTTP_HOST']='localhost';$_SERVER['REMOTE_ADDR']='127.0.0.1';
function assert_mock(bool $ok,string $why):void {if(!$ok)throw new RuntimeException('FAIL '.$why);echo "PASS $why\n";}
$GLOBALS['existing']=[
 'id'=>23,'username'=>'existing1','email'=>'existing@example.com','password_hash'=>password_hash('OriginalPassword7!',PASSWORD_DEFAULT),
 'status'=>'active','session_version'=>1,'verified_at'=>'2026-10-01','locked_until'=>null,'failed_logins'=>0
];
$_SESSION['captcha_answer']='ABC123';$_POST=['captcha'=>'abc123','identity'=>'existing@example.com','password'=>'OriginalPassword7!'];
try {logon_final();}catch(MockRedirect $e){assert_mock($e->getMessage()==='dashboard','Legacy account logs in locally with email and existing hash');}
assert_mock(($_SESSION['user_id']??0)===23,'Original user ID preserved in session');
assert_mock(count(array_filter($GLOBALS['queries'],fn($q)=>str_contains($q['sql'],'UPDATE users SET failed_logins')))===1,'Successful login resets failed attempts');
unset($_SESSION['user_id']);$GLOBALS['existing']['verified_at']=null;
$_SESSION['captcha_answer']='ABC123';$_POST=['captcha'=>'ABC123','identity'=>'existing1','password'=>'OriginalPassword7!'];
try {logon_final();}catch(MockRedirect $e){assert_mock($e->getMessage()==='dashboard','Pending V3 account can resume login locally');}
assert_mock(count(array_filter($GLOBALS['queries'],fn($q)=>str_contains($q['sql'],'UPDATE users SET verified_at=NOW()')))===1,'Pending local account marked verified after correct password');
unset($_SESSION['user_id']);$GLOBALS['queries']=[];
$_SESSION['captcha_answer']='ABC123';
$_POST=['captcha'=>'ABC123','id_number'=>'','first_name'=>'Ana','middle_name'=>'','family_name'=>'Santos','extension_name'=>'','birthdate'=>'','street'=>'','barangay'=>'','city'=>'','province'=>'','country'=>'','zip'=>'','mobile'=>'','email'=>'ana.test@example.com','username'=>'ana-test','password'=>'abcdefgh','confirm_password'=>'abcdefgh','campus_affiliation'=>'','facility_use'=>'','primary_purpose'=>'','consent'=>'1','question_7'=>'x','question_2'=>'bff','question_4'=>'m'];
try {registration_final();}catch(MockRedirect $e){assert_mock($e->getMessage()==='login','Minimal valid registration locally redirects to login without SMTP');}
assert_mock(count(array_filter($GLOBALS['queries'],fn($q)=>str_contains($q['sql'],'INSERT INTO users(')))===1,'Registration inserts exactly one user');
$insert=array_values(array_filter($GLOBALS['queries'],fn($q)=>str_contains($q['sql'],'INSERT INTO users(')))[0];
assert_mock($insert['params'][0]===null && $insert['params'][6]===null && $insert['params'][12]===null,'ID, birthdate and mobile may remain null');
assert_mock(count(array_filter($GLOBALS['queries'],fn($q)=>str_contains($q['sql'],'INSERT INTO security_answers')))===3,'Recovery answer rows still hashed and saved');
