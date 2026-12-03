<?php
declare(strict_types=1);
/** XAMPP/CLI-preview compatibility: local requests may sign in with a valid password
 * without an unavailable email service. Non-local requests still require email OTP.
 * This is deliberately limited to a loopback peer AND a localhost origin.
 */
function securespace_local_demo(): bool {
    $peer = (string)($_SERVER['REMOTE_ADDR'] ?? '');
    $host = strtolower((string)($_SERVER['HTTP_HOST'] ?? ''));
    $host = preg_replace('/:\d+$/', '', $host) ?? $host;
    return in_array($peer, ['127.0.0.1', '::1'], true)
        && in_array($host, ['localhost', '127.0.0.1', '[::1]'], true);
}
/** Establish the same authenticated session as a successfully verified login OTP. */
function finish_password_login(array $u): never {
    $uid = (int)$u['id'];
    session_regenerate_id(true);
    $_SESSION['user_id'] = $uid;
    $_SESSION['session_version'] = (int)$u['session_version'];
    $_SESSION['last_active'] = time();
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    unset($_SESSION['pending_auth'], $_SESSION['otp_delivery_pending'], $_SESSION['login_failure_hint']);
    db()->prepare('UPDATE users SET failed_logins=0, locked_until=NULL, last_login_at=NOW() WHERE id=?')->execute([$uid]);
    security_event('LOGIN_SUCCESS', (string)$u['username'], $uid);
    go('dashboard');
}

function security_event(string $event, string $typed='', ?int $uid=null, string $details=''): void {
    db()->prepare('INSERT INTO security_events(event_type,username_typed,user_id,ip_address,user_agent,details) VALUES (?,?,?,?,?,?)')->execute([$event,substr($typed,0,190),$uid,ip_address(),substr($_SERVER['HTTP_USER_AGENT']??'',0,512),substr($details,0,1000)]);
}
function captcha_check(): bool { $input=(string)($_POST['captcha']??'');$ok=isset($_SESSION['captcha_answer']) && hash_equals(strtolower((string)$_SESSION['captcha_answer']),strtolower(trim($input)));unset($_SESSION['captcha_answer']);if(!$ok)security_event('CAPTCHA_FAILED',(string)($_POST['identity']??$_POST['username']??''));return $ok; }
function page_captcha_image(): void {
    $chars='ABCDEFGHJKLMNPQRSTUVWXYZ23456789';$answer='';for($i=0;$i<6;$i++)$answer.=$chars[random_int(0,strlen($chars)-1)];$_SESSION['captcha_answer']=$answer;
    // A text-based SVG fallback keeps XAMPP registration usable even without PHP GD.
    if (!extension_loaded('gd')) {
        header('Content-Type: image/svg+xml; charset=utf-8');header('Cache-Control: private, no-store');
        $glyphs='';
        for ($i=0;$i<6;$i++) {
            $x=17+$i*28;$y=random_int(32,44);$angle=random_int(-11,11);
            $glyphs.='<text x="'.$x.'" y="'.$y.'" transform="rotate('.$angle.' '.$x.' '.$y.')" fill="#234d80" font-size="25" font-weight="700" font-family="monospace">'.$answer[$i].'</text>';
        }
        echo '<svg xmlns="http://www.w3.org/2000/svg" width="190" height="60" viewBox="0 0 190 60"><rect width="190" height="60" rx="9" fill="#eef4fa"/><path d="M1 14L183 40M8 49L190 20M11 25L180 55" stroke="#abc4dd" stroke-width="1"/>'.$glyphs.'</svg>';
        exit;
    }
    $im=imagecreatetruecolor(190,60);$bg=imagecolorallocate($im,244,247,252);imagefill($im,0,0,$bg);
    for($i=0;$i<16;$i++){ $c=imagecolorallocate($im,random_int(130,210),random_int(140,210),random_int(160,225));imageline($im,random_int(0,190),random_int(0,60),random_int(0,190),random_int(0,60),$c); }
    for($i=0;$i<6;$i++){ $c=imagecolorallocate($im,random_int(10,60),random_int(25,80),random_int(70,130));imagestring($im,5,16+$i*27,random_int(16,25),$answer[$i],$c);}
    header('Content-Type: image/png');header('Cache-Control: no-store');imagepng($im);imagedestroy($im);
}
function page_captcha_refresh(): void { header('Content-Type: text/plain'); echo 'Refresh the CAPTCHA image by reloading the page.'; }
function captcha_field(): void { echo '<div class="field full"><label>CAPTCHA <span class="req">*</span></label><img alt="Six character security code" width="190" height="60" src="'.e(route('captcha_image')).'"><p><a data-refresh-captcha href="'.e(route((string)($_GET['page']??'login'))).'">Refresh CAPTCHA</a></p><input id="register-captcha" name="captcha" required maxlength="6" autocomplete="off" placeholder="Type the characters"></div>'; }
function send_security_mail(string $to,string $subject,string $body): void {
    $path=dirname(__DIR__).'/vendor/autoload.php';if(!is_file($path))throw new RuntimeException('PHPMailer is not installed: run composer install.');require_once $path;
    $mail=new \PHPMailer\PHPMailer\PHPMailer(true);$mail->isSMTP();$mail->Host=SMTP_HOST;$mail->Port=SMTP_PORT;$mail->SMTPAuth=true;$mail->Username=SMTP_USER;$mail->Password=SMTP_PASSWORD;
    $mail->SMTPSecure=SMTP_PORT===465?\PHPMailer\PHPMailer\PHPMailer::ENCRYPTION_SMTPS:\PHPMailer\PHPMailer\PHPMailer::ENCRYPTION_STARTTLS;
    $mail->setFrom(SMTP_USER,APP_NAME);$mail->addAddress($to);$mail->isHTML(false);$mail->Subject=$subject;$mail->Body=$body;$mail->send();
}
function issue_otp(int $uid, string $purpose, bool $resend=false): void {
    $u = fetch_one('SELECT email,username FROM users WHERE id=?', [$uid]);
    if (!$u) throw new DomainException('Account not found for email verification.');
    if ($resend) {
        $last=fetch_one('SELECT sent_at FROM otp_resends WHERE user_id=? AND purpose=? ORDER BY id DESC LIMIT 1',[$uid,$purpose]);
        if ($last && strtotime($last['sent_at'])>time()-60) throw new DomainException('Wait 60 seconds before requesting another code.');
        if ((int)scalar('SELECT COUNT(*) FROM otp_resends WHERE user_id=? AND purpose=? AND sent_at >= DATE_SUB(NOW(),INTERVAL 15 MINUTE)',[$uid,$purpose]) >= 3)
            throw new DomainException('Maximum three resends per 15 minutes.');
    }
    $code=(string)random_int(100000,999999);
    $expiry=date('Y-m-d H:i:s',time()+OTP_EXPIRY_MINUTES*60);
    db()->prepare('UPDATE email_otps SET used_at=NOW() WHERE user_id=? AND purpose=? AND used_at IS NULL')->execute([$uid,$purpose]);
    db()->prepare('INSERT INTO email_otps(user_id,purpose,otp_hash,expires_at) VALUES(?,?,?,?)')->execute([$uid,$purpose,password_hash($code,PASSWORD_DEFAULT),$expiry]);
    $subject=match($purpose){'register'=>'Verify your account','login'=>'Your log-in code',default=>'Password reset code'};
    try {
        send_security_mail($u['email'],APP_NAME.' — '.$subject,"$subject\nYour six-digit code: $code\nExpires: $expiry (Philippine time)\nIf you did not request this code, ignore this email.");
    } catch (Throwable $err) {
        error_log('[SecureSpace email OTP] ' . $err->getMessage());
        throw new DomainException('Verification email is temporarily unavailable. Your account remains saved. Please ask your administrator to check email settings.');
    }
    // Do not impose resend cooldown when delivery failed.
    db()->prepare('INSERT INTO otp_resends(user_id,purpose) VALUES(?,?)')->execute([$uid,$purpose]);
    security_event('OTP_SENT',(string)$u['username'],$uid,$purpose);
}
function start_pending(int $uid,string $purpose): never {
    $_SESSION['pending_auth']=['uid'=>$uid,'purpose'=>$purpose];
    try { issue_otp($uid,$purpose); unset($_SESSION['otp_delivery_pending']); }
    catch (DomainException $e) { $_SESSION['otp_delivery_pending']=true; flash('danger',$e->getMessage()); }
    go('verify_otp');
}

