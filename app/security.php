<?php
declare(strict_types=1);

function db(): PDO {
    static $pdo = null;
    if ($pdo instanceof PDO) return $pdo;
    $dsn = 'mysql:host=' . DB_HOST . ';port=' . DB_PORT . ';dbname=' . DB_NAME . ';charset=utf8mb4';
    $pdo = new PDO($dsn, DB_USER, DB_PASSWORD, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
        PDO::ATTR_STRINGIFY_FETCHES => false,
    ]);
    $pdo->exec("SET time_zone = '+08:00'");
    return $pdo;
}
function csrf_token(): string {
    if (!isset($_SESSION['csrf_token'])) $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    return $_SESSION['csrf_token'];
}
function verify_csrf(): void {
    $given = $_POST['csrf_token'] ?? '';
    if (!is_string($given) || !hash_equals(csrf_token(), $given)) {
        if (function_exists('security_event')) security_event('CSRF_REJECTED');
        http_response_code(419);
        render_message('Security check failed', 'The form session has expired or the request was invalid. Go back, refresh the page, and try again.', 'warning');
        exit;
    }
}
function current_user(): ?array {
    static $cached = false;
    if ($cached !== false) return $cached;
    $id = (int)($_SESSION['user_id'] ?? 0);
    if (!$id) return $cached = null;
    $user = fetch_one('SELECT id, full_name, username, email, role, status, session_version, verified_at, created_at FROM users WHERE id = ?', [$id]);
    if (!$user || !$user['verified_at'] || $user['status'] !== 'active' || (int)$user['session_version'] !== (int)($_SESSION['session_version'] ?? 0)) {
        unset($_SESSION['user_id']);
        session_regenerate_id(true);
        return $cached = null;
    }
    return $cached = $user;
}
function require_login(): array {
    $user = current_user();
    if (!$user) { flash('warning', 'Please sign in to continue.'); go('login'); }
    return $user;
}
function require_role(array $roles): array {
    $user = require_login();
    if (!in_array($user['role'], $roles, true)) { http_response_code(403); render_message('Access denied', 'You do not have permission to view this page.', 'danger'); exit; }
    return $user;
}
function ip_address(): string { return substr((string)($_SERVER['REMOTE_ADDR'] ?? 'unknown'), 0, 45); }
function audit(string $event, string $entity = '', ?int $entityId = null, string $summary=''): void {
    $actor = (int)($_SESSION['user_id'] ?? 0);
    db()->prepare('INSERT INTO audit_logs (actor_id, event, entity_type, entity_id, summary, ip_address) VALUES (?, ?, ?, ?, ?, ?)')
        ->execute([$actor ?: null, substr($event, 0, 60), substr($entity,0,40), $entityId, substr($summary,0,255), ip_address()]);
}
function notify_user(int $id, string $message, string $page = 'notifications', ?int $resourceId=null): void {
    db()->prepare('INSERT INTO notifications (user_id, message, target_page, target_id) VALUES (?, ?, ?, ?)')
        ->execute([$id, substr($message,0,255), $page, $resourceId]);
}
function notify_reviewers(string $message, int $reservationId): void {
    $ids = fetch_all("SELECT id FROM users WHERE role IN ('admin','approver') AND status='active'");
    foreach ($ids as $user) notify_user((int)$user['id'], $message, 'reservation', $reservationId);
}
function validate_booking_window(string $from, string $to, array $facility): ?string {
    $tz = new DateTimeZone(APP_TIMEZONE);
    $start = DateTimeImmutable::createFromFormat('!Y-m-d\TH:i', $from, $tz);
    $end = DateTimeImmutable::createFromFormat('!Y-m-d\TH:i', $to, $tz);
    if (!$start || !$end || $start->format('Y-m-d\TH:i') !== $from || $end->format('Y-m-d\TH:i') !== $to)
        return 'Choose valid start and end dates and times.';
    $now = new DateTimeImmutable('now', $tz);
    if ($start <= $now) return 'The start time must be in the future.';
    if ($start > $now->modify('+90 days')) return 'Reservations can only be made up to 90 days ahead.';
    if ($start->format('Y-m-d') !== $end->format('Y-m-d')) return 'Reservations must start and end on the same day.';
    $minutes = ($end->getTimestamp() - $start->getTimestamp()) / 60;
    if ($minutes < 30 || $minutes > 480) return 'Choose a duration from 30 minutes to 8 hours.';
    $open = substr((string)$facility['opens_at'], 0, 5);
    $close = substr((string)$facility['closes_at'], 0, 5);
    if ($start->format('H:i') < $open || $end->format('H:i') > $close)
        return 'This facility can only be reserved between ' . $open . ' and ' . $close . '.';
    return null;
}
function overlap_exists(int $facilityId, string $start, string $end, int $ignore=0): bool {
    return scalar("SELECT COUNT(*) FROM reservations WHERE facility_id = ? AND status = 'approved' AND id <> ? AND starts_at < ? AND ends_at > ?",
        [$facilityId, $ignore, $end, $start]) > 0;
}
