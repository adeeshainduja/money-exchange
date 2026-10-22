<?php
declare(strict_types=1);

namespace App\Core;

final class Request
{
    public array $params = [];
    /** Authenticated customer row, set by Auth middleware. */
    public ?array $user = null;
    public ?int $affiliateId = null;
    private ?array $json = null;

    public function method(): string
    {
        return strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET');
    }

    public function path(): string
    {
        $path = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
        $base = Env::get('API_BASE_PATH', '/api/v1');
        $pos = strpos($path, $base);
        if ($pos !== false) {
            $path = substr($path, $pos + strlen($base));
        }
        return '/' . trim($path, '/');
    }

    public function query(string $key, mixed $default = null): mixed
    {
        return $_GET[$key] ?? $default;
    }

    public function body(): array
    {
        if ($this->json === null) {
            $this->json = [];
            $ctype = $_SERVER['CONTENT_TYPE'] ?? '';
            if (stripos($ctype, 'application/json') !== false) {
                $raw = file_get_contents('php://input') ?: '';
                $decoded = json_decode($raw, true);
                if ($raw !== '' && !is_array($decoded)) {
                    throw new ApiException('VALIDATION_FAILED', 'Malformed JSON body', 400);
                }
                $this->json = $decoded ?? [];
            } else {
                $this->json = $_POST;
            }
        }
        return $this->json;
    }

    public function input(string $key, mixed $default = null): mixed
    {
        return $this->body()[$key] ?? $default;
    }

    public function file(string $key): ?array
    {
        $f = $_FILES[$key] ?? null;
        return ($f && is_array($f) && ($f['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) ? $f : null;
    }

    public function bearer(): ?string
    {
        $h = $_SERVER['HTTP_AUTHORIZATION'] ?? $_SERVER['REDIRECT_HTTP_AUTHORIZATION'] ?? '';
        if ($h === '' && function_exists('getallheaders')) {
            foreach (getallheaders() as $k => $v) {
                if (strcasecmp($k, 'Authorization') === 0) {
                    $h = $v;
                }
            }
        }
        return preg_match('/^Bearer\s+(.+)$/i', $h, $m) ? trim($m[1]) : null;
    }

    public function ip(): string
    {
        return $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
    }
}