function otp_action(): never
{
    $pending = $_SESSION['pending_auth'] ?? null;

    if (
        !is_array($pending) ||
        !isset($pending['uid'], $pending['purpose'])
    ) {
        go('login');
    }

    $uid = (int) $pending['uid'];
    $purpose = (string) $pending['purpose'];

    // Only allow valid OTP purposes.
    if (!in_array($purpose, ['register', 'login', 'reset'], true)) {
        unset($_SESSION['pending_auth']);
        go('login');
    }

    // Handle OTP resend.
    if (($_POST['action'] ?? '') === 'otp_resend') {
        try {
            issue_otp($uid, $purpose, true);
            unset($_SESSION['otp_delivery_pending']);
            flash('success', 'New verification code sent.');
        } catch (DomainException $e) {
            $_SESSION['otp_delivery_pending'] = true;
            flash('danger', $e->getMessage());
        }
        go('verify_otp');
    }

    $otp = trim((string) ($_POST['otp'] ?? ''));

    $row = fetch_one(
        'SELECT *
         FROM email_otps
         WHERE user_id = ?
           AND purpose = ?
           AND used_at IS NULL
         ORDER BY id DESC
         LIMIT 1',
        [$uid, $purpose]
    );

    $username = (string) scalar(
        'SELECT username FROM users WHERE id = ?',
        [$uid]
    );

    // Reject missing, expired or already cancelled OTPs.
    if (
        !$row ||
        (int) $row['attempts'] >= 3 ||
        strtotime($row['expires_at']) < time()
    ) {
        security_event('OTP_FAILED', $username, $uid, $purpose);

        throw new DomainException(
            'Incorrect, expired, or cancelled code.'
        );
    }

    // Check OTP format and hash.
    $correct = preg_match('/^[0-9]{6}$/D', $otp)
        && password_verify($otp, $row['otp_hash']);

    if (!$correct) {

        // Increment attempts first, then cancel on attempt 3.
        // Uses the incremented value in MariaDB.
        db()->prepare(
            'UPDATE email_otps
             SET attempts = attempts + 1,
                 used_at = IF(attempts >= 3, NOW(), NULL)
             WHERE id = ?
               AND used_at IS NULL
               AND attempts < 3'
        )->execute([$row['id']]);

        security_event('OTP_FAILED', $username, $uid, $purpose);

        throw new DomainException(
            'Incorrect, expired, or cancelled code.'
        );
    }

    // OTP is valid. Consume it immediately.
    $stmt = db()->prepare(
        'UPDATE email_otps
         SET used_at = NOW()
         WHERE id = ?
           AND used_at IS NULL
           AND attempts < 3
           AND expires_at >= NOW()'
    );

    $stmt->execute([$row['id']]);

    // Prevent replay if another request consumed the OTP.
    if ($stmt->rowCount() !== 1) {
        security_event('OTP_FAILED', $username, $uid, $purpose);

        throw new DomainException(
            'Incorrect, expired, or cancelled code.'
        );
    }

    unset($_SESSION['pending_auth'], $_SESSION['otp_delivery_pending']);

    // REGISTRATION VERIFICATION
    if ($purpose === 'register') {

        db()->prepare(
            'UPDATE users
             SET verified_at = NOW()
             WHERE id = ?'
        )->execute([$uid]);

        security_event('ACCOUNT_VERIFIED', $username, $uid);

        flash('success', 'Account verified. Please sign in.');
        go('login');
    }

    // PASSWORD RESET VERIFICATION
    if ($purpose === 'reset') {

        $_SESSION['reset_authorized'] = [
            'uid' => $uid,
            'time' => time()
        ];

        go('change_password');
    }

    // LOGIN VERIFICATION
    $u = fetch_one(
        'SELECT username, session_version
         FROM users
         WHERE id = ?',
        [$uid]
    );

    if (!$u) {
        go('login');
    }

    // Create authenticated session only after OTP verification.
    session_regenerate_id(true);

    $_SESSION['user_id'] = $uid;
    $_SESSION['session_version'] = (int) $u['session_version'];
    $_SESSION['last_active'] = time();
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));

    // Reset failed login counter after successful authentication.
    db()->prepare(
        'UPDATE users
         SET failed_logins = 0,
             locked_until = NULL,
             last_login_at = NOW()
         WHERE id = ?'
    )->execute([$uid]);

    security_event('LOGIN_SUCCESS', $u['username'], $uid);

    go('dashboard');
}

