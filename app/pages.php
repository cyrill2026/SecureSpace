<?php
declare(strict_types=1);
function page_home(): void {
    $total=scalar("SELECT COUNT(*) FROM facilities WHERE status='available'");
    $featured=fetch_all("SELECT * FROM facilities WHERE status='available' ORDER BY id ASC LIMIT 3");
    render_header('Home'); ?>
<section class="hero-section container"><div class="hero-copy"><div class="hero-tag"><span class="live-dot"></span> A SMARTER WAY TO BOOK SPACES</div><h1>Every great idea<br>needs the <span>right space.</span></h1><p class="hero-description">Discover campus facilities, request reservations, and track approvals — all in one beautiful, security-focused workspace.</p><div class="hero-buttons"><a href="<?=e(route('facilities'))?>" class="btn btn-primary btn-large">Explore facilities <?=icon('arrow',19)?></a><a href="<?=e(route(current_user()?'dashboard':'register'))?>" class="btn btn-glass btn-large"><?=current_user()?'Open dashboard':'Create free account'?> <?=icon('chevron',17)?></a></div><div class="trust-line"><span><?=icon('shield',16)?> Protected account access</span><span><?=icon('check',16)?> Verified booking approvals</span></div></div><div class="hero-visual"><div class="hero-glow"></div><div class="hero-mock glass"><div class="mock-toolbar"><span></span><span></span><span></span><div>YOUR SPACE, ORGANIZED</div></div><div class="mock-top"><div class="mock-icon"><?=icon('building',25)?></div><div><span>Reservation overview</span><strong>Manage your spaces with ease</strong></div></div><div class="mock-calendar"><div class="calendar-month">OCTOBER <span>2026</span></div><div class="calendar-grid"><span>M</span><span>T</span><span>W</span><span>T</span><span>F</span><span>S</span><span>S</span><?php for($i=1;$i<=28;$i++):?><div class="calendar-day <?=in_array($i,[5,11,17,24],true)?'calendar-booked':''?> <?= $i===15?'calendar-today':'' ?>"><?= $i ?></div><?php endfor; ?></div></div><div class="mock-confirm"><?=icon('check',22)?><div><strong>Booking management</strong><span>Transparent approvals, secure records.</span></div></div></div><div class="float-card float-one glass"><?=icon('shield',20)?><span>Secure by design</span></div><div class="float-card float-two glass"><?=icon('calendar',20)?><span>All bookings in one place</span></div></div></section>
<section class="container below-hero"><div class="stats-strip glass"><div><strong><?= $total ?>+</strong><span>Available spaces</span></div><div><strong>3</strong><span>User access levels</span></div><div><strong>24/7</strong><span>Request submissions</span></div><div><strong><?=icon('shield',29)?></strong><span>Security-first platform</span></div></div>
<div class="featured-head"><div><div class="eyebrow">EXPLORE THE POSSIBILITIES</div><h2>Find a space for anything.</h2><p class="muted">Comfortable rooms, labs, halls, and everything in between.</p></div><a class="text-link" href="<?=e(route('facilities'))?>">Explore all <?=icon('arrow',18)?></a></div><div class="facility-grid"><?php foreach($featured as $f)facility_card($f);?></div>
<div class="callout glass"><div class="callout-icon"><?=icon('lock',28)?></div><div><h3>Convenient bookings. Careful permissions.</h3><p>Account authentication, staff approvals, booking conflict checks, and action logs work together behind the scenes.</p></div><a href="<?=e(route(current_user()?'dashboard':'register'))?>" class="btn btn-primary"><?=current_user()?'Go to dashboard':'Get started'?> <?=icon('arrow',17)?></a></div></section>
<?php render_footer();
}
function page_register(): void {
    if (current_user()) go('dashboard');
    $old = $_SESSION['register_old'] ?? [];
    $invalidField = (string)($_SESSION['register_error_field'] ?? '');
    unset($_SESSION['register_old'], $_SESSION['register_error_field']);
    $oldValue = static fn(string $key): string => e((string)($old[$key] ?? ''));
    render_header('Register'); ?>
<section class="container register-stage" data-registration-page data-invalid-field="<?=e($invalidField)?>">
    <div class="register-head">
        <div class="register-head-copy">
            <div class="auth-kicker"><span class="auth-kicker-dot"></span> YOUR SECURESPACE ACCOUNT <span class="auth-kicker-line"></span> NEW MEMBER</div>
            <h1>Make room for <span>what's next.</span></h1>
            <p>Everything you need to get started, organized into one streamlined registration workspace. <a href="<?=e(route('privacy'))?>">Privacy Notice</a></p>
        </div>
        <div class="register-head-status"><span class="status-pulse"></span><div><strong>Secure onboarding</strong><small>Identity · Access · Verification</small></div><?=icon('shield',22)?></div>
    </div>
    <?php if ($invalidField !== ''): ?><div class="register-error-banner" role="alert"><?=icon('alert',19)?><span>One detail needs your attention. Your other information has been kept. Re-enter your password, recovery answers and CAPTCHA for safety.</span><button class="register-error-jump" type="button" data-jump-to-error>Go to field <?=icon('arrow',16)?></button></div><?php endif; ?>
    <div class="register-shell">
        <?php form_open('register'); ?>
        <div class="register-live-status" role="status" aria-live="polite" hidden></div>
        <div class="register-panels">
            <section class="register-panel register-panel-personal">
                <div class="register-panel-head"><span class="panel-number">01</span><div><h2>Personal details</h2><p>Tell us a little about yourself.</p></div><?=icon('users',21)?></div>
                <div class="register-fields">
                    <?php foreach (['id_number'=>'ID Number','first_name'=>'First Name','middle_name'=>'Middle Name','family_name'=>'Family Name','birthdate'=>'Birthdate'] as $key=>$label): ?>
                    <div class="field <?=in_array($key,['id_number','family_name'],true)?'field-wide':''?>">
                        <label for="<?=e($key)?>"><?=e($label)?> <span class="req"><?= $key==='middle_name'?'optional':'*' ?></span></label>
                        <input id="<?=e($key)?>" name="<?=e($key)?>" type="<?=$key==='birthdate'?'date':'text'?>" <?=in_array($key,['middle_name','id_number','birthdate'],true)?'':'required'?> <?=$key==='id_number'?'placeholder="1234-5678" inputmode="numeric"':''?> value="<?=$oldValue($key)?>"><small class="field-error" id="error-<?=e($key)?>" aria-live="polite"></small>
                    </div>
                    <?php endforeach; ?>
                    <div class="field"><label for="calculated-age">Age <span class="field-optional">Auto-filled</span></label><input id="calculated-age" readonly aria-readonly="true" placeholder="—"></div>
                    <div class="field"><label for="extension_name">Name extension <span class="field-optional">Optional</span></label><select id="extension_name" name="extension_name"><option value="">None</option><?php foreach (['Jr.','Sr.','I','II','III','IV','IX','X'] as $item): ?><option value="<?=e($item)?>" <?=$oldValue('extension_name')===$item?'selected':''?>><?=e($item)?></option><?php endforeach; ?></select></div>
                </div>
            </section>
            <section class="register-panel register-panel-contact">
                <div class="register-panel-head"><span class="panel-number">02</span><div><h2>Contact & location</h2><p>Keep your information up to date.</p></div><?=icon('pin',21)?></div>
                <div class="register-fields">
                    <?php foreach (['street'=>'Purok / Street','barangay'=>'Barangay','city'=>'Municipality / City','province'=>'Province','country'=>'Country','email'=>'Email','zip'=>'ZIP Code','mobile'=>'Mobile Number'] as $key=>$label): ?>
                    <div class="field <?=in_array($key,['email','street'],true)?'field-wide':''?>"><label for="<?=e($key)?>"><?=e($label)?> <span class="req">optional</span></label><input id="<?=e($key)?>" name="<?=e($key)?>" type="<?=$key==='email'?'email':($key==='mobile'?'tel':'text')?>"  <?=$key==='email'?'autocomplete="email"':''?> <?=$key==='mobile'?'autocomplete="tel" placeholder="0917 123 4567 or +63 917 123 4567"':''?> <?=$key==='zip'?'placeholder="Optional"':''?> value="<?=$oldValue($key)?>"><small class="field-error" id="error-<?=e($key)?>" aria-live="polite"></small></div>
                    <?php endforeach; ?>
                </div>
            </section>
            <section class="register-panel register-panel-account">
                <div class="register-panel-head"><span class="panel-number">03</span><div><h2>Account & access</h2><p>Set up your secure workspace.</p></div><?=icon('lock',21)?></div>
                <div class="register-fields">
                    <div class="field field-wide"><label for="username">Username <span class="req">*</span></label><input id="username" name="username" required minlength="3" maxlength="32" pattern="[A-Za-z0-9._-]{3,32}" autocomplete="username" placeholder="3–32 characters" value="<?=$oldValue('username')?>"><small class="field-error" id="error-username" aria-live="polite"></small></div>
                    <div class="field"><label for="campus_affiliation">Campus affiliation <span class="req">*</span></label><select id="campus_affiliation" name="campus_affiliation" required><option value="">Choose…</option><?php foreach (['Student','Faculty','Staff'] as $item): ?><option value="<?=e($item)?>" <?=$oldValue('campus_affiliation')===$item?'selected':''?>><?=e($item)?></option><?php endforeach; ?></select></div>
                    <div class="field"><label for="facility_use">Facility-use category <span class="req">*</span></label><select id="facility_use" name="facility_use" required><option value="">Choose…</option><?php foreach (['Academic','Organization Meeting','Training','Campus Event'] as $item): ?><option value="<?=e($item)?>" <?=$oldValue('facility_use')===$item?'selected':''?>><?=e($item)?></option><?php endforeach; ?></select></div>
                    <div class="field field-wide"><label for="primary_purpose">Primary purpose of use <span class="req">*</span></label><input id="primary_purpose" name="primary_purpose" type="text" maxlength="150" placeholder="Optional: e.g. Study group" value="<?=$oldValue('primary_purpose')?>"><small class="field-error" id="error-primary_purpose" aria-live="polite"></small></div>
                    <div class="field"><label for="register-password">Password <span class="req">*</span></label><input id="register-password" name="password" type="password" required minlength="8" maxlength="72" data-strength autocomplete="new-password" placeholder="Create password"><small data-strength-output>Strength: Weak</small></div>
                    <div class="field"><label for="register-confirm">Confirm password <span class="req">*</span></label><input id="register-confirm" name="confirm_password" type="password" required autocomplete="new-password" placeholder="Re-enter password"></div>
                </div>
            </section>
            <section class="register-recovery">
                <div class="register-mini-head"><span class="panel-number">04</span><div><h2>Recovery questions</h2><p>These help protect and recover your account.</p></div></div>
                <div class="recovery-fields">
                    <?php foreach ([7=>'What was the name of your elementary school?',2=>'Who was your best friend in elementary school?',4=>'What is your mother\'s maiden first name?'] as $number=>$question): ?>
                    <div class="field"><label for="question_<?=$number?>">Q<?=$number?>: <?=e($question)?> <span class="req">*</span></label><input id="question_<?=$number?>" name="question_<?=$number?>" required minlength="2" maxlength="100" autocomplete="off" placeholder="Names, numbers and punctuation are OK"></div>
                    <?php endforeach; ?>
                </div>
                <div class="recovery-tip"><?=icon('shield',15)?> Your recovery answers help safeguard account access.</div>
            </section>
        </div>
        <div class="register-bottom">
            <div class="register-final-row">
                <div class="register-verification"><div class="register-mini-label"><?=icon('shield',16)?> Human verification</div><?php captcha_field(); ?></div>
                <div class="register-submit-area">
                    <label class="consent-check"><input id="consent" type="checkbox" name="consent" value="1" required <?=!empty($old['consent'])?'checked':''?>><span>I have read the <a href="<?=e(route('privacy'))?>">Privacy Notice</a> and agree to the collection and processing of my personal data under the Data Privacy Act of 2012 (RA 10173).</span></label>
                    <div class="visually-hidden" aria-hidden="true"><label>Website <input name="website" tabindex="-1" autocomplete="off"></label></div>
                    <button type="submit" class="btn btn-primary btn-block register-submit">Create account <?=icon('arrow',19)?></button>
                    <p class="register-signin">Already have an account? <a href="<?=e(route('login'))?>">Sign in instead <?=icon('arrow',14)?></a></p>
                </div>
            </div>
        </div>
        </form>
    </div>
</section>
<?php render_footer(); }

