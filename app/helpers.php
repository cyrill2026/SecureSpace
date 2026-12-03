<?php
declare(strict_types=1);

function base_path(): string {
    $dir = str_replace('\\', '/', dirname((string)($_SERVER['SCRIPT_NAME'] ?? '/index.php')));
    return $dir === '/' || $dir === '.' ? '' : rtrim($dir, '/');
}
function asset(string $path): string { return base_path() . '/assets/' . ltrim($path, '/'); }
function route(string $page = 'home', array $params = []): string {
    $query = array_merge(['page' => $page], $params);
    return base_path() . '/index.php?' . http_build_query($query, '', '&', PHP_QUERY_RFC3986);
}
function e(?string $text): string { return htmlspecialchars((string)$text, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }
function post_str(string $key): string { return trim((string)($_POST[$key] ?? '')); }
function query_str(string $key): string { return trim((string)($_GET[$key] ?? '')); }
function id_param(string $key = 'id'): int { return max(0, filter_var($_GET[$key] ?? 0, FILTER_VALIDATE_INT) ?: 0); }
function post_id(string $key = 'id'): int { return max(0, filter_var($_POST[$key] ?? 0, FILTER_VALIDATE_INT) ?: 0); }
function flash(string $type, string $message): void { $_SESSION['flashes'][] = ['type'=>$type, 'message'=>$message]; }
function pull_flashes(): array { $messages = $_SESSION['flashes'] ?? []; unset($_SESSION['flashes']); return $messages; }
function redirect(string $url): never { header('Location: ' . $url, true, 303); exit; }
function go(string $page, array $params=[]): never { redirect(route($page, $params)); }
function pretty_date(?string $date, string $format='M j, Y · g:i A'): string {
    if (!$date) return '—';
    try { return (new DateTimeImmutable($date, new DateTimeZone(APP_TIMEZONE)))->format($format); }
    catch (Throwable) { return '—'; }
}
function status_class(string $status): string {
    return in_array($status, ['approved','available','active','completed'], true) ? 'success' :
        (in_array($status, ['pending','maintenance'], true) ? 'pending' :
        (in_array($status, ['rejected','cancelled','disabled','inactive'], true) ? 'danger' : 'muted'));
}
function status_pill(string $status): string { return '<span class="pill pill-' . status_class($status) . '"><span class="pill-dot"></span>' . e(ucfirst($status)) . '</span>'; }
function section_title(string $eyebrow, string $title, string $sub = ''): void {
    echo '<div class="section-head"><div><div class="eyebrow">' . e($eyebrow) . '</div><h1>' . e($title) . '</h1>';
    if ($sub !== '') echo '<p class="muted lead">' . e($sub) . '</p>';
    echo '</div></div>';
}
function icon(string $name, int $size = 20): string {
    $paths = [
        'shield'=>'<path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10Z"/><path d="m9 12 2 2 4-4"/>',
        'calendar'=>'<rect x="3" y="5" width="18" height="16" rx="2"/><path d="M16 3v4M8 3v4M3 10h18"/>',
        'grid'=>'<rect x="3" y="3" width="7" height="7" rx="1"/><rect x="14" y="3" width="7" height="7" rx="1"/><rect x="3" y="14" width="7" height="7" rx="1"/><rect x="14" y="14" width="7" height="7" rx="1"/>',
        'building'=>'<rect x="4" y="3" width="16" height="18" rx="2"/><path d="M9 21v-5h6v5M8 7h2M14 7h2M8 11h2M14 11h2"/>',
        'clock'=>'<circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/>',
        'check'=>'<path d="m4 12 5 5L20 6"/>',
        'chevron'=>'<path d="m9 18 6-6-6-6"/>',
        'arrow'=>'<path d="M4 12h16m-7-7 7 7-7 7"/>',
        'plus'=>'<path d="M12 5v14M5 12h14"/>',
        'users'=>'<circle cx="9" cy="8" r="3"/><path d="M3 20v-2a6 6 0 0 1 12 0v2M16 5a3 3 0 0 1 0 6m2 3a5 5 0 0 1 3 5"/>',
        'user'=>'<circle cx="12" cy="8" r="4"/><path d="M4 21v-2a8 8 0 0 1 16 0v2"/>',
        'lock'=>'<rect x="5" y="10" width="14" height="11" rx="2"/><path d="M8 10V7a4 4 0 0 1 8 0v3"/>',
        'eye'=>'<path d="M2 12s4-7 10-7 10 7 10 7-4 7-10 7S2 12 2 12Z"/><circle cx="12" cy="12" r="3"/>',
        'logout'=>'<path d="M10 17l5-5-5-5m5 5H3m9-9h6a3 3 0 0 1 3 3v12a3 3 0 0 1-3 3h-6"/>',
        'bell'=>'<path d="M18 8a6 6 0 0 0-12 0c0 7-3 7-3 9h18c0-2-3-2-3-9M10 21h4"/>',
        'search'=>'<circle cx="11" cy="11" r="7"/><path d="m20 20-4-4"/>',
        'filter'=>'<path d="M4 6h16M7 12h10m-7 6h4"/>',
        'chart'=>'<path d="M3 3v18h18M7 16v-4m5 4V8m5 8V5"/>',
        'file'=>'<path d="M5 3h9l5 5v13H5zM14 3v5h5M8 13h8M8 17h6"/>',
        'edit'=>'<path d="m4 20 4-1 11-11-3-3L5 16zM14 7l3 3"/>',
        'alert'=>'<path d="M12 3 2 21h20L12 3ZM12 10v5m0 3h.01"/>',
        'info'=>'<circle cx="12" cy="12" r="10"/><path d="M12 11v6m0-10h.01"/>',
        'x'=>'<path d="M6 6l12 12M18 6 6 18"/>',
        'menu'=>'<path d="M4 6h16M4 12h16M4 18h16"/>',
        'download'=>'<path d="M12 3v13m-5-5 5 5 5-5M4 18v3h16v-3"/>',
        'spark'=>'<path d="m12 2 2.5 7.5L22 12l-7.5 2.5L12 22l-2.5-7.5L2 12l7.5-2.5L12 2Z"/>',
        'mail'=>'<rect x="3" y="5" width="18" height="14" rx="2"/><path d="m3 7 9 6 9-6"/>',
        'pin'=>'<path d="M20 10c0 6-8 12-8 12S4 16 4 10a8 8 0 0 1 16 0Z"/><circle cx="12" cy="10" r="3"/>',
        'key'=>'<circle cx="8" cy="15" r="4"/><path d="m11 12 9-9 2 2-2 2 1 1-3 3-1-1-4 4"/>',
        'layers'=>'<path d="m12 3 10 6-10 6L2 9l10-6Zm-10 11 10 6 10-6M2 18l10 4 10-4"/>',
        'settings'=>'<circle cx="12" cy="12" r="3"/><path d="M4 12a8 8 0 0 1 16 0 8 8 0 0 1-16 0Z"/>',
    ];
    $path = $paths[$name] ?? $paths['shield'];
    return '<svg width="' . $size . '" height="' . $size . '" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' . $path . '</svg>';
}
function csrf_field(): string { return '<input type="hidden" name="csrf_token" value="' . e(csrf_token()) . '">'; }
function form_open(string $action): void { echo '<form method="post" action="' . e(route('home')) . '">' . csrf_field() . '<input type="hidden" name="action" value="' . e($action) . '">'; }
function fetch_one(string $sql, array $params=[]): ?array { $s=db()->prepare($sql);$s->execute($params);return $s->fetch() ?: null; }
function fetch_all(string $sql, array $params=[]): array { $s=db()->prepare($sql);$s->execute($params);return $s->fetchAll(); }
function scalar(string $sql, array $params=[]): int { $s=db()->prepare($sql);$s->execute($params);return (int)$s->fetchColumn(); }