/* Flexible registration: existing login, password hashes, roles and DB tables remain unchanged. */
function registration_reject(string $field,string $message): never {
    $_SESSION['register_error_field']=$field;
    throw new DomainException($message);
}
function registration_input(string $key): string {
    $value=trim((string)($_POST[$key]??''));
    return preg_replace('/\s+/u',' ',$value)??$value;
}
function validate_name_field(string $value,string $label,bool $required=true): void {
    if (!$required && $value==='') return;
    $len=function_exists('mb_strlen')?mb_strlen($value,'UTF-8'):strlen($value);
    // Avoid rejecting capitalization, hyphens, accents, initials, or compound surnames.
    if ($len<1 || $len>NAME_MAX || preg_match('/[<>\x00-\x1F\x7F]/u',$value))
        registration_reject(match($label){'First Name'=>'first_name','Middle Name'=>'middle_name',default=>'family_name'},
            "$label can contain letters, spaces and punctuation, up to ".NAME_MAX.' characters.');
}
function normalize_mobile_registration(string $raw): ?string {
    $raw=trim($raw);
    if ($raw==='') return null;
    $digits=preg_replace('/\D+/','',$raw);
    if (!is_string($digits) || strlen($digits)<7 || strlen($digits)>15) return null;
    if (strlen($digits)===12 && str_starts_with($digits,'63')) return '0'.substr($digits,2);
    if (strlen($digits)===10 && str_starts_with($digits,'9')) return '0'.$digits;
    return $digits;
}
function normalize_security_answer(string $answer): string {
    $normal=preg_replace('/\s+/u',' ',trim($answer))??trim($answer);
    return function_exists('mb_strtolower')?mb_strtolower($normal,'UTF-8'):strtolower($normal);
}
function password_valid(string $p): bool {return strlen($p)>=PASSWORD_MIN&&strlen($p)<=64&&preg_match('/[A-Z]/',$p)&&preg_match('/[a-z]/',$p)&&preg_match('/\d/',$p)&&preg_match('/[^A-Za-z0-9]/',$p);}
function registration_password_valid(string $p): bool { return strlen($p)>=8 && strlen($p)<=72; }
/** Use the existing secret when available. Otherwise generate one outside htdocs.
 * A failed key setup never leaks a mobile number into the database as plaintext.
 */