function page_login(): void {
    if (current_user()) {
        go('dashboard');
    }

    $lockedUntil = 0;
    $lockedUsername = (string)($_SESSION['lockout_username'] ?? '');
    $sessionLock = (int)($_SESSION['lockout_until'] ?? 0);

    if ($sessionLock > time() && $lockedUsername !== '') {
        $lockedUntil = (int)scalar(
            'SELECT GREATEST(
                0,
                TIMESTAMPDIFF(SECOND, NOW(), locked_until)
             )
             FROM users
             WHERE username = ?',
            [$lockedUsername]
        );
    }

    $isLocked = $lockedUntil > 0;

    // Failed login attempts are tracked server-side.
    $failedAttempts = (int)($_SESSION['login_failure_hint'] ?? 0);
    $showForgot = $failedAttempts >= 2;

    render_header('Log-in'); ?>
<section class="container auth-stage auth-login-stage">
    <div class="auth-showcase">
        <div class="auth-kicker"><span class="auth-kicker-dot"></span> BUILT FOR PEACE OF MIND</div>
        <h1>Your space.<br><span>Secure by design.</span></h1>
        <p class="showcase-description">The smarter, more secure way to reserve spaces, manage schedules, and stay connected to your campus.</p>
        <div class="security-visual" aria-hidden="true"><div class="security-halo halo-outer"></div><div class="security-halo halo-middle"></div><div class="security-halo halo-inner"></div><div class="security-core"><?=icon('shield',64)?></div><span class="security-node node-one"></span><span class="security-node node-two"></span><span class="security-node node-three"></span><div class="security-caption"><span class="status-pulse"></span> Identity protected</div></div>
        <div class="showcase-benefits"><div><?=icon('lock',18)?> Protected access</div><div><?=icon('check',18)?> Verified sessions</div><div><?=icon('calendar',18)?> Seamless bookings</div></div>
    </div>
    <div class="auth-card glass auth-login-card">
        <div class="auth-card-top"><span class="auth-kicker">MEMBER ACCESS <span class="auth-card-mini-dot"></span> SIGN IN</span><div class="auth-card-mark"><?=icon('shield',25)?></div></div>
        <h2>Welcome <span>back.</span></h2>
        <p class="auth-description">Sign in with your existing account. On localhost, your password is enough; deployed installations use email OTP.</p>
        <div class="auth-steps"><div class="auth-step active"><span>01</span> Credentials</div><div class="auth-step-divider"></div><div class="auth-step"><span>02</span> Email OTP</div><div class="auth-step-divider"></div><div class="auth-step"><span>03</span> Workspace</div></div>
        <?php if ($isLocked): ?>
        <div class="soft-alert" role="alert">Too many failed login attempts. Try again in <strong id="lockout-countdown" data-remaining="<?=(int)$lockedUntil?>"><?=(int)$lockedUntil?></strong> seconds.</div>
        <?php endif; ?>
        <?php form_open('login'); ?>
        <div class="field"><label for="login-identity">Username or email <span class="req">*</span></label><div class="auth-input-frame"><?=icon('users',18)?><input id="login-identity" name="identity" required autocomplete="username" placeholder="Username or email address" value="<?=e($lockedUsername)?>" <?=$isLocked?'disabled':''?>></div></div>
        <div class="field"><label for="login-secret">Password <span class="req">*</span></label><div class="auth-input-frame"><?=icon('lock',18)?><input id="login-secret" name="password" type="password" required autocomplete="current-password" placeholder="Enter your password" <?=$isLocked?'disabled':''?>><button type="button" class="auth-eye-toggle" data-toggle-password="login-secret" aria-label="Show password"><?=icon('eye',18)?></button></div></div>
        <div class="login-options"><span><?=icon('shield',15)?> Encrypted sign-in</span><?php if ($showForgot): ?><a id="forgot-help" href="<?=e(route('forgot'))?>">Forgot password?</a><?php endif; ?></div>
        <div class="login-captcha"><?php captcha_field(); ?></div>
        <button id="login-submit" class="btn btn-primary btn-block auth-continue" type="submit" <?=$isLocked?'disabled':''?>>Continue to Secure Login <?=icon('arrow',19)?></button>
        </form>
        <div class="auth-separator"><span>NEW TO SECURESPACE?</span></div>
        <?php if ($isLocked): ?><div class="auth-register-link muted">Account registration temporarily unavailable during lockout.</div><?php else: ?><a class="auth-register-link" href="<?=e(route('register'))?>">Create a free account <?=icon('arrow',17)?></a><?php endif; ?>
        <div class="auth-security-note"><?=icon('shield',15)?> Production access includes an email verification step</div>
    </div>
