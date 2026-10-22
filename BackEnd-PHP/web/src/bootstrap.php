<?php
declare(strict_types=1);

define('WEB_ROOT', dirname(__DIR__));

date_default_timezone_set('Asia/Colombo');

// ---- config (.env) -------------------------------------------------------
$GLOBALS['__env'] = [];
if (is_file(WEB_ROOT . '/.env')) {
    foreach (file(WEB_ROOT . '/.env', FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $line) {
        $line = trim($line);
        if ($line === '' || $line[0] === '#' || !str_contains($line, '=')) {
            continue;
        }
        [$k, $v] = explode('=', $line, 2);
        $GLOBALS['__env'][trim($k)] = trim($v, " \t\"'");
    }
}

function env(string $key, ?string $default = null): ?string
{
    return $GLOBALS['__env'][$key] ?? (getenv($key) !== false ? getenv($key) : $default);
}

// ---- session ---------------------------------------------------------------
session_set_cookie_params([
    'lifetime' => 0,
    'path' => '/',
    'httponly' => true,
    'samesite' => 'Lax',
    'secure' => !empty($_SERVER['HTTPS']),
]);
session_name('bglportal');
session_start();

spl_autoload_register(static function (string $class): void {
    if (strncmp($class, 'Web\\', 4) !== 0) {
        return;
    }
    $file = __DIR__ . '/' . str_replace('\\', '/', substr($class, 4)) . '.php';
    if (is_file($file)) {
        require $file;
    }
});

// ---- helpers ---------------------------------------------------------------
function e(mixed $s): string
{
    return htmlspecialchars((string) $s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function base_path(): string
{
    return rtrim(env('WEB_BASE', ''), '/');
}

function url(string $path = '/'): string
{
    return base_path() . '/' . ltrim($path, '/');
}

function asset(string $path): string
{
    return url('assets/' . ltrim($path, '/'));
}

function redirect(string $path): never
{
    header('Location: ' . (str_starts_with($path, 'http') ? $path : url($path)));
    exit;
}

function flash(string $type, string $message): void
{
    $_SESSION['flash'][] = ['type' => $type, 'message' => $message];
}

function flashes(): array
{
    $f = $_SESSION['flash'] ?? [];
    unset($_SESSION['flash']);
    return $f;
}

function csrf_token(): string
{
    return $_SESSION['csrf'] ??= bin2hex(random_bytes(24));
}

function csrf_field(): string
{
    return '<input type="hidden" name="_csrf" value="' . e(csrf_token()) . '">';
}

function csrf_check(): void
{
    $sent = $_POST['_csrf'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';
    if (!hash_equals(csrf_token(), (string) $sent)) {
        http_response_code(419);
        exit('Your session expired. Go back, refresh the page and try again.');
    }
}

function is_post(): bool
{
    return ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST';
}

function old(string $key, string $default = ''): string
{
    return e($_SESSION['old'][$key] ?? $default);
}

function keep_old(array $post, array $except = ['password', 'newPassword', 'confirm', '_csrf']): void
{
    $_SESSION['old'] = array_diff_key($post, array_flip($except));
}

function forget_old(): void
{
    unset($_SESSION['old']);
}

function money(mixed $n, int $dp = 2): string
{
    return number_format((float) $n, $dp);
}

function render(string $view, array $data = [], string $layout = 'app'): never
{
    extract($data, EXTR_SKIP);
    ob_start();
    require WEB_ROOT . '/views/' . $view . '.php';
    $content = ob_get_clean();
    $flashes = flashes();
    $title = $title ?? 'BGL Capital';
    require WEB_ROOT . '/views/layout/' . $layout . '.php';
    forget_old();
    exit;
}

function json_out(mixed $data, int $status = 200): never
{
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

function user(): ?array
{
    return $_SESSION['user'] ?? null;
}

/** Where each API `nextStep` lives in the frontend. */
function step_url(string $step): string
{
    return match ($step) {
        'VERIFY_EMAIL' => '/verify-email',
        'KYC_DETAILS' => '/kyc',
        'KYC_DOCUMENTS' => '/kyc/documents',
        'AWAIT_APPROVAL' => '/pending',
        default => '/dashboard',
    };
}

function status_badge(string $status): string
{
    $cls = match (true) {
        str_contains($status, 'Completed') || $status === 'Approved' => 'ok',
        str_contains($status, 'Failed') || $status === 'Rejected' => 'bad',
        str_contains($status, 'processing') => 'info',
        default => 'warn',
    };
    return '<span class="badge badge-' . $cls . '">' . e($status) . '</span>';
}
