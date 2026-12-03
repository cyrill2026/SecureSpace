<?php
declare(strict_types=1);
function render_header(string $title, string $active='home', bool $inside=false): void {
    $user = current_user();
    if ($inside && !$user) $inside=false;
    $unread = $user ? scalar('SELECT COUNT(*) FROM notifications WHERE user_id=? AND read_at IS NULL',[$user['id']]) : 0;
    $kinetic = !$inside && in_array((string)($_GET['page'] ?? ''), ['login','register'], true);
    $appName=APP_NAME;
    $pageTitle=e($title);$styles=e(asset('css/styles.css'));$scripts=e(asset('js/app.js'));
    ?><!doctype html>
<html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<meta name="description" content="SecureSpace — protected campus facility reservations and approvals.">
<meta name="color-scheme" content="dark"><title><?= $pageTitle ?> | <?= e($appName) ?></title>
<link rel="stylesheet" href="<?= $styles ?>"><link rel="stylesheet" href="<?=e(asset('css/premium.css'))?>"><?php if($kinetic): ?><link rel="stylesheet" href="<?=e(asset('css/kinetic.css'))?>"><script defer src="<?=e(asset('js/kinetic.js'))?>"></script><?php endif; ?><script defer src="<?= $scripts ?>"></script><script defer src="<?=e(asset('js/motion.js'))?>"></script><script defer src="<?=e(asset('js/it107.js'))?>"></script></head>
<body class="<?= $inside ? 'app-page' : 'public-page' ?><?=$kinetic?' ss-kinetic-page':''?>">
<div class="ambient ambient-one"></div><div class="ambient ambient-two"></div><div class="noise"></div>
<?php if($kinetic): ?><div class="ss-kinetic" aria-hidden="true"><div class="ss-gridplane"></div><div class="ss-aurora ss-a1"></div><div class="ss-aurora ss-a2"></div><div class="ss-aurora ss-a3"></div><div class="ss-ring ss-ring-one"></div><div class="ss-ring ss-ring-two"></div><div class="ss-ray ss-ray-one"></div><div class="ss-ray ss-ray-two"></div><div class="ss-ray ss-ray-three"></div><div class="ss-crosshair"></div><canvas id="ss-particle-canvas"></canvas><div class="ss-scene-label">SECURESPACE / AURORA INTERFACE · SYSTEM ONLINE</div></div><?php endif; ?>
<?php if ($inside): ?>
<div class="app-shell">
<aside class="sidebar" id="sidebar">
  <a class="brand" href="<?= e(route('dashboard')) ?>"><span class="brand-symbol"><?=icon('shield',23)?></span><span>Secure<span class="brand-accent">Space</span><small>FACILITY MANAGEMENT</small></span></a>
  <div class="side-label">WORKSPACE</div>
  <?php nav_link('dashboard','Overview','grid',$active); nav_link('facilities','Explore facilities','building',$active); nav_link('reservations','My reservations','calendar',$active); ?>
  <a class="navlink <?= $active==='notifications' ? 'active':'' ?>" href="<?=e(route('notifications'))?>"><?=icon('bell',19)?> Notifications <?php if($unread):?><span class="nav-count"><?= $unread>99?'99+':$unread ?></span><?php endif ?></a>
  <?php if (in_array($user['role'],['approver','admin'],true)): ?>
  <div class="side-label side-spaced">STAFF TOOLS</div>
  <?php nav_link('approvals','Review requests','check',$active); ?>
  <?php endif; ?>
  <?php if ($user['role']==='admin'): ?>
  <div class="side-label side-spaced">ADMINISTRATION</div>
  <?php nav_link('manage_facilities','Manage facilities','layers',$active); nav_link('manage_users','User access','users',$active); nav_link('reports','Reports & exports','chart',$active); nav_link('audit','Security audit log','lock',$active); nav_link('security_monitor','Security monitoring','shield',$active); ?>
  <?php endif; ?>
  <div class="sidebar-bottom"><div class="secure-note"><?=icon('shield',20)?><div><strong>Protected workspace</strong><span>Role-aware access & activity logs</span></div></div>
    <div class="side-profile"><div class="avatar"><?=e(strtoupper(substr($user['full_name'],0,1)))?></div><div class="side-profile-text"><strong><?=e($user['full_name'])?></strong><span><?=e(ucfirst($user['role']))?></span></div><a aria-label="Profile" title="Your profile" href="<?=e(route('profile'))?>"><?=icon('settings',19)?></a></div>
    <?php form_open('logout'); ?><button class="signout" type="submit"><?=icon('logout',17)?> Log out</button></form>
  </div>
</aside>
<div class="main-wrapper"><header class="topbar"><button class="menu-toggle" type="button" data-toggle-sidebar aria-label="Toggle menu" aria-expanded="false"><?=icon('menu',22)?></button><div class="topbar-crumb">SECURESPACE <span>/</span> <?=e($title)?></div><div class="topbar-actions"><a href="<?=e(route('notifications'))?>" class="icon-btn" aria-label="Notifications"><?=icon('bell',19)?><?php if($unread):?><span class="ping"></span><?php endif ?></a><a class="mini-avatar" title="My profile" href="<?=e(route('profile'))?>"><?=e(strtoupper(substr($user['full_name'],0,1)))?></a></div></header><main class="main-content">
<?php else: ?>
<header class="public-header"><div class="public-nav container"><a class="brand" href="<?=e(route('home'))?>"><span class="brand-symbol"><?=icon('shield',23)?></span><span>Secure<span class="brand-accent">Space</span><small>FACILITY MANAGEMENT</small></span></a>
<nav class="public-links"><a href="<?=e(route('home'))?>">Home</a><a href="<?=e(route('facilities'))?>">Facilities</a></nav><div class="nav-cta"><?php if ($user): ?><a class="btn btn-primary btn-small" href="<?=e(route('dashboard'))?>">Dashboard <?=icon('arrow',16)?></a><?php else: ?><a class="nav-login" href="<?=e(route('login'))?>">Sign in</a><a class="btn btn-primary btn-small" href="<?=e(route('register'))?>">Get started <?=icon('arrow',16)?></a><?php endif ?></div></div></header>
<main class="public-content">
<?php endif; ?>
<?php foreach (pull_flashes() as $flash): ?><div class="toast toast-<?=e($flash['type'])?>" role="status"><span><?=icon($flash['type']==='success'?'check':'info',18)?></span><?=e($flash['message'])?><button class="toast-close" aria-label="Dismiss message" type="button" data-dismiss-toast><?=icon('x',16)?></button></div><?php endforeach; ?>
<?php }
function nav_link(string $page, string $label, string $symbol, string $active): void {
    echo '<a class="navlink ' . ($active===$page?'active':'') . '" href="' . e(route($page)) . '">' . icon($symbol,19) . '<span>' . e($label) . '</span>' . ($active===$page?'<span class="active-indicator"></span>':'') . '</a>';
}
function render_footer(bool $inside=false): void { ?>
<?php if ($inside): ?></main><footer class="app-footer"><span>© <?=date('Y')?> SecureSpace · Educational demonstration system</span><span><?=icon('lock',14)?> Secure access enabled</span></footer></div></div><div class="mobile-overlay" data-close-sidebar></div>
<?php else: ?></main><footer class="public-footer"><div class="container footer-inner"><span>© <?=date('Y')?> SecureSpace · Educational demonstration system</span><span>Built with PHP + MySQL · Privacy by design</span></div></footer><?php endif; ?>
<script src="<?=e(asset('js/lockout.js'))?>" defer></script>
</body></html>
<?php }
function render_message(string $title, string $message, string $type='warning'): void {
    render_header($title);
    echo '<section class="container message-stage"><div class="glass message-card"><div class="hero-icon">' . icon($type==='danger'?'lock':'alert',30) . '</div><h1>' . e($title) . '</h1><p class="muted">' . e($message) . '</p><a class="btn btn-primary" href="' . e(route('home')) . '">Return to home ' . icon('arrow',17) . '</a></div></section>';
    render_footer();
}
function empty_state(string $symbol,string $title,string $description,?string $href=null,string $label='Explore facilities'): void {
    echo '<div class="empty-state"><div class="empty-icon">' . icon($symbol,29) . '</div><h3>' . e($title) . '</h3><p>' . e($description) . '</p>';
    if($href) echo '<a class="btn btn-secondary" href="' . e($href) . '">' . e($label) . ' ' . icon('arrow',16) . '</a>';
    echo '</div>';
}
function facility_visual(array $facility): string {
    $theme = match($facility['category']){'Classroom'=>'classroom','Laboratory'=>'laboratory','Meeting Room'=>'meeting','Auditorium'=>'auditorium','Sports'=>'sports',default=>'other'};
    $symbol=match($facility['category']){'Sports'=>'spark','Laboratory'=>'layers','Auditorium'=>'users','Meeting Room'=>'grid',default=>'building'};
    return '<div class="facility-art art-' . $theme . '"><div class="art-orbit art-orbit-a"></div><div class="art-orbit art-orbit-b"></div><div class="facility-art-inner">' . icon($symbol,43) . '</div><span class="art-code">' . e($facility['code']) . '</span></div>';
}
function facility_card(array $f): void { ?>
<article class="glass facility-card"><?=facility_visual($f)?><div class="facility-card-body"><div class="card-meta"><span class="category-label"><?=e($f['category'])?></span><?=status_pill($f['status'])?></div><h3><?=e($f['name'])?></h3><p class="facility-location"><?=icon('pin',15)?> <?=e($f['location'])?></p><div class="card-bottom"><span><?=icon('users',16)?> Up to <?= (int)$f['capacity'] ?> people</span><a href="<?=e(route('facility',['id'=>$f['id']]))?>" class="text-link">View space <?=icon('arrow',16)?></a></div></div></article>
<?php }