function mobile_encryption_key(): ?string {
    $configured = defined('ENCRYPTION_KEY_BASE64') ? base64_decode((string)ENCRYPTION_KEY_BASE64,true) : false;
    if (is_string($configured) && strlen($configured)===32) return $configured;
    $config=(string)(getenv('SECURESPACE_CONFIG') ?: '');
    if ($config==='' || !is_file($config)) return null;
    $dir=realpath(dirname($config));
    $docroot=isset($_SERVER['DOCUMENT_ROOT'])?realpath((string)$_SERVER['DOCUMENT_ROOT']):false;
    if (!$dir) return null;
    if ($docroot && (strtolower($dir)===strtolower($docroot) || str_starts_with(strtolower($dir.DIRECTORY_SEPARATOR),strtolower(rtrim($docroot,DIRECTORY_SEPARATOR).DIRECTORY_SEPARATOR)))) return null;
    $path=$dir.DIRECTORY_SEPARATOR.'securespace-mobile.key';
    if (!is_file($path)) {
        $candidate=base64_encode(random_bytes(32));
        $handle=@fopen($path,'x');
        if ($handle!==false) {
            @chmod($path,0600);
            $ok=fwrite($handle,$candidate)===strlen($candidate);
            fclose($handle);
            if (!$ok) { @unlink($path); return null; }
        }
    }
    $saved=@file_get_contents($path);
    $key=is_string($saved)?base64_decode(trim($saved),true):false;
    return is_string($key)&&strlen($key)===32 ? $key : null;
}
function encrypt_mobile(string $plain): ?string {
    if ($plain==='') return null;
    $key=mobile_encryption_key();
    if (!$key || !function_exists('openssl_encrypt')) {
        error_log('[SecureSpace registration] Mobile details not stored: no private encryption key is available.');
        return null;
    }
    $iv=random_bytes(12);$tag='';
    $cipher=openssl_encrypt($plain,'aes-256-gcm',$key,OPENSSL_RAW_DATA,$iv,$tag);
    return is_string($cipher)?base64_encode($iv.$tag.$cipher):null;
}
function registration_final(): never {
    if (current_user()) go('dashboard');
    if (trim((string)($_POST['website']??''))!=='') go('home');
    unset($_SESSION['register_error_field']);
    $rawId=registration_input('id_number');
    $digits=preg_replace('/[\s-]+/','',$rawId);
    // Optional student ID: never reject a signup because the ID uses another format.
    $id=null;
    if ($rawId!=='' && strlen($rawId)<=9 && !preg_match('/[<>\x00-\x1F\x7F]/u',$rawId)) {
        $id=is_string($digits)&&preg_match('/^\d{8}$/D',$digits) ? substr($digits,0,4).'-'.substr($digits,4) : $rawId;
    }
    $f=registration_input('first_name');$m=registration_input('middle_name');
    $l=registration_input('family_name');$ext=registration_input('extension_name');
    validate_name_field($f,'First Name');validate_name_field($m,'Middle Name',false);validate_name_field($l,'Family Name');
    if (strlen($ext)>26) $ext=substr($ext,0,26);
    $b=registration_input('birthdate');
    $date=DateTimeImmutable::createFromFormat('!Y-m-d',$b);
    if ($b!=='' && (!$date || $date->format('Y-m-d')!==$b || $date>new DateTimeImmutable('today')))
        registration_reject('birthdate','Choose a real date that is not in the future, or leave it blank.');
    if ($b==='') $b=null;
    $addr=[];
    foreach(['street','barangay','city','province','country','zip'] as $key) {
        $v=registration_input($key);
        $addr[$key]=function_exists('mb_substr')?mb_substr($v,0,250,'UTF-8'):substr($v,0,250);
    }
    $email=strtolower(registration_input('email'));$user=registration_input('username');
    $pass=(string)($_POST['password']??'');
    if (strlen($email)>190 || !filter_var($email,FILTER_VALIDATE_EMAIL)) registration_reject('email','Enter a valid email address.');
    if (!preg_match('/^[A-Za-z0-9._-]{3,32}$/D',$user)) registration_reject('username','Use 3–32 letters, numbers, dots, underscores or hyphens.');
    if (!registration_password_valid($pass)) registration_reject('register-password','Password must be at least 8 characters.');
    if ($pass!==(string)($_POST['confirm_password']??'')) registration_reject('register-confirm','The passwords do not match.');
    $aff=registration_input('campus_affiliation');$use=registration_input('facility_use');
    if (!in_array($aff,['Student','Faculty','Staff'],true)) $aff='Student';
    if (!in_array($use,['Academic','Organization Meeting','Training','Campus Event'],true)) $use='Academic';
    $purpose=registration_input('primary_purpose');
    $purpose=function_exists('mb_substr')?mb_substr($purpose,0,150,'UTF-8'):substr($purpose,0,150);
    $mob=normalize_mobile_registration(registration_input('mobile'));
    if (empty($_POST['consent'])) registration_reject('consent','Please accept the Privacy Notice before creating your account.');
    $answers=[];
    foreach ([7,2,4] as $q) {
        $raw=registration_input('question_'.$q);
        if (strlen($raw)<1 || strlen($raw)>100 || preg_match('/[<>\x00-\x1F\x7F]/u',$raw))
            registration_reject('question_'.$q,'Please enter an answer for recovery question '.$q.'.');
        $answers[$q]=password_hash(normalize_security_answer($raw),PASSWORD_DEFAULT);
    }
    // Check CAPTCHA last so simple typos do not invalidate the image.
    if (!captcha_check()) registration_reject('register-captcha','CAPTCHA was incorrect. Use Refresh CAPTCHA and enter the new code.');
    $mobileCipher=encrypt_mobile($mob??'');
    $pdo=db();$pdo->beginTransaction();
    try {
        $pdo->prepare("INSERT INTO users(id_number,full_name,first_name,middle_name,family_name,extension_name,birthdate,address_data,email,username,password_hash,role,verified_at,campus_affiliation,mobile_cipher,facility_use,primary_purpose,consent_at) VALUES(?,?,?,?,?,?,?,?,?,?,?,'member',NULL,?,?,?,?,NOW())")
        ->execute([$id,trim($f.' '.$m.' '.$l),$f,$m,$l,$ext,$b,json_encode($addr,JSON_UNESCAPED_UNICODE),$email,$user,password_hash($pass,PASSWORD_DEFAULT),$aff,$mobileCipher,$use,$purpose]);
        $uid=(int)$pdo->lastInsertId();
        foreach($answers as $q=>$hash) $pdo->prepare('INSERT INTO security_answers(user_id,question_number,answer_hash) VALUES(?,?,?)')->execute([$uid,$q,$hash]);
        $pdo->prepare('INSERT INTO password_history(user_id,password_hash) VALUES(?,?)')->execute([$uid,password_hash($pass,PASSWORD_DEFAULT)]);
        $pdo->commit();
    } catch (PDOException $e) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        if ($e->getCode()==='23000') registration_reject('username','This username, email, or ID is already registered. Please sign in or use another.');
        throw $e;
    }
    security_event('REGISTERED',$user,$uid);
    if (securespace_local_demo()) {
        db()->prepare('UPDATE users SET verified_at=COALESCE(verified_at,NOW()) WHERE id=?')->execute([$uid]);
        flash('success','Account created! On localhost you can sign in now; live email OTP is required when deployed.');
        if ($mob!==null && $mobileCipher===null) flash('warning','Account created, but your mobile number was not saved because private encryption is not configured.');
        go('login');
    }
    if ($mob!==null && $mobileCipher===null) flash('warning','Mobile number could not be saved without encryption.');
    start_pending($uid,'register');
}