</section>
<?php render_footer(); }

function page_dashboard(): void {
    $u=require_login();$isStaff=in_array($u['role'],['approver','admin'],true);
    $mine=(int)$u['id'];
    $total=scalar('SELECT COUNT(*) FROM reservations WHERE user_id=?',[$mine]);
    $approved=scalar("SELECT COUNT(*) FROM reservations WHERE user_id=? AND status='approved'",[$mine]);
    $pending=scalar("SELECT COUNT(*) FROM reservations WHERE user_id=? AND status='pending'",[$mine]);
    $spaceCount=scalar("SELECT COUNT(*) FROM facilities WHERE status='available'");
    $upcoming=fetch_all("SELECT r.*,f.name AS facility_name,f.location FROM reservations r JOIN facilities f ON f.id=r.facility_id WHERE r.user_id=? AND r.status IN ('approved','pending') AND r.ends_at > NOW() ORDER BY r.starts_at ASC LIMIT 5",[$mine]);
    $recent=fetch_all('SELECT r.*,f.name AS facility_name FROM reservations r JOIN facilities f ON f.id=r.facility_id WHERE r.user_id=? ORDER BY r.created_at DESC LIMIT 6',[$mine]);
    $queue=$isStaff?scalar("SELECT COUNT(*) FROM reservations WHERE status='pending'"):0;
    render_header('Dashboard','dashboard',true); ?>
<div class="page-heading"><div><div class="eyebrow">YOUR WORKSPACE</div><h1>Good <?= date('G')<12?'morning':(date('G')<18?'afternoon':'evening') ?>, <?=e(explode(' ',$u['full_name'])[0])?> <span class="wave">✦</span></h1><p class="muted lead">Here’s what’s happening with your facility reservations.</p></div><a href="<?=e(route('facilities'))?>" class="btn btn-primary"><?=icon('plus',18)?> New reservation</a></div>
<div class="dashboard-banner glass"><div><div class="eyebrow">THE RIGHT SPACE FOR EVERY MOMENT</div><h2>Make room for something great.</h2><p>Browse available facilities and send a new request in just a few steps.</p><a href="<?=e(route('facilities'))?>">Browse facilities <?=icon('arrow',17)?></a></div><div class="banner-symbol"><?=icon('building',92)?></div></div>
<div class="metrics-grid"><div class="metric glass"><div class="metric-icon lavender"><?=icon('calendar',23)?></div><p>Total requests</p><strong><?= $total ?></strong><small>All your submissions</small></div><div class="metric glass"><div class="metric-icon mint"><?=icon('check',23)?></div><p>Approved</p><strong><?= $approved ?></strong><small>Ready to use</small></div><div class="metric glass"><div class="metric-icon amber"><?=icon('clock',23)?></div><p>Awaiting review</p><strong><?= $pending ?></strong><small>Pending decisions</small></div><div class="metric glass"><div class="metric-icon blue"><?=icon('building',23)?></div><p>Available facilities</p><strong><?= $spaceCount ?></strong><small>Discover a space</small></div></div>
<div class="dash-columns"><section class="glass panel"><div class="panel-head"><div><div class="eyebrow">COMING UP</div><h2>Upcoming reservations</h2></div><a href="<?=e(route('reservations'))?>" class="text-link">View all <?=icon('arrow',16)?></a></div><?php if(!$upcoming):empty_state('calendar','No upcoming reservations','Your next booking will appear here.',route('facilities'));else:foreach($upcoming as $r):?><a class="upcoming-row" href="<?=e(route('reservation',['id'=>$r['id']]))?>"><div class="date-tile"><strong><?=e(pretty_date($r['starts_at'],'d'))?></strong><span><?=e(pretty_date($r['starts_at'],'M'))?></span></div><div class="upcoming-main"><strong><?=e($r['facility_name'])?></strong><span><?=e(pretty_date($r['starts_at'],'g:i A'))?> – <?=e(pretty_date($r['ends_at'],'g:i A'))?> · <?=e($r['title'])?></span></div><?=status_pill($r['status'])?></a><?php endforeach;endif;?></section>
<section class="glass panel"><div class="panel-head"><div><div class="eyebrow">ACTIVITY</div><h2>Recent requests</h2></div></div><?php if(!$recent):empty_state('file','Nothing here yet','Once you request a facility, your activity appears here.');else:foreach($recent as $r):?><a href="<?=e(route('reservation',['id'=>$r['id']]))?>" class="activity-row"><div class="activity-icon"><?=icon('calendar',19)?></div><div class="activity-main"><strong><?=e($r['title'])?></strong><span><?=e($r['facility_name'])?> · <?=e(pretty_date($r['created_at'],'M j'))?></span></div><?=status_pill($r['status'])?></a><?php endforeach;endif;?></section></div>
<?php if($isStaff):?><div class="staff-highlight glass"><div class="staff-highlight-icon"><?=icon('shield',24)?></div><div><strong>Staff review desk</strong><span><?= $queue ?> request<?= $queue===1?'':'s' ?> awaiting an approval decision.</span></div><a class="btn btn-secondary" href="<?=e(route('approvals'))?>">Open review queue <?=icon('arrow',16)?></a></div><?php endif;?>
<?php render_footer(true);
}
function page_facilities(): void {
    $u=current_user();$q=substr(query_str('q'),0,80);$cat=query_str('category');
    $validCats=['Classroom','Laboratory','Meeting Room','Auditorium','Sports','Other'];
    if(!in_array($cat,$validCats,true))$cat='';
    $sql="SELECT * FROM facilities WHERE status='available'";$params=[];
    if($q!==''){$sql.=' AND (name LIKE ? OR location LIKE ? OR code LIKE ?)';$like='%'.$q.'%';$params=[$like,$like,$like];}
    if($cat!==''){$sql.=' AND category=?';$params[]=$cat;}
    $sql.=' ORDER BY category,name LIMIT 100';$items=fetch_all($sql,$params);
    render_header('Explore facilities','facilities',(bool)$u); ?>
<section class="<?= $u?'':'container public-list' ?>"><div class="page-heading"><div><div class="eyebrow">DISCOVER SPACES</div><h1>Find your perfect facility.</h1><p class="muted lead">Explore rooms, labs, halls, and shared spaces across campus.</p></div><div class="subtle-count"><?=count($items)?> result<?=count($items)===1?'':'s'?></div></div>
<form action="<?=e(route('facilities'))?>" method="get" class="filters glass"><input type="hidden" name="page" value="facilities"><div class="input-wrap filter-search"><?=icon('search',18)?><input name="q" value="<?=e($q)?>" placeholder="Search by facility, room code or location" maxlength="80" aria-label="Search facilities"></div><div class="select-wrap"><?=icon('filter',18)?><select name="category" aria-label="Category"><option value="">All categories</option><?php foreach($validCats as $c):?><option value="<?=e($c)?>" <?= $c===$cat?'selected':'' ?>><?=e($c)?></option><?php endforeach;?></select></div><button type="submit" class="btn btn-primary">Find spaces <?=icon('arrow',17)?></button></form>
<?php if(!$items):empty_state('search','No spaces found','Try another search term or category.',route('facilities'),'Clear filters');else:?><div class="facility-grid"><?php foreach($items as $f)facility_card($f);?></div><?php endif;?></section>
<?php render_footer((bool)$u);
}
function page_facility(): void {
    $id=id_param();$u=current_user();$f=fetch_one("SELECT * FROM facilities WHERE id=? AND status='available'",[$id]);
    if(!$f){http_response_code(404);render_message('Facility not available','That space could not be found or is currently unavailable.');return;}
    $date=query_str('date')?:date('Y-m-d');
    if(!preg_match('/^\d{4}-\d{2}-\d{2}$/D',$date)||!checkdate((int)substr($date,5,2),(int)substr($date,8,2),(int)substr($date,0,4)))$date=date('Y-m-d');
    $busy=fetch_all("SELECT starts_at,ends_at FROM reservations WHERE facility_id=? AND status='approved' AND starts_at >= ? AND starts_at < ? ORDER BY starts_at",[$id,$date.' 00:00:00',$date.' 23:59:59']);
    render_header('Facility details','facilities',(bool)$u);?>
<div class="<?= $u?'':'container public-list' ?>"><a class="back-link" href="<?=e(route('facilities'))?>">← Back to facilities</a><div class="facility-detail-grid"><div><div class="detail-hero glass"><?=facility_visual($f)?></div><div class="glass panel detail-panel"><div class="eyebrow">ABOUT THE SPACE</div><h2>Description</h2><p class="detail-description"><?=nl2br(e($f['description']?:'A convenient campus space for approved reservations.'))?></p><div class="divider-line"></div><h3>Amenities</h3><div class="amenity-list"><?php foreach(array_filter(array_map('trim',explode(',',$f['amenities']??''))) as $am):?><span><?=icon('check',15)?><?=e($am)?></span><?php endforeach;?></div></div></div>
<div class="detail-sidebar"><div class="glass panel"><div class="eyebrow"><?=e(strtoupper($f['category']))?> · <?=e($f['code'])?></div><h1 class="facility-name"><?=e($f['name'])?></h1><div class="detail-location"><?=icon('pin',17)?> <?=e($f['location'])?></div><div class="detail-attributes"><div><span><?=icon('users',20)?> Capacity</span><strong><?= (int)$f['capacity'] ?> people</strong></div><div><span><?=icon('clock',20)?> Operating hours</span><strong><?=e(substr($f['opens_at'],0,5))?> – <?=e(substr($f['closes_at'],0,5))?></strong></div><div><span><?=icon('shield',20)?> Current status</span><?=status_pill($f['status'])?></div></div><a href="<?=e(route($u?'booking':'login',$u?['facility'=>$id]:[]))?>" class="btn btn-primary btn-block btn-large"><?=icon('calendar',19)?> <?= $u?'Request this space':'Sign in to reserve' ?></a><p class="under-button">Every request is reviewed by authorized staff.</p></div>
<div class="glass panel"><div class="panel-head compact"><div><div class="eyebrow">AVAILABILITY</div><h3>Approved time blocks</h3></div></div><form class="date-check" action="<?=e(route('facility'))?>" method="get"><input type="hidden" name="page" value="facility"><input type="hidden" name="id" value="<?= $id ?>"><input aria-label="Check date" type="date" name="date" value="<?=e($date)?>" required><button type="submit" class="btn btn-secondary">Check</button></form><?php if(!$busy):?><div class="available-note"><?=icon('check',19)?> No approved bookings on this date.</div><?php else:foreach($busy as $b):?><div class="busy-block"><?=icon('clock',16)?> <?=e(pretty_date($b['starts_at'],'g:i A'))?> – <?=e(pretty_date($b['ends_at'],'g:i A'))?><span>Reserved</span></div><?php endforeach;endif;?></div></div></div></div>
<?php render_footer((bool)$u);
}
function page_booking(): void {
    require_login();$f=fetch_one("SELECT * FROM facilities WHERE id=? AND status='available'",[id_param('facility')]);
    if(!$f){flash('danger','Facility unavailable.');go('facilities');}
    $tomorrow=date('Y-m-d',strtotime('+1 day'));
    render_header('New reservation','facilities',true); ?>
<a class="back-link" href="<?=e(route('facility',['id'=>$f['id']]))?>">← Back to facility</a><div class="page-heading"><div><div class="eyebrow">NEW REQUEST</div><h1>Reserve your space.</h1><p class="muted lead">Complete the details below. Staff will review your booking before it is confirmed.</p></div></div>
<div class="booking-layout"><div class="glass panel"><h2>Reservation details</h2><?php form_open('book');?><input type="hidden" name="facility_id" value="<?= (int)$f['id'] ?>"><div class="form-grid"><div class="field full"><label for="title">Event / booking title <span>*</span></label><input id="title" name="title" type="text" required minlength="4" maxlength="120" placeholder="e.g. Software Engineering Workshop"></div><div class="field full"><label for="purpose">Purpose of reservation <span>*</span></label><textarea id="purpose" name="purpose" rows="4" required minlength="10" maxlength="1500" placeholder="Briefly explain your activity and how the facility will be used"></textarea></div><div class="field"><label for="starts_at">Start date & time <span>*</span></label><input id="starts_at" name="starts_at" type="datetime-local" required min="<?=e(date('Y-m-d\TH:i'))?>" max="<?=e(date('Y-m-d\TH:i',strtotime('+90 days')))?>" value="<?=e($tomorrow.'T09:00')?>"></div><div class="field"><label for="ends_at">End date & time <span>*</span></label><input id="ends_at" name="ends_at" type="datetime-local" required value="<?=e($tomorrow.'T10:00')?>"></div><div class="field full"><label for="attendee_count">Expected participants <span>*</span></label><input id="attendee_count" name="attendee_count" type="number" min="1" max="<?= (int)$f['capacity'] ?>" value="<?=min(10,(int)$f['capacity'])?>" required></div></div><div class="soft-alert"><?=icon('info',19)?><span>Bookings must be between 30 minutes and 8 hours, on the same day, within facility hours. Conflicts with approved bookings are not allowed.</span></div><div class="form-actions"><a class="btn btn-secondary" href="<?=e(route('facility',['id'=>$f['id']]))?>">Cancel</a><button class="btn btn-primary" type="submit">Submit request <?=icon('arrow',17)?></button></div></form></div>
<aside class="glass panel booking-summary"><div class="eyebrow">YOU ARE BOOKING</div><?=facility_visual($f)?><h3><?=e($f['name'])?></h3><p class="muted"><?=e($f['location'])?></p><div class="summary-info"><span><?=icon('users',18)?> Up to <?= (int)$f['capacity'] ?> people</span><span><?=icon('clock',18)?> <?=e(substr($f['opens_at'],0,5))?> – <?=e(substr($f['closes_at'],0,5))?></span><span><?=icon('shield',18)?> Staff approval required</span></div></aside></div>
<?php render_footer(true);
}
function page_reservations(): void {
    $u=require_login();$filter=query_str('status');$allowed=['pending','approved','rejected','cancelled','completed'];
    if(!in_array($filter,$allowed,true))$filter='';
    $where='WHERE r.user_id=?';$params=[$u['id']];
    if($filter){$where.=' AND r.status=?';$params[]=$filter;}
    $rows=fetch_all('SELECT r.*,f.name facility_name,f.code facility_code FROM reservations r JOIN facilities f ON f.id=r.facility_id '.$where.' ORDER BY r.created_at DESC LIMIT 150',$params);
    render_header('My reservations','reservations',true); ?>
<div class="page-heading"><div><div class="eyebrow">YOUR BOOKING HISTORY</div><h1>My reservations</h1><p class="muted lead">Track every request, approval, and completed visit.</p></div><a href="<?=e(route('facilities'))?>" class="btn btn-primary"><?=icon('plus',18)?> New request</a></div>
<div class="tabs"><a class="<?= $filter===''?'selected':'' ?>" href="<?=e(route('reservations'))?>">All requests</a><?php foreach($allowed as $item):?><a class="<?= $filter===$item?'selected':'' ?>" href="<?=e(route('reservations',['status'=>$item]))?>"><?=e(ucfirst($item))?></a><?php endforeach;?></div>
<div class="glass panel table-panel"><?php if(!$rows):empty_state('calendar','No reservations found','There are no bookings in this category yet.',route('facilities'));else:?><div class="table-scroll"><table class="data-table"><thead><tr><th>Reservation</th><th>Facility</th><th>Schedule</th><th>Status</th><th></th></tr></thead><tbody><?php foreach($rows as $r):?><tr><td><strong><?=e($r['title'])?></strong><small>#<?= (int)$r['id'] ?> · <?=e(pretty_date($r['created_at'],'M j, Y'))?></small></td><td><?=e($r['facility_name'])?><small><?=e($r['facility_code'])?></small></td><td><?=e(pretty_date($r['starts_at'],'M j, Y'))?><small><?=e(pretty_date($r['starts_at'],'g:i A'))?> – <?=e(pretty_date($r['ends_at'],'g:i A'))?></small></td><td><?=status_pill($r['status'])?></td><td><a class="table-action" href="<?=e(route('reservation',['id'=>$r['id']]))?>">Details <?=icon('chevron',15)?></a></td></tr><?php endforeach;?></tbody></table></div><?php endif;?></div><p class="table-caption">Showing up to 150 most recent results.</p>
<?php render_footer(true);
}
function page_reservation(): void {
    $u=require_login();$r=fetch_one('SELECT r.*,f.name facility_name,f.code facility_code,f.location facility_location,f.category facility_category,users.full_name requester,users.email requester_email,rv.full_name reviewer FROM reservations r JOIN facilities f ON f.id=r.facility_id JOIN users ON users.id=r.user_id LEFT JOIN users rv ON rv.id=r.reviewed_by WHERE r.id=?',[id_param()]);
    if(!$r){http_response_code(404);render_message('Reservation not found','The requested record does not exist.');return;}
    if((int)$r['user_id'] !== (int)$u['id'] && !in_array($u['role'],['approver','admin'],true)){http_response_code(403);render_message('Access denied','This reservation belongs to another account.','danger');return;}
    $canCancel=in_array($r['status'],['pending','approved'],true)&&($u['role']==='admin'||((int)$r['user_id']===(int)$u['id'] && $r['starts_at']>date('Y-m-d H:i:s')));
    $canReview=$r['status']==='pending' && in_array($u['role'],['approver','admin'],true);
    $canComplete=$r['status']==='approved' && $r['ends_at']<=date('Y-m-d H:i:s') && in_array($u['role'],['approver','admin'],true);
    render_header('Reservation details','reservations',true);?>
<a class="back-link" href="<?=e(route((int)$r['user_id']===(int)$u['id']?'reservations':'approvals'))?>">← Back to reservations</a><div class="page-heading"><div><div class="eyebrow">REQUEST #<?= (int)$r['id'] ?></div><h1><?=e($r['title'])?></h1><p class="muted lead">Submitted <?=e(pretty_date($r['created_at']))?></p></div><?=status_pill($r['status'])?></div>
<div class="detail-layout"><div class="glass panel"><h2>Reservation information</h2><div class="info-rows"><div><span>Facility</span><strong><?=e($r['facility_name'])?> <small>· <?=e($r['facility_code'])?></small></strong></div><div><span>Location</span><strong><?=e($r['facility_location'])?></strong></div><div><span>Start</span><strong><?=e(pretty_date($r['starts_at']))?></strong></div><div><span>End</span><strong><?=e(pretty_date($r['ends_at']))?></strong></div><div><span>Participants</span><strong><?= (int)$r['attendee_count'] ?> people</strong></div><?php if(in_array($u['role'],['approver','admin'],true)):?><div><span>Requested by</span><strong><?=e($r['requester'])?> · <?=e($r['requester_email'])?></strong></div><?php endif;?></div><div class="divider-line"></div><h3>Purpose</h3><p class="detail-description"><?=nl2br(e($r['purpose']))?></p></div>
<aside><div class="glass panel"><div class="eyebrow">REQUEST STATUS</div><div class="large-status"><?=status_pill($r['status'])?></div><p class="muted"><?=match($r['status']){'pending'=>'The request is waiting for an authorized staff decision.','approved'=>'Approved for the specified facility and time.','rejected'=>'Staff reviewed the request and did not approve it.','cancelled'=>'The reservation has been cancelled.','completed'=>'This reservation was marked as completed.',default=>'Status updated.'}?></p><?php if($r['review_note']):?><div class="review-note"><strong>Staff note</strong><p><?=nl2br(e($r['review_note']))?></p></div><?php endif;?><?php if($r['reviewed_at']):?><p class="small-muted">Reviewed <?=e(pretty_date($r['reviewed_at']))?><?= $r['reviewer']?' by '.e($r['reviewer']):'' ?></p><?php endif;?>
<?php if($canCancel):?><?php form_open('cancel');?><input type="hidden" name="id" value="<?= (int)$r['id'] ?>"><button type="submit" class="btn btn-danger btn-block" data-confirm="Cancel this reservation? This cannot be undone."><?=icon('x',17)?> Cancel reservation</button></form><?php endif;?>
<?php if($canComplete):?><?php form_open('complete');?><input type="hidden" name="id" value="<?= (int)$r['id'] ?>"><button type="submit" class="btn btn-secondary btn-block">Mark as completed <?=icon('check',17)?></button></form><?php endif;?></div>
<?php if($canReview):?><div class="glass panel side-review"><div class="eyebrow">STAFF DECISION</div><h3>Review this request</h3><?php form_open('review');?><input type="hidden" name="id" value="<?= (int)$r['id'] ?>"><div class="field"><label for="review_note">Decision note <small>(required for rejection)</small></label><textarea name="review_note" id="review_note" maxlength="700" rows="3" placeholder="Notes for the requester"></textarea></div><div class="review-buttons"><button name="decision" value="approve" type="submit" class="btn btn-primary"><?=icon('check',17)?> Approve</button><button name="decision" value="reject" type="submit" class="btn btn-danger"><?=icon('x',17)?> Reject</button></div></form></div><?php endif;?></aside></div>
<?php render_footer(true);
}
function page_approvals(): void {
    require_role(['admin','approver']);
    $queue=fetch_all("SELECT r.*,f.name facility_name,f.code facility_code,u.full_name requester FROM reservations r JOIN facilities f ON f.id=r.facility_id JOIN users u ON u.id=r.user_id WHERE r.status='pending' ORDER BY r.starts_at ASC LIMIT 150");
    $decisions=fetch_all("SELECT r.id,r.title,r.status,r.reviewed_at,f.name facility_name,u.full_name requester FROM reservations r JOIN facilities f ON f.id=r.facility_id JOIN users u ON u.id=r.user_id WHERE r.status IN ('approved','rejected') ORDER BY r.reviewed_at DESC LIMIT 10");
    render_header('Review requests','approvals',true);?>
<div class="page-heading"><div><div class="eyebrow">STAFF WORKSPACE</div><h1>Review reservation requests.</h1><p class="muted lead">Approve eligible bookings, check conflicts, and record decisions.</p></div><div class="subtle-count"><?=count($queue)?> pending</div></div>
<div class="glass panel"><div class="panel-head"><div><h2>Awaiting your decision</h2><p class="muted">Approvals verify facility hours, capacity and schedule availability.</p></div></div><?php if(!$queue):empty_state('check','All caught up','There are no requests waiting for review.');else:?><div class="table-scroll"><table class="data-table"><thead><tr><th>Request</th><th>Applicant</th><th>Facility</th><th>Schedule</th><th></th></tr></thead><tbody><?php foreach($queue as $r):?><tr><td><strong><?=e($r['title'])?></strong><small>#<?= (int)$r['id'] ?> · <?= (int)$r['attendee_count'] ?> participants</small></td><td><?=e($r['requester'])?></td><td><?=e($r['facility_name'])?><small><?=e($r['facility_code'])?></small></td><td><?=e(pretty_date($r['starts_at'],'M j, Y'))?><small><?=e(pretty_date($r['starts_at'],'g:i A'))?>–<?=e(pretty_date($r['ends_at'],'g:i A'))?></small></td><td><a class="table-action" href="<?=e(route('reservation',['id'=>$r['id']]))?>">Review <?=icon('arrow',15)?></a></td></tr><?php endforeach;?></tbody></table></div><?php endif;?></div>
<div class="glass panel panel-spaced"><div class="panel-head"><h2>Recently reviewed</h2></div><?php if(!$decisions):empty_state('file','No review history yet','Completed decisions will appear here.');else:?><div class="table-scroll"><table class="data-table"><thead><tr><th>Reservation</th><th>Requested by</th><th>Facility</th><th>Decision</th><th></th></tr></thead><tbody><?php foreach($decisions as $r):?><tr><td><strong><?=e($r['title'])?></strong><small>#<?= (int)$r['id'] ?></small></td><td><?=e($r['requester'])?></td><td><?=e($r['facility_name'])?></td><td><?=status_pill($r['status'])?></td><td><a class="table-action" href="<?=e(route('reservation',['id'=>$r['id']]))?>">View</a></td></tr><?php endforeach;?></tbody></table></div><?php endif;?></div>
<?php render_footer(true);
}
function page_manage_facilities(): void {
    require_role(['admin']);$rows=fetch_all('SELECT f.*,(SELECT COUNT(*) FROM reservations r WHERE r.facility_id=f.id AND r.status="approved" AND r.ends_at > NOW()) upcoming FROM facilities f ORDER BY f.created_at DESC LIMIT 200');
    render_header('Manage facilities','manage_facilities',true);?>
<div class="page-heading"><div><div class="eyebrow">ADMINISTRATION</div><h1>Manage facilities</h1><p class="muted lead">Keep facility details, capacities and operating hours accurate.</p></div><a class="btn btn-primary" href="<?=e(route('facility_editor'))?>"><?=icon('plus',17)?> Add facility</a></div>
<div class="glass panel table-panel"><div class="table-scroll"><table class="data-table"><thead><tr><th>Facility</th><th>Category</th><th>Capacity</th><th>Status</th><th>Upcoming</th><th></th></tr></thead><tbody><?php foreach($rows as $f):?><tr><td><strong><?=e($f['name'])?></strong><small><?=e($f['code'])?> · <?=e($f['location'])?></small></td><td><?=e($f['category'])?></td><td><?= (int)$f['capacity'] ?> people</td><td><?=status_pill($f['status'])?></td><td><?= (int)$f['upcoming'] ?></td><td><a class="table-action" href="<?=e(route('facility_editor',['id'=>$f['id']]))?>"><?=icon('edit',15)?> Edit</a></td></tr><?php endforeach;?></tbody></table></div></div><p class="table-caption">Inactive facilities are hidden from public browsing; existing reservation history is preserved.</p>
<?php render_footer(true);
}
function page_facility_editor(): void {
    require_role(['admin']);$id=id_param();$f=$id?fetch_one('SELECT * FROM facilities WHERE id=?',[$id]):null;
    if($id && !$f){http_response_code(404);render_message('Facility not found','No facility has that ID.');return;}
    render_header($f?'Edit facility':'Add facility','manage_facilities',true);?>
<a class="back-link" href="<?=e(route('manage_facilities'))?>">← Back to facility management</a><div class="page-heading"><div><div class="eyebrow">ADMINISTRATION</div><h1><?= $f?'Edit facility':'Create a facility' ?></h1><p class="muted lead">Changes to schedule or capacity cannot invalidate already approved future bookings.</p></div></div>
<div class="glass panel editor-panel"><?php form_open('facility_save');?><input type="hidden" name="id" value="<?= $f?(int)$f['id']:0 ?>"><div class="form-grid"><div class="field"><label for="name">Facility name *</label><input id="name" name="name" required minlength="3" maxlength="110" value="<?=e($f['name']??'')?>" placeholder="e.g. Technology Lecture Hall"></div><div class="field"><label for="code">Unique room code *</label><input id="code" name="code" required minlength="3" maxlength="24" pattern="[A-Za-z0-9-]{3,24}" value="<?=e($f['code']??'')?>" placeholder="e.g. HALL-305"></div><div class="field"><label for="category">Category *</label><select id="category" name="category"><?php foreach(['Classroom','Laboratory','Meeting Room','Auditorium','Sports','Other'] as $c):?><option <?=($f['category']??'Other')===$c?'selected':''?> value="<?=e($c)?>"><?=e($c)?></option><?php endforeach;?></select></div><div class="field"><label for="capacity">Maximum capacity *</label><input id="capacity" type="number" min="1" max="10000" name="capacity" required value="<?=e((string)($f['capacity']??40))?>"></div><div class="field full"><label for="location">Location *</label><input id="location" name="location" required minlength="3" maxlength="160" value="<?=e($f['location']??'')?>" placeholder="e.g. Academic Hall, 2nd Floor"></div><div class="field full"><label for="description">Description</label><textarea id="description" rows="4" name="description" maxlength="2000" placeholder="Tell students and staff about this space"><?=e($f['description']??'')?></textarea></div><div class="field full"><label for="amenities">Amenities (separated by commas)</label><input id="amenities" name="amenities" maxlength="300" value="<?=e($f['amenities']??'')?>" placeholder="e.g. Projector, Wi-Fi, Air Conditioning"></div><div class="field"><label for="opens_at">Opening time *</label><input id="opens_at" name="opens_at" type="time" required value="<?=e(substr($f['opens_at']??'07:00',0,5))?>"></div><div class="field"><label for="closes_at">Closing time *</label><input id="closes_at" name="closes_at" type="time" required value="<?=e(substr($f['closes_at']??'21:00',0,5))?>"></div><div class="field full"><label for="status">Availability status *</label><select id="status" name="status"><option value="available" <?=($f['status']??'available')==='available'?'selected':''?>>Available</option><option value="maintenance" <?=($f['status']??'')==='maintenance'?'selected':''?>>Maintenance</option><option value="inactive" <?=($f['status']??'')==='inactive'?'selected':''?>>Inactive</option></select></div></div><div class="form-actions"><a href="<?=e(route('manage_facilities'))?>" class="btn btn-secondary">Go back</a><button type="submit" class="btn btn-primary"><?=icon('check',18)?> <?= $f?'Save changes':'Create facility' ?></button></div></form></div>
<?php render_footer(true);
}
function page_manage_users(): void {
    require_role(['admin']);$rows=fetch_all("SELECT id,full_name,username,email,role,status,created_at,last_login_at FROM users ORDER BY created_at DESC LIMIT 200");
    render_header('User access','manage_users',true);?>
<div class="page-heading"><div><div class="eyebrow">ACCESS MANAGEMENT</div><h1>User permissions</h1><p class="muted lead">Assign approvers and disable accounts using least-privilege roles.</p></div></div>
<div class="soft-alert margin-bottom"><?=icon('shield',19)?> <span>New registrations are members. Only administrators can grant reviewer permissions. Admin accounts cannot be edited here.</span></div>
<div class="glass panel user-cards"><?php foreach($rows as $row):?><div class="user-row"><div class="avatar user-avatar"><?=e(strtoupper(substr($row['full_name'],0,1)))?></div><div class="user-info"><strong><?=e($row['full_name'])?></strong><span>@<?=e($row['username'])?> · <?=e($row['email'])?></span><small>Joined <?=e(pretty_date($row['created_at'],'M j, Y'))?></small></div><?php if($row['role']==='admin'):?><span class="pill pill-success">Administrator</span><?php else:?><?php form_open('user_update');?><input type="hidden" name="id" value="<?= (int)$row['id'] ?>"><div class="inline-role-form"><select name="role" aria-label="Role for <?=e($row['username'])?>"><option value="member" <?=$row['role']==='member'?'selected':''?>>Member</option><option value="approver" <?=$row['role']==='approver'?'selected':''?>>Approver</option></select><select name="status" aria-label="Account status for <?=e($row['username'])?>"><option value="active" <?=$row['status']==='active'?'selected':''?>>Active</option><option value="disabled" <?=$row['status']==='disabled'?'selected':''?>>Disabled</option></select><button type="submit" class="btn btn-secondary btn-small">Save</button></div></form><?php endif;?></div><?php endforeach;?></div>
<?php render_footer(true);
}
function report_window(): array {
    $from=query_str('from')?:date('Y-m-01');$to=query_str('to')?:date('Y-m-t');
    foreach([$from,$to] as $d){if(!preg_match('/^\d{4}-\d{2}-\d{2}$/D',$d)||!checkdate((int)substr($d,5,2),(int)substr($d,8,2),(int)substr($d,0,4)))throw new DomainException('Invalid report dates.');}
    if($to<$from)throw new DomainException('Report end date cannot be before the start date.');
    $status=query_str('status');if(!in_array($status,['','pending','approved','rejected','cancelled','completed'],true))$status='';
    return [$from,$to,$status];
}
function report_rows(string $from,string $to,string $status,int $limit): array {
    $sql='SELECT r.id,r.title,r.purpose,r.attendee_count,r.starts_at,r.ends_at,r.status,r.created_at,r.reviewed_at,r.review_note,u.full_name requester,u.email,f.name facility,f.code facility_code FROM reservations r JOIN users u ON u.id=r.user_id JOIN facilities f ON f.id=r.facility_id WHERE r.created_at>=? AND r.created_at < DATE_ADD(?,INTERVAL 1 DAY)';
    $params=[$from.' 00:00:00',$to];
    if($status!==''){$sql.=' AND r.status=?';$params[]=$status;}
    $sql.=' ORDER BY r.created_at DESC LIMIT '.(int)$limit;
    return fetch_all($sql,$params);
}
function page_reports(): void {
    require_role(['admin']);
    try {[$from,$to,$status]=report_window();}catch(DomainException $e){flash('warning',$e->getMessage());go('reports');}
    $rows=report_rows($from,$to,$status,150);
    $totals=fetch_all("SELECT status,COUNT(*) total FROM reservations WHERE created_at>=? AND created_at < DATE_ADD(?,INTERVAL 1 DAY) GROUP BY status",[$from.' 00:00:00',$to]);
    $sum=array_sum(array_column($totals,'total'));
    render_header('Reports & exports','reports',true);?>
<div class="page-heading"><div><div class="eyebrow">BOOKING ANALYTICS</div><h1>Reports & exports</h1><p class="muted lead">Analyze activity and download spreadsheet-ready records.</p></div><a class="btn btn-primary" href="<?=e(route('export',['from'=>$from,'to'=>$to,'status'=>$status]))?>"><?=icon('download',17)?> Export CSV</a></div>
<form class="glass filters report-filter" method="get" action="<?=e(route('reports'))?>"><input type="hidden" name="page" value="reports"><div class="field"><label for="from">From</label><input name="from" id="from" type="date" required value="<?=e($from)?>"></div><div class="field"><label for="to">To</label><input name="to" id="to" type="date" required value="<?=e($to)?>"></div><div class="field"><label for="status">Status</label><select name="status" id="status"><option value="">All</option><?php foreach(['pending','approved','rejected','cancelled','completed'] as $s):?><option value="<?=e($s)?>" <?=$s===$status?'selected':''?>><?=e(ucfirst($s))?></option><?php endforeach;?></select></div><button class="btn btn-secondary" type="submit">Apply filters</button></form>
<div class="metrics-grid reports-stats"><div class="metric glass"><div class="metric-icon lavender"><?=icon('calendar')?></div><p>Total requests</p><strong><?= $sum ?></strong></div><?php foreach(['approved','pending','rejected'] as $key):?><div class="metric glass"><div class="metric-icon <?=$key==='approved'?'mint':($key==='pending'?'amber':'blue')?>"><?=icon($key==='approved'?'check':($key==='pending'?'clock':'alert'))?></div><p><?=e(ucfirst($key))?></p><strong><?= (int)(array_column($totals,'total','status')[$key]??0) ?></strong></div><?php endforeach;?></div>
<div class="glass panel"><div class="panel-head"><h2>Reservation report</h2></div><?php if(!$rows):empty_state('file','No records in this period','Choose another date range or status.');else:?><div class="table-scroll"><table class="data-table"><thead><tr><th>#</th><th>Event</th><th>Facility</th><th>Requester</th><th>Schedule</th><th>Status</th></tr></thead><tbody><?php foreach($rows as $r):?><tr><td>#<?= (int)$r['id'] ?></td><td><?=e($r['title'])?></td><td><?=e($r['facility'])?></td><td><?=e($r['requester'])?></td><td><?=e(pretty_date($r['starts_at'],'M j, Y g:i A'))?></td><td><?=status_pill($r['status'])?></td></tr><?php endforeach;?></tbody></table></div><?php endif;?></div><p class="table-caption">The table displays up to 150 rows. Export CSV includes up to 5,000 records from the selected range.</p>
<?php render_footer(true);
}
function csv_safe(string $value): string {
    // Protect spreadsheet software from interpreting user-supplied cell values as formulas.
    if(preg_match('/^[\x00-\x20]*[=+\-@]/u',$value))return "'".$value;
    return $value;
}
function page_export(): void {
    require_role(['admin']);
    try {[$from,$to,$status]=report_window();}catch(DomainException $ex){flash('danger',$ex->getMessage());go('reports');}
    $rows=report_rows($from,$to,$status,5000);
    audit('report.export','reservation',null,'Exported date-limited reservation CSV');
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="securespace_report_'.$from.'_to_'.$to.'.csv"');
    $out=fopen('php://output','wb');
    fwrite($out,"\xEF\xBB\xBF");
    fputcsv($out,['ID','Title','Purpose','Facility','Room Code','Requester','Email','Participants','Start','End','Status','Requested','Reviewed','Review Note'],',','"','');
    foreach($rows as $row)fputcsv($out,array_map(static fn($v)=>csv_safe((string)($v??'')),[$row['id'],$row['title'],$row['purpose'],$row['facility'],$row['facility_code'],$row['requester'],$row['email'],$row['attendee_count'],$row['starts_at'],$row['ends_at'],$row['status'],$row['created_at'],$row['reviewed_at'],$row['review_note']]),',','"','');
    fclose($out);exit;
}
function page_audit(): void {
    require_role(['admin']);$events=fetch_all('SELECT a.*,u.full_name actor FROM audit_logs a LEFT JOIN users u ON u.id=a.actor_id ORDER BY a.created_at DESC LIMIT 200');
    render_header('Security audit log','audit',true);?>
<div class="page-heading"><div><div class="eyebrow">SECURITY MONITORING</div><h1>Audit log</h1><p class="muted lead">A record of important account, facility, and reservation actions.</p></div></div>
<div class="soft-alert margin-bottom"><?=icon('lock',18)?> Security logs are restricted to administrators. Passwords and raw session tokens are never recorded.</div>
<div class="glass panel"><div class="table-scroll"><table class="data-table"><thead><tr><th>Timestamp</th><th>Actor</th><th>Event</th><th>Target</th><th>IP address</th><th>Details</th></tr></thead><tbody><?php foreach($events as $a):?><tr><td><?=e(pretty_date($a['created_at']))?></td><td><?=e($a['actor']??'System / guest')?></td><td><span class="audit-code"><?=e($a['event'])?></span></td><td><?=e($a['entity_type'])?> <?= $a['entity_id']?'#'.(int)$a['entity_id']:'' ?></td><td><code><?=e($a['ip_address'])?></code></td><td><?=e($a['summary'])?></td></tr><?php endforeach;?></tbody></table></div><?php if(!$events)empty_state('shield','No recorded activity','Audit entries appear as the application is used.');?></div><p class="table-caption">Showing 200 most recent audit events.</p>
<?php render_footer(true);
}
function page_profile(): void {
    $u=require_login();$extra=fetch_one('SELECT created_at,last_login_at FROM users WHERE id=?',[$u['id']]);
    render_header('My profile','profile',true);?>
<div class="page-heading"><div><div class="eyebrow">ACCOUNT SETTINGS</div><h1>Personal settings</h1><p class="muted lead">Manage your profile and keep your password secure.</p></div></div>
<div class="profile-top glass"><div class="avatar profile-avatar"><?=e(strtoupper(substr($u['full_name'],0,1)))?></div><div><h2><?=e($u['full_name'])?></h2><p>@<?=e($u['username'])?> · <?=e($u['email'])?></p></div><?=status_pill($u['status'])?></div>
<div class="dash-columns"><div class="glass panel"><h2>Profile information</h2><?php form_open('profile_update');?><div class="field"><label for="full_name">Full name</label><input id="full_name" name="full_name" required minlength="3" maxlength="100" value="<?=e($u['full_name'])?>"></div><div class="field"><label>Username</label><input disabled value="<?=e($u['username'])?>"><small>Username is fixed after registration.</small></div><div class="field"><label>Email address</label><input disabled value="<?=e($u['email'])?>"><small>Ask an administrator if your identity needs correction.</small></div><button class="btn btn-primary" type="submit">Save profile <?=icon('check',17)?></button></form></div>
<div class="glass panel"><h2>Change password</h2><?php form_open('password_update');?><div class="field"><label for="current_password">Current password</label><input id="current_password" type="password" name="current_password" required autocomplete="current-password"></div><div class="field"><label for="new_password">New password</label><input id="new_password" type="password" name="new_password" required minlength="10" maxlength="72" autocomplete="new-password"></div><div class="field"><label for="confirm_password">Confirm new password</label><input id="confirm_password" type="password" name="confirm_password" required minlength="10" maxlength="72" autocomplete="new-password"></div><button type="submit" class="btn btn-primary">Update password <?=icon('lock',16)?></button></form><p class="small-muted">Changing your password invalidates your other login sessions.</p></div></div>
<div class="glass panel panel-spaced"><h2>Account security</h2><div class="security-grid"><div><?=icon('shield',22)?><div><strong>Access level</strong><span><?=e(ucfirst($u['role']))?></span></div></div><div><?=icon('clock',22)?><div><strong>Last sign-in</strong><span><?=e(pretty_date($extra['last_login_at']))?></span></div></div><div><?=icon('calendar',22)?><div><strong>Account created</strong><span><?=e(pretty_date($extra['created_at']))?></span></div></div></div></div>
<?php render_footer(true);
}
function page_notifications(): void {
    $u=require_login();$rows=fetch_all('SELECT * FROM notifications WHERE user_id=? ORDER BY created_at DESC LIMIT 100',[$u['id']]);
    render_header('Notifications','notifications',true);?>
<div class="page-heading"><div><div class="eyebrow">MESSAGE CENTER</div><h1>Notifications</h1><p class="muted lead">Stay informed about reservation updates and reviews.</p></div><?php if($rows):?><?php form_open('notifications_read');?><button class="btn btn-secondary" type="submit"><?=icon('check',16)?> Mark all as read</button></form><?php endif;?></div>
<div class="glass panel notice-list"><?php if(!$rows):empty_state('bell','All quiet for now','Reservation updates and staff messages will appear here.');else:foreach($rows as $n):?><a href="<?=e(route(in_array($n['target_page'],['reservation','notifications'],true)?$n['target_page']:'notifications',$n['target_page']==='reservation'&&$n['target_id']?['id'=>$n['target_id']]:[]))?>" class="notice-row <?= $n['read_at']?'':'unread' ?>"><div class="notice-icon"><?=icon('bell',20)?></div><div><strong><?=e($n['message'])?></strong><span><?=e(pretty_date($n['created_at']))?></span></div><?php if(!$n['read_at']):?><span class="unread-dot"></span><?php endif;?></a><?php endforeach;endif;?></div>
<?php render_footer(true);
}
