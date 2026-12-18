<?php
declare(strict_types=1);

/** Read a setting from the environment, falling back to the .env file. */
function env(string $key, ?string $default = null): ?string
{
    static $file = null;
    if ($file === null) {
        $file = [];
        $path = dirname(__DIR__) . '/.env';
        if (is_readable($path)) {
            foreach (file($path, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) ?: [] as $line) {
                $line = trim($line);
                if ($line === '' || $line[0] === '#' || !str_contains($line, '=')) {
                    continue;
                }
                [$k, $v] = explode('=', $line, 2);
                $file[trim($k)] = trim(trim($v), "\"'");
            }
        }
    }
    $value = getenv($key);
    if ($value !== false && $value !== '') {
        return $value;
    }
    return $file[$key] ?? $default;
}

/** Escape text for safe output inside HTML. */
function e(mixed $value): string
{
    return htmlspecialchars((string)($value ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/** Build an application URL (supports running in a sub-folder via APP_BASE_PATH). */
function url(string $path = '/'): string
{
    return rtrim((string)env('APP_BASE_PATH', ''), '/') . $path;
}

function redirect(string $path): never
{
    header('Location: ' . url($path));
    exit;
}

function flash(string $type, string $message): void
{
    $_SESSION['flash'][] = ['type' => $type, 'message' => $message];
}

function take_flashes(): array
{
    $items = $_SESSION['flash'] ?? [];
    unset($_SESSION['flash']);
    return $items;
}

function csrf_token(): string
{
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="_csrf" value="' . e(csrf_token()) . '">';
}

/** Stop the request if the submitted CSRF token is missing or wrong. */
function csrf_check(): void
{
    $sent = (string)($_POST['_csrf'] ?? '');
    if (!hash_equals($_SESSION['csrf'] ?? '', $sent)) {
        http_response_code(419);
        exit('Your session expired or the form was invalid. Please go back, refresh the page and try again.');
    }
}

function is_post(): bool
{
    return ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST';
}

/** Trimmed POST value. */
function post(string $key): string
{
    return trim((string)($_POST[$key] ?? ''));
}

/** Re-fill a form field after a validation error. */
function old(string $key, string $default = ''): string
{
    return e($_POST[$key] ?? $default);
}

function json_response(array $data, int $status = 200): never
{
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store');
    echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

function format_date(string $ymd): string
{
    $d = DateTimeImmutable::createFromFormat('Y-m-d', $ymd);
    return $d ? $d->format('D, d M Y') : $ymd;
}

function format_time(string $hms): string
{
    $t = DateTimeImmutable::createFromFormat('H:i:s', strlen($hms) === 5 ? $hms . ':00' : $hms);
    return $t ? $t->format('g:i A') : $hms;
}

/** Character count that works with or without the mbstring extension. */
function str_len(string $value): int
{
    return function_exists('mb_strlen') ? mb_strlen($value) : (int)preg_match_all('/./us', $value);
}