function record_account_failure(array $u, int $uid, string $detail = ''): void {
    $name = (string)$u['username'];
    $ip = ip_address();

    security_event('LOGIN_FAILED', $name, $uid, $detail);

    $fails = min(9, (int)$u['failed_logins'] + 1);

    $duration = match ($fails) {
        3 => LOCKOUT_TIER_1_SECONDS,
        6 => LOCKOUT_TIER_2_SECONDS,
        9 => LOCKOUT_TIER_3_SECONDS,
        default => 0
    };

    // Preserve the existing lockout unless a new tier is reached.
    
if ($duration > 0) {
    $lockedUntil = date('Y-m-d H:i:s', time() + $duration);

    // Remember the lockout for the visible countdown.
    $_SESSION['lockout_until'] = time() + $duration;
    $_SESSION['lockout_username'] = $name;
}
 else {
        $lockedUntil = $u['locked_until'] ?? null;
    }

    db()->prepare(
        'UPDATE users SET failed_logins=?, locked_until=? WHERE id=?'
    )->execute([$fails, $lockedUntil, $uid]);

    if ($duration > 0) {
        $tier = (int)($fails / 3);

        security_event('LOCKOUT_TIER_' . $tier, $name, $uid);

        try {
            send_security_mail(
                $u['email'],
                APP_NAME . ' — Failed sign-in attempts on your account',
                "Failed attempts: $fails\n" .
                "Date: " . date('Y-m-d H:i:s') . " PHT\n" .
                "IP: $ip\n" .
                "Browser: " . ($_SERVER['HTTP_USER_AGENT'] ?? 'unknown') . "\n" .
                "If this was not you, reset your password now: " . route('forgot')
            );

            security_event('ALERT_EMAIL_SENT', $name, $uid);
        } catch (Throwable $err) {
            error_log('Security alert delivery failed: ' . $err->getMessage());
        }
    }

    $recent = (int)scalar(
        "SELECT COUNT(*) FROM security_events
         WHERE event_type='LOGIN_FAILED'
         AND ip_address=?
         AND created_at>=DATE_SUB(NOW(), INTERVAL 10 MINUTE)",
        [$ip]
    );

    if ($recent >= IP_BLOCK_THRESHOLD) {
        db()->prepare(
            'INSERT INTO ip_blocks(ip_address,blocked_until)
             VALUES(?,DATE_ADD(NOW(),INTERVAL 10 MINUTE))
             ON DUPLICATE KEY UPDATE blocked_until=VALUES(blocked_until)'
        )->execute([$ip]);

        security_event('IP_BLOCKED', $name, $uid);
    }
}



