<?php
declare(strict_types=1);

function handle_post(): never {
    verify_csrf();
    $action = post_str('action');
    try {
        switch ($action) {
            case 'register': registration_final(); break;
            case 'login': logon_final(); break;
            case 'logout': logout_account(); break;
            case 'otp_verify': case 'otp_resend': otp_action(); break;
            case 'forgot_final': forgot_final(); break;
            case 'recover_final': recover_final(); break;
            case 'change_final': change_final(); break;
            case 'book': create_reservation(); break;
            case 'review': review_reservation(); break;
            case 'cancel': cancel_reservation(); break;
            case 'complete': complete_reservation(); break;
            case 'facility_save': save_facility(); break;
            case 'user_update': update_user_access(); break;
            case 'profile_update': update_profile(); break;
            case 'password_update': update_password(); break;
            case 'notifications_read': read_notifications(); break;
            default: http_response_code(404); render_message('Unknown action', 'The action you requested does not exist.', 'warning'); exit;
        }
    } catch (DomainException $ex) {
        if ($action === 'register') {
            // Keep only ordinary contact/details; never save passwords, OTPs, CAPTCHA or recovery answers in session.
            $allowed = ['id_number','first_name','middle_name','family_name','extension_name','birthdate',
                'street','barangay','city','province','country','zip','email','mobile','username',
                'campus_affiliation','facility_use','primary_purpose','consent'];
            $_SESSION['register_old'] = [];
            foreach ($allowed as $key) {
                if (isset($_POST[$key]) && is_string($_POST[$key]))
                    $_SESSION['register_old'][$key] = substr($_POST[$key], 0, 250);
            }
        }
        flash('danger', $ex->getMessage());
        $fallback = match ($action) {
            'register'=>'register','login'=>'login','otp_verify'=>'verify_otp','otp_resend'=>'verify_otp','forgot_final'=>'forgot','recover_final'=>'recovery_questions','change_final'=>'change_password','book'=>'facilities',
            'facility_save'=>'manage_facilities','user_update'=>'manage_users',
            'review'=>'approvals','cancel'=>'reservations','complete'=>'approvals',
            'profile_update','password_update'=>'profile', default=>'dashboard'
        };
        go($fallback);
    }
    exit;
}
function registration_rules(string $name, string $email, string $username, string $password, string $confirm): void {
    if (strlen($name) < 3 || strlen($name) > 100) throw new DomainException('Full name must be between 3 and 100 characters.');
    if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 190) throw new DomainException('Enter a valid email address.');
    if (!preg_match('/^[a-zA-Z0-9._-]{3,32}$/D', $username)) throw new DomainException('Username: 3–32 letters, digits, periods, underscores or hyphens.');
    if (strlen($password) < 10 || strlen($password) > 72 || !preg_match('/[a-zA-Z]/', $password) || !preg_match('/\d/', $password)) throw new DomainException('Password must have 10–72 bytes including a letter and a number.');
    if ($password !== $confirm) throw new DomainException('Passwords do not match.');
}
function register_account(): never {
    if (current_user()) go('dashboard');
    $name = post_str('full_name'); $email = strtolower(post_str('email')); $username = strtolower(post_str('username'));
    $password = (string)($_POST['password'] ?? ''); $confirm = (string)($_POST['confirm_password'] ?? '');
    registration_rules($name, $email, $username, $password, $confirm);
    try {
        db()->prepare("INSERT INTO users (full_name,email,username,password_hash,role) VALUES (?,?,?,?,'member')")
            ->execute([$name, $email, $username, password_hash($password, PASSWORD_DEFAULT)]);
    } catch (PDOException $ex) {
        if ($ex->getCode() === '23000') throw new DomainException('That email or username is already registered.');
        throw $ex;
    }
    audit('account.register', 'user', (int)db()->lastInsertId(), 'New member account created');
    flash('success', 'Account created successfully! Sign in with your username and password.');
    go('login');
}
function login_account(): never {
    if (current_user()) go('dashboard');
    $identifier = strtolower(post_str('identity'));
    $password = (string)($_POST['password'] ?? '');
    if ($identifier === '' || strlen($identifier) > 190 || $password === '') throw new DomainException('Please enter your username/email and password.');
    $limit = (new DateTimeImmutable('-' . LOGIN_WINDOW_MINUTES . ' minutes'))->format('Y-m-d H:i:s');
    $ip = ip_address();
    if (scalar('SELECT COUNT(*) FROM login_attempts WHERE identifier = ? AND attempted_at >= ?', [$identifier,$limit]) >= LOGIN_MAX_PER_ACCOUNT
        || scalar('SELECT COUNT(*) FROM login_attempts WHERE ip_address = ? AND attempted_at >= ?', [$ip,$limit]) >= LOGIN_MAX_PER_IP) {
        throw new DomainException('Too many failed sign-in attempts. Try again in about 15 minutes.');
    }
    $user = fetch_one('SELECT id, password_hash, role, status, session_version FROM users WHERE username = ? OR email = ? LIMIT 1', [$identifier,$identifier]);
    $verified = $user && password_verify($password, $user['password_hash']);
    if (!$verified || $user['status'] !== 'active') {
        db()->prepare('INSERT INTO login_attempts (identifier,ip_address) VALUES (?,?)')->execute([$identifier,$ip]);
        audit('account.login_failed', 'user', null, 'Sign-in failed from ' . $ip);
        throw new DomainException('Invalid credentials or this account is unavailable.');
    }
    db()->prepare('DELETE FROM login_attempts WHERE identifier = ?')->execute([$identifier]);
    if (password_needs_rehash($user['password_hash'], PASSWORD_DEFAULT)) {
        db()->prepare('UPDATE users SET password_hash = ? WHERE id = ?')->execute([password_hash($password,PASSWORD_DEFAULT),$user['id']]);
    }
    session_regenerate_id(true);
    $_SESSION['user_id'] = (int)$user['id'];
    $_SESSION['session_version'] = (int)$user['session_version'];
    $_SESSION['last_active'] = time();
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    db()->prepare('UPDATE users SET last_login_at = NOW() WHERE id = ?')->execute([$user['id']]);
    audit('account.login', 'user', (int)$user['id'], 'Successful sign-in');
    flash('success', 'Welcome back! Your secure session is active.');
    go('dashboard');
}
function logout_account(): never {
    if (current_user()) audit('account.logout', 'user', (int)$_SESSION['user_id'], 'Signed out');
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $p = session_get_cookie_params();
        setcookie(session_name(), '', ['expires'=>time()-3600,'path'=>$p['path'],'domain'=>$p['domain'],'secure'=>$p['secure'],'httponly'=>true,'samesite'=>'Lax']);
    }
    session_destroy();
    redirect(route('home'));
}
function create_reservation(): never {
    $user = require_login();
    $facilityId = post_id('facility_id');
    $facility = fetch_one('SELECT * FROM facilities WHERE id = ? AND status = ?', [$facilityId,'available']);
    if (!$facility) throw new DomainException('That facility is not available for booking.');
    $title = post_str('title'); $purpose = post_str('purpose');
    $count = filter_var($_POST['attendee_count'] ?? null, FILTER_VALIDATE_INT);
    $start = post_str('starts_at'); $end = post_str('ends_at');
    if (strlen($title) < 4 || strlen($title) > 120) throw new DomainException('Enter a booking title between 4 and 120 characters.');
    if (strlen($purpose) < 10 || strlen($purpose) > 1500) throw new DomainException('Enter a purpose between 10 and 1,500 characters.');
    if (!$count || $count < 1 || $count > (int)$facility['capacity']) throw new DomainException('Attendee count must be between 1 and facility capacity.');
    $err = validate_booking_window($start, $end, $facility);
    if ($err) throw new DomainException($err);
    $startDb = str_replace('T',' ',$start) . ':00';
    $endDb = str_replace('T',' ',$end) . ':00';
    if (overlap_exists($facilityId,$startDb,$endDb)) throw new DomainException('This time slot is already approved for another reservation. Please choose a different time.');
    $pdo=db();$pdo->beginTransaction();
    try {
        $pdo->prepare('INSERT INTO reservations (user_id, facility_id, title, purpose, attendee_count, starts_at, ends_at) VALUES (?,?,?,?,?,?,?)')
            ->execute([$user['id'],$facilityId,$title,$purpose,$count,$startDb,$endDb]);
        $id=(int)$pdo->lastInsertId();
        audit('reservation.requested','reservation',$id, 'New booking request submitted');
        notify_reviewers('New reservation #' . $id . ' needs your review.', $id);
        $pdo->commit();
    } catch (Throwable $ex) { if($pdo->inTransaction())$pdo->rollBack(); throw $ex; }
    flash('success','Your reservation request was submitted. You will see the decision in Notifications.');
    go('reservation',['id'=>$id]);
}
function review_reservation(): never {
    $reviewer = require_role(['admin','approver']);
    $id=post_id(); $decision=post_str('decision'); $note=post_str('review_note');
    if (!in_array($decision,['approve','reject'],true)) throw new DomainException('Invalid review decision.');
    if (strlen($note) > 700) throw new DomainException('Review notes must be 700 characters or fewer.');
    if ($decision === 'reject' && strlen($note) < 5) throw new DomainException('Provide a short reason when rejecting a request.');
    $snapshot = fetch_one('SELECT facility_id FROM reservations WHERE id = ?',[$id]);
    if (!$snapshot) throw new DomainException('Reservation not found.');
    $pdo=db(); $pdo->beginTransaction();
    try {
        /* Lock the facility first: simultaneous reviewers cannot approve overlapping slots. */
        $lock=$pdo->prepare('SELECT * FROM facilities WHERE id = ? FOR UPDATE');
        $lock->execute([$snapshot['facility_id']]); $facility=$lock->fetch();
        $stmt=$pdo->prepare('SELECT * FROM reservations WHERE id = ? FOR UPDATE');
        $stmt->execute([$id]); $res=$stmt->fetch();
        if (!$res || $res['status'] !== 'pending') throw new DomainException('This request has already been processed.');
        if ($decision === 'approve') {
            if (!$facility || $facility['status'] !== 'available') throw new DomainException('This facility is currently unavailable.');
            $now=(new DateTimeImmutable())->format('Y-m-d H:i:s');
            if ($res['starts_at'] <= $now) throw new DomainException('A booking that has already started cannot be approved.');
            if ((int)$res['attendee_count'] > (int)$facility['capacity']) throw new DomainException('The facility capacity is now lower than the request.');
            $err=validate_booking_window(str_replace(' ','T',substr($res['starts_at'],0,16)),str_replace(' ','T',substr($res['ends_at'],0,16)),$facility);
            if ($err) throw new DomainException($err);
            if (overlap_exists((int)$facility['id'],$res['starts_at'],$res['ends_at'],$id))
                throw new DomainException('Cannot approve: this slot already has an approved reservation.');
        }
        $status=$decision === 'approve' ? 'approved' : 'rejected';
        $pdo->prepare('UPDATE reservations SET status=?, review_note=?, reviewed_by=?, reviewed_at=NOW() WHERE id=?')
            ->execute([$status,$note?:null,$reviewer['id'],$id]);
        notify_user((int)$res['user_id'], 'Your reservation #' . $id . ' was ' . $status . '.', 'reservation', $id);
        audit('reservation.' . $status,'reservation',$id, 'Reviewed by authorized staff');
        $pdo->commit();
    } catch (Throwable $ex) { if ($pdo->inTransaction()) $pdo->rollBack(); throw $ex; }
    flash('success','Reservation #' . $id . ' ' . $status . '.');
    go('approvals');
}
function cancel_reservation(): never {
    $user=require_login(); $id=post_id();
    $pdo=db();$pdo->beginTransaction();
    try {
        $stmt=$pdo->prepare('SELECT * FROM reservations WHERE id=? FOR UPDATE');$stmt->execute([$id]);$res=$stmt->fetch();
        if (!$res) throw new DomainException('Reservation not found.');
        if ((int)$res['user_id'] !== (int)$user['id'] && $user['role'] !== 'admin') throw new DomainException('You cannot cancel another person’s reservation.');
        if (!in_array($res['status'],['pending','approved'],true)) throw new DomainException('This reservation cannot be cancelled.');
        if ($user['role'] !== 'admin' && $res['starts_at'] <= date('Y-m-d H:i:s')) throw new DomainException('Bookings that have begun cannot be cancelled by members.');
        $pdo->prepare("UPDATE reservations SET status='cancelled', cancelled_at=NOW() WHERE id=?")->execute([$id]);
        if ((int)$res['user_id'] !== (int)$user['id']) notify_user((int)$res['user_id'], 'Your reservation #' . $id . ' was cancelled by an administrator.', 'reservation', $id);
        audit('reservation.cancelled','reservation',$id,'Reservation cancelled');
        $pdo->commit();
    } catch (Throwable $ex) {if($pdo->inTransaction()) $pdo->rollBack();throw $ex;}
    flash('success','Reservation cancelled.');
    go('reservation',['id'=>$id]);
}
function complete_reservation(): never {
    require_role(['admin','approver']);$id=post_id();
    $stmt=db()->prepare("UPDATE reservations SET status='completed' WHERE id=? AND status='approved' AND ends_at <= NOW()");$stmt->execute([$id]);
    if ($stmt->rowCount() !== 1) throw new DomainException('Only finished approved reservations can be marked completed.');
    audit('reservation.completed','reservation',$id,'Booking marked completed');
    flash('success','Reservation marked completed.');go('reservation',['id'=>$id]);
}
function save_facility(): never {
    require_role(['admin']);
    $id=post_id();$name=post_str('name');$code=strtoupper(post_str('code'));
    $category=post_str('category');$location=post_str('location');
    $capacity=filter_var($_POST['capacity'] ?? null,FILTER_VALIDATE_INT);
    $description=post_str('description');$amenities=post_str('amenities');
    $opens=post_str('opens_at');$closes=post_str('closes_at');$status=post_str('status');
    if(strlen($name)<3||strlen($name)>110||!preg_match('/^[A-Z0-9-]{3,24}$/D',$code)) throw new DomainException('Enter a valid facility name and code (3–24 letters, digits, or hyphens).');
    if (!in_array($category,['Classroom','Laboratory','Meeting Room','Auditorium','Sports','Other'],true)) throw new DomainException('Invalid category.');
    if (strlen($location)<3||strlen($location)>160||strlen($description)>2000||strlen($amenities)>300) throw new DomainException('Please check the location, description and amenities lengths.');
    if (!$capacity||$capacity<1||$capacity>10000) throw new DomainException('Capacity must be from 1 to 10,000.');
    if (!preg_match('/^(?:[01]\d|2[0-3]):[0-5]\d$/D',$opens)||!preg_match('/^(?:[01]\d|2[0-3]):[0-5]\d$/D',$closes)||$opens>=$closes||$opens<'00:00'||$closes>'23:59') throw new DomainException('Enter valid operating hours (opening before closing).');
    if (!in_array($status,['available','maintenance','inactive'],true)) throw new DomainException('Invalid facility status.');
    $pdo=db();$pdo->beginTransaction();
    try {
        if($id){
            $lock=$pdo->prepare('SELECT id FROM facilities WHERE id=? FOR UPDATE');$lock->execute([$id]);if(!$lock->fetch()) throw new DomainException('Facility not found.');
            // Existing upcoming approved bookings must continue to fit the revised settings.
            $future=fetch_all("SELECT attendee_count, starts_at, ends_at FROM reservations WHERE facility_id=? AND status='approved' AND ends_at > NOW()",[$id]);
            foreach($future as $item){
                if($status!=='available') throw new DomainException('Cancel future approved bookings before setting this facility to maintenance or inactive.');
                if((int)$item['attendee_count']>$capacity||substr($item['starts_at'],11,5)<$opens||substr($item['ends_at'],11,5)>$closes)
                    throw new DomainException('New capacity/hours conflict with approved future bookings. Adjust the settings or cancel those bookings first.');
            }
            $pdo->prepare('UPDATE facilities SET name=?,code=?,category=?,location=?,capacity=?,description=?,amenities=?,opens_at=?,closes_at=?,status=? WHERE id=?')
                ->execute([$name,$code,$category,$location,$capacity,$description,$amenities,$opens,$closes,$status,$id]);
        }else{
            $pdo->prepare('INSERT INTO facilities (name,code,category,location,capacity,description,amenities,opens_at,closes_at,status) VALUES (?,?,?,?,?,?,?,?,?,?)')
                ->execute([$name,$code,$category,$location,$capacity,$description,$amenities,$opens,$closes,$status]);
            $id=(int)$pdo->lastInsertId();
        }
        audit('facility.saved','facility',$id,'Facility created or updated');$pdo->commit();
    } catch(PDOException $ex){if($pdo->inTransaction())$pdo->rollBack();if($ex->getCode()==='23000')throw new DomainException('That facility code already exists.');throw $ex;}
    catch(Throwable $ex){if($pdo->inTransaction())$pdo->rollBack();throw $ex;}
    flash('success','Facility saved successfully.');go('manage_facilities');
}
function update_user_access(): never {
    $actor=require_role(['admin']);$id=post_id();$role=post_str('role');$status=post_str('status');
    if(!in_array($role,['member','approver'],true)||!in_array($status,['active','disabled'],true)) throw new DomainException('Invalid account permissions.');
    if((int)$actor['id']===$id) throw new DomainException('You cannot change your own administrator account.');
    $target=fetch_one('SELECT id,role FROM users WHERE id=?',[$id]);
    if(!$target || $target['role']==='admin')throw new DomainException('Administrator accounts cannot be changed through this panel.');
    db()->prepare('UPDATE users SET role=?,status=?,session_version=session_version+1 WHERE id=?')->execute([$role,$status,$id]);
    audit('user.permissions_updated','user',$id,'Role/status updated by administrator');
    flash('success','User permissions updated. Existing sessions for this account were invalidated.');go('manage_users');
}
function update_profile(): never {
    $user=require_login();$name=post_str('full_name');
    if(strlen($name)<3||strlen($name)>100)throw new DomainException('Your full name must be 3–100 characters.');
    db()->prepare('UPDATE users SET full_name=? WHERE id=?')->execute([$name,$user['id']]);
    audit('account.profile_changed','user',(int)$user['id'],'Display name updated');
    flash('success','Your profile has been updated.');go('profile');
}
function update_password(): never {
    $user=require_login();$old=(string)($_POST['current_password'] ?? '');
    $new=(string)($_POST['new_password'] ?? '');$confirm=(string)($_POST['confirm_password'] ?? '');
    $stored=fetch_one('SELECT password_hash FROM users WHERE id=?',[$user['id']]);
    if(!$stored||!password_verify($old,$stored['password_hash']))throw new DomainException('Your current password is incorrect.');
    if(!password_valid($new)||$new!==$confirm)
        throw new DomainException('New passwords must match and contain 10–72 bytes with a letter and a number.');
    if(password_verify($new,$stored['password_hash'])) throw new DomainException('Choose a different password from your current one.');
    foreach(fetch_all('SELECT password_hash FROM password_history WHERE user_id=? ORDER BY id DESC LIMIT 3',[$user['id']]) as $prev) if(password_verify($new,$prev['password_hash']))throw new DomainException('You cannot reuse a recent password.');
    $hash=password_hash($new,PASSWORD_DEFAULT);
    db()->prepare('UPDATE users SET password_hash=?, session_version=session_version+1 WHERE id=?')->execute([$hash,$user['id']]);
    db()->prepare('INSERT INTO password_history(user_id,password_hash) VALUES(?,?)')->execute([$user['id'],$hash]);
    send_security_mail($user['email'],APP_NAME.' — Your password was changed','Your password was changed. If this was not you, reset your password now.');
    security_event('PASSWORD_CHANGED',$user['username'],(int)$user['id']);
    $_SESSION['session_version']=(int)$user['session_version']+1;
    session_regenerate_id(true);
    audit('account.password_changed','user',(int)$user['id'],'Password changed; previous sessions invalidated');
    flash('success','Password changed. Other signed-in sessions were invalidated.');go('profile');
}
function read_notifications(): never {
    $user=require_login();
    db()->prepare('UPDATE notifications SET read_at=NOW() WHERE user_id=? AND read_at IS NULL')->execute([$user['id']]);
    go('notifications');
}
