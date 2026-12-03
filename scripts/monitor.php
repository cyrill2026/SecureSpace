<?php
declare(strict_types=1);
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
require dirname(__DIR__) . '/app/config.php';
require dirname(__DIR__) . '/app/security.php';
date_default_timezone_set('Asia/Manila');
$now = new DateTimeImmutable('now', new DateTimeZone('Asia/Manila'));
$start = $now->modify('-24 hours')->format('Y-m-d H:i:s');
$db = db();
$stmt = $db->prepare('SELECT event_type,username_typed,ip_address,created_at FROM security_events WHERE created_at >= ? ORDER BY created_at');
$stmt->execute([$start]);
$events = $stmt->fetchAll();
$failIp=[]; $accountIps=[]; $otpTimes=[]; $findings=[];
foreach ($events as $e) {
  $ip=$e['ip_address']; $user=$e['username_typed']; $t=strtotime($e['created_at']);
  if ($e['event_type'] === 'LOGIN_FAILED') { $failIp[$ip][]=$user; $accountIps[$user][$ip]=true; }
  if ($e['event_type'] === 'OTP_FAILED') { $otpTimes[$user][]=$t; }
  if ($e['event_type'] === 'LOGIN_SUCCESS' && (int)date('G',$t) < 5) {
     $findings['off-hours|'.$user]=['OFF_HOURS_LOGIN',$user,'MED','Successful login between 00:00 and 05:00 PHT'];
  }
}
foreach ($failIp as $ip=>$names) if (count($names) >= IP_BLOCK_THRESHOLD) {
 $findings['ip|'.$ip]=['IP_OVER_THRESHOLD',$ip,'HIGH',count($names).' failures across '.count(array_unique($names)).' usernames in 24 hours'];
}
foreach ($accountIps as $name=>$ips) if (count($ips) >= 3) {
 $findings['account|'.$name]=['ACCOUNT_TARGETED',$name,'MED','Failures from '.count($ips).' distinct IP addresses'];
}
foreach ($otpTimes as $name=>$times) {
 sort($times); $left=0;
 for($right=0;$right<count($times);$right++) {
   while($times[$right]-$times[$left] > 600) $left++;
   if($right-$left+1 >= 5) {
     $findings['otp|'.$name]=['OTP_GUESSING',$name,'MED','5 or more failed OTPs within 10 minutes']; break;
   }
 }
}
$insert=$db->prepare('INSERT IGNORE INTO security_flags (pattern,target,severity,details,flag_date) VALUES (?,?,?,?,?)');
$new=0; $existing=0;
echo 'SecureSpace Monitoring Report - '.$now->format('Y-m-d H:i:s').' PHT'.PHP_EOL;
echo 'Scanned: '.count($events).' events (last 24 hours)'.PHP_EOL;
foreach ($findings as [$pattern,$target,$severity,$details]) {
 $insert->execute([$pattern,$target,$severity,$details,$now->format('Y-m-d')]);
 $new += $insert->rowCount(); $existing += $insert->rowCount() === 0 ? 1 : 0;
 echo '['.$severity.'] '.$pattern.' | '.$target.' | '.$details.PHP_EOL;
}
echo "New flags written: $new   Already flagged today: $existing".PHP_EOL;