function logon_final(): never {
    if (current_user()) go('dashboard');
    if (!captcha_check()) throw new DomainException('CAPTCHA did not match. Click Refresh CAPTCHA and try again.');
    $name=trim((string)($_POST['identity']??''));
    $pass=(string)($_POST['password']??'');
    if ($name==='' || $pass==='') throw new DomainException('Enter your username/email and password.');
    $ip=ip_address();
    $block=fetch_one('SELECT blocked_until FROM ip_blocks WHERE ip_address=?',[$ip]);
    if ($block && strtotime($block['blocked_until'])>time()) throw new DomainException('This IP is temporarily blocked. Please try again later.');
    // Backward compatibility: the earliest SecureSpace build accepted email OR username.
    $u=fetch_one('SELECT * FROM users WHERE username=? OR email=? LIMIT 1',[$name,$name]);
    if ($u && !empty($u['locked_until']) && strtotime($u['locked_until'])>time())
        throw new DomainException('This account is temporarily locked. Please try again shortly.');
    $valid=$u && $u['status']==='active' && password_verify($pass,$u['password_hash']);
    if (!$valid) {
        if ($u) record_account_failure($u,(int)$u['id']);
        else {
            security_event('LOGIN_FAILED',$name);
            $recent=(int)scalar("SELECT COUNT(*) FROM security_events WHERE event_type='LOGIN_FAILED' AND ip_address=? AND created_at>=DATE_SUB(NOW(),INTERVAL 10 MINUTE)",[$ip]);
            if ($recent>=IP_BLOCK_THRESHOLD) {
                db()->prepare('INSERT INTO ip_blocks(ip_address,blocked_until) VALUES(?,DATE_ADD(NOW(),INTERVAL 10 MINUTE)) ON DUPLICATE KEY UPDATE blocked_until=VALUES(blocked_until)')->execute([$ip]);
                security_event('IP_BLOCKED',$name);
            }
        }
        $_SESSION['login_failure_hint']=min(2,(int)($_SESSION['login_failure_hint']??0)+1);
        throw new DomainException('Invalid username/email or password.');
    }
    unset($_SESSION['login_failure_hint']);
    // On XAMPP localhost, support old accounts and pending accounts without requiring SMTP.
    // Outside localhost, original email verification remains required.
    if (securespace_local_demo()) {
        if (empty($u['verified_at'])) {
            db()->prepare('UPDATE users SET verified_at=NOW() WHERE id=? AND verified_at IS NULL')->execute([(int)$u['id']]);
            security_event('LOCAL_DEMO_VERIFIED',(string)$u['username'],(int)$u['id']);
        }
        finish_password_login($u);
    }
    if (empty($u['verified_at'])) start_pending((int)$u['id'],'register');
    start_pending((int)$u['id'],'login');
}

function forgot_final(): never {if(!captcha_check())throw new DomainException('CAPTCHA did not match.');$name=trim((string)($_POST['identity']??''));$u=fetch_one('SELECT id,username,locked_until FROM users WHERE username=?',[$name]);if(!$u){flash('success','If the account is eligible, the recovery process continues.');go('login');}if($u['locked_until']&&strtotime($u['locked_until'])>time())throw new DomainException('Please try again later.');$_SESSION['forgot_uid']=(int)$u['id'];security_event('RESET_REQUESTED',$name,(int)$u['id']);go('recovery_questions');}
function recover_final(): never {$uid=(int)($_SESSION['forgot_uid']??0);if(!$uid)go('forgot');$q=(int)($_POST['question']??0);if(!in_array($q,[7,2,4],true))throw new DomainException('Choose one of your registered questions.');$a=trim((string)($_POST['answer']??''));if($a!==(string)($_POST['answer_confirm']??''))throw new DomainException('Security answers do not match.');$row=fetch_one('SELECT answer_hash FROM security_answers WHERE user_id=? AND question_number=?',[$uid,$q]);if(!$row||!password_verify(normalize_security_answer($a),$row['answer_hash'])){$user=fetch_one('SELECT username,email,failed_logins FROM users WHERE id=?',[$uid]);record_account_failure($user,$uid,'Incorrect recovery answer');throw new DomainException('The recovery answer was incorrect.');}unset($_SESSION['forgot_uid']);start_pending($uid,'reset');}
function change_final(): never {$auth=$_SESSION['reset_authorized']??null;if(!$auth||time()-$auth['time']>600)go('forgot');$uid=(int)$auth['uid'];$p=(string)($_POST['password']??'');if($p!==($_POST['confirm_password']??''))throw new DomainException('Mismatch Password.');if(!password_valid($p))throw new DomainException('Password is too weak.');$history=fetch_all('SELECT password_hash FROM password_history WHERE user_id=? ORDER BY id DESC LIMIT 3',[$uid]);foreach($history as $h)if(password_verify($p,$h['password_hash']))throw new DomainException('You cannot reuse a recent password.');$hash=password_hash($p,PASSWORD_DEFAULT);$pdo=db();$pdo->beginTransaction();try{$pdo->prepare('UPDATE users SET password_hash=?,session_version=session_version+1,failed_logins=0,locked_until=NULL WHERE id=?')->execute([$hash,$uid]);$pdo->prepare('INSERT INTO password_history(user_id,password_hash) VALUES(?,?)')->execute([$uid,$hash]);$pdo->commit();}catch(Throwable $e){$pdo->rollBack();throw $e;}unset($_SESSION['reset_authorized']);$u=fetch_one('SELECT email,username FROM users WHERE id=?',[$uid]);send_security_mail($u['email'],APP_NAME.' — Your password was changed','Your password was changed. If this was not you, reset your password now: '.route('forgot'));security_event('PASSWORD_CHANGED',$u['username'],$uid);flash('success','Successfully Change Password.');go('login');}
function simple_form(string $title,string $action,string $contents): void {render_header($title);echo '<section class="auth-stage container"><div class="auth-card glass"><h1>'.e($title).'</h1>';form_open($action);echo $contents.'<button class="btn btn-primary btn-block" type="submit">Continue</button></form></div></section>';render_footer();}
function page_verify_otp():void {
    if(empty($_SESSION['pending_auth'])) go('login');
    $deliveryPending = !empty($_SESSION['otp_delivery_pending']);
    render_header('Email verification'); ?>
<section class="container auth-stage auth-otp-stage">
    <div class="otp-showcase"><span class="auth-kicker"><span class="auth-kicker-dot"></span> ONE LAST SECURITY CHECK</span><h1>Almost<br><span>there.</span></h1><p>You're one verification away from your protected SecureSpace workspace.</p><div class="otp-illustration" aria-hidden="true"><div class="otp-illustration-ring ring-a"></div><div class="otp-illustration-ring ring-b"></div><div class="otp-illustration-mail"><?=icon('lock',50)?></div><span class="otp-spark otp-spark-a"></span><span class="otp-spark otp-spark-b"></span></div><div class="showcase-benefits"><div><?=icon('shield',18)?> Private by design</div><div><?=icon('check',18)?> Secure verification</div></div></div>
    <div class="auth-card glass auth-otp-card"><div class="otp-card-icon"><?=icon('lock',29)?></div><span class="auth-kicker">STEP 02 OF 03 · VERIFY IDENTITY</span><h2><?=$deliveryPending ? 'Email <span>not sent.</span>' : 'Check your <span>inbox.</span>'?></h2><p class="auth-description"><?=$deliveryPending ? 'The email service is unavailable. Your account details are preserved; use Resend OTP after the administrator fixes email.' : 'We sent a six-digit verification code to your registered email address. Enter the code below to continue.'?></p>
        <div class="otp-progress"><span class="done"></span><span class="active"></span><span></span></div>
        <?php if (!$deliveryPending): ?>
        <?php form_open('otp_verify'); ?>
        <div class="field otp-field"><label for="otp-code">6-digit verification code <span class="req">*</span></label><input id="otp-code" class="otp-code-input" name="otp" pattern="[0-9]{6}" required maxlength="6" minlength="6" inputmode="numeric" autocomplete="one-time-code" placeholder="••••••" aria-describedby="otp-expiry"><small id="otp-expiry">Code expires in <?=OTP_EXPIRY_MINUTES?> minutes. After three incorrect attempts, request a new code.</small></div>
        <button class="btn btn-primary btn-block auth-continue" type="submit">Verify & continue <?=icon('arrow',19)?></button></form>
        <?php endif; ?>
        <div class="otp-resend-line">Didn't receive the code? <a href="<?=e(route('resend_otp'))?>">Resend OTP <?=icon('arrow',14)?></a></div><div class="auth-security-note"><?=icon('shield',15)?> Your verification code is never stored in plain text</div>
    </div>
</section>
<?php render_footer(); }
function page_forgot():void {render_header('Forgot Password');echo '<section class="container auth-stage"><div class="glass auth-card"><h1>Forgot Password</h1>';form_open('forgot_final');echo '<label>Username *</label><input name="identity" required>';captcha_field();echo '<button class="btn btn-primary" type="submit">Continue</button></form></div></section>';render_footer();}
function page_recovery_questions():void {if(empty($_SESSION['forgot_uid']))go('forgot');render_header('Security question');echo '<section class="container auth-stage"><div class="glass auth-card"><h1>Choose the following question</h1>';form_open('recover_final');echo '<select name="question"><option value="7">What was the name of your elementary school?</option><option value="2">Who was your best friend in elementary school?</option><option value="4">What is your mother\'s maiden first name?</option></select><label>Your Answer *</label><input required name="answer"><label>Re-enter Answer *</label><input required name="answer_confirm"><button class="btn btn-primary" type="submit">Continue</button></form></div></section>';render_footer();}
function page_change_password():void {if(empty($_SESSION['reset_authorized'])){http_response_code(403);render_message('Access denied','Complete recovery verification first.');return;}render_header('Change Password');echo '<section class="container auth-stage"><div class="glass auth-card"><h1>Change Password</h1>';form_open('change_final');echo '<label>Enter Password *</label><input name="password" type="password" required minlength="'.PASSWORD_MIN.'" maxlength="64" data-strength><small data-strength-output></small><label>Re-enter Password *</label><input name="confirm_password" type="password" required><button class="btn btn-primary" type="submit">Change Password</button></form></div></section>';render_footer();}
function page_privacy():void {render_header('Privacy Notice');echo '<section class="container"><div class="glass panel"><h1>SecureSpace Privacy Notice</h1><p>We collect your name, birthdate, ID number, six-part address, email, campus affiliation, mobile number, and facility-use preferences for identity verification, eligibility checks, facility requests, account recovery and security monitoring. Mobile numbers are encrypted; passwords, security answers and verification codes are hashed. Authorized staff receive only information needed for reservations. Data is kept while an account is active and reviewed for deletion when no longer needed, subject to applicable record-retention obligations. To request access, correction or deletion, contact the system administrator through your campus IT office. This demonstration is subject to the Philippine Data Privacy Act (RA 10173); an approved institutional retention schedule and actual contact details must be supplied before real-world use.</p></div></section>';render_footer();}
function page_security_monitor():void {$u=current_user();if(!$u||$u['role']!=='admin'){if($u)security_event('ADMIN_ACCESS_DENIED',$u['username'],(int)$u['id']);http_response_code(403);render_message('Access denied','Only the administrator may access security monitoring.');return;}security_event('ADMIN_VIEWED_DASHBOARD',$u['username'],(int)$u['id']);render_header('Security Monitoring','security_monitor',true);echo '<div class="glass panel"><h1>Security Monitoring Dashboard</h1><p>Read-only activity view. Refreshes every 60 seconds.</p><div class="monitor-controls"><label>Start date <input type="date" id="monitor-from"></label><label>End date <input type="date" id="monitor-to"></label><label>Event <select id="monitor-event"><option value="">All events</option><option>LOGIN_FAILED</option><option>LOGIN_SUCCESS</option><option>OTP_SENT</option><option>OTP_FAILED</option><option>LOCKOUT_TIER_1</option><option>LOCKOUT_TIER_2</option><option>LOCKOUT_TIER_3</option><option>ALERT_EMAIL_SENT</option><option>CAPTCHA_FAILED</option><option>CSRF_REJECTED</option></select></label><label>Username <input id="monitor-user" maxlength="190"></label><label>IP <input id="monitor-ip" maxlength="45"></label><button id="monitor-filter" class="btn btn-secondary" type="button">Apply filters</button></div><canvas id="failed-login-chart" width="820" height="260" aria-label="Failed logins last 24 hours" role="img"></canvas><div id="security-monitor-data">Loading monitoring data…</div></div>';render_footer(true);}
function page_security_data():void {
    $u=current_user();header('Content-Type: application/json; charset=utf-8');header('Cache-Control: no-store');
    if(!$u||$u['role']!=='admin'){http_response_code(403);echo '{}';return;}
    $counts=[];
    foreach(['LOGIN_SUCCESS','LOGIN_FAILED','OTP_SENT','OTP_FAILED','ALERT_EMAIL_SENT'] as $event)
      $counts[$event]=(int)scalar('SELECT COUNT(*) FROM security_events WHERE event_type=? AND created_at>=CURDATE()',[$event]);
    $counts['LOCKED_NOW']=(int)scalar('SELECT COUNT(*) FROM users WHERE locked_until>NOW()');
    $counts['IPS_BLOCKED_NOW']=(int)scalar('SELECT COUNT(*) FROM ip_blocks WHERE blocked_until>NOW()');
    $where=[];$args=[];
    foreach(['from'=>'created_at >= ?','to'=>'created_at < DATE_ADD(?,INTERVAL 1 DAY)','event'=>'event_type = ?','user'=>'username_typed LIKE ?','ip'=>'ip_address = ?'] as $key=>$expr){
      $val=trim((string)($_GET[$key]??''));if($val==='')continue;
      if(in_array($key,['from','to'],true)&&!preg_match('/^\d{4}-\d{2}-\d{2}$/D',$val))continue;
      if(strlen($val)>190)continue;
      $where[]=$expr;$args[]= $key==='user' ? '%'.str_replace(['%','_'],['\%','\_'],$val).'%' : $val;
    }
    $filter=$where?' WHERE '.implode(' AND ',$where):'';
    $events=fetch_all('SELECT event_type,username_typed,ip_address,user_agent,details,created_at FROM security_events'.$filter.' ORDER BY id DESC LIMIT 50',$args);
    $ips=fetch_all("SELECT e.ip_address,COUNT(*) failures,MAX(CASE WHEN b.blocked_until>NOW() THEN 1 ELSE 0 END) is_blocked FROM security_events e LEFT JOIN ip_blocks b ON b.ip_address=e.ip_address WHERE e.event_type='LOGIN_FAILED' AND e.created_at>=DATE_SUB(NOW(),INTERVAL 24 HOUR) GROUP BY e.ip_address ORDER BY failures DESC LIMIT 5");
    $flags=fetch_all('SELECT pattern,target,severity,details,created_at FROM security_flags ORDER BY id DESC LIMIT 20');
    $hour=fetch_all("SELECT DATE_FORMAT(created_at,'%Y-%m-%d %H:00') h,COUNT(*) failures FROM security_events WHERE event_type='LOGIN_FAILED' AND created_at>=DATE_SUB(NOW(),INTERVAL 24 HOUR) GROUP BY h ORDER BY h");
    echo json_encode(['count'=>$counts,'events'=>$events,'ips'=>$ips,'flags'=>$flags,'hour'=>$hour],JSON_INVALID_UTF8_SUBSTITUTE);
}

function page_resend_otp():void {if(empty($_SESSION['pending_auth']))go('login');render_header('Resend OTP');echo '<section class="container auth-stage"><div class="glass auth-card"><h1>Resend OTP</h1><p>You can request a new code after 60 seconds, up to three resends in 15 minutes.</p>';form_open('otp_resend');echo '<button class="btn btn-primary" type="submit">Request new OTP</button></form></div></section>';render_footer();}

function page_username_available():void {
 header('Content-Type: application/json; charset=utf-8');header('Cache-Control: no-store');
 $v=(string)($_GET['username']??'');
 if(!preg_match('/^[A-Za-z][A-Za-z0-9._-]{2,31}$/D',$v)){echo json_encode(['available'=>false,'message'=>'Use 3–32 characters, starting with a letter; dots, dashes and underscores are OK.']);return;}
 $taken=(int)scalar('SELECT COUNT(*) FROM users WHERE username=?',[$v]);
 echo json_encode(['available'=>!$taken,'message'=>$taken?'This username is already registered.':'Username is available.']);
}
