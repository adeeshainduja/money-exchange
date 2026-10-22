<?php
declare(strict_types=1);

namespace Web;

/** Server-side client for the REST API. Tokens never reach the browser: they live in the PHP session. */
final class Api
{
    public static function get(string $path, array $query = [], bool $guard = true): ApiResult
    {
        return self::send('GET', $path, $query, null, null, true, $guard);
    }

    public static function post(string $path, ?array $json = null, bool $auth = true, bool $guard = true): ApiResult
    {
        return self::send('POST', $path, [], $json ?? [], null, $auth, $guard);
    }

    public static function put(string $path, array $json, bool $guard = true): ApiResult
    {
        return self::send('PUT', $path, [], $json, null, true, $guard);
    }

    public static function delete(string $path, bool $guard = true): ApiResult
    {
        return self::send('DELETE', $path, [], null, null, true, $guard);
    }

    /** multipart/form-data upload. $files maps field => $_FILES entry. */
    public static function upload(string $path, array $fields, array $files, bool $guard = true): ApiResult
    {
        $body = $fields;
        foreach ($files as $name => $f) {
            if (is_array($f) && ($f['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_OK) {
                $body[$name] = new \CURLFile($f['tmp_name'], $f['type'] ?: 'application/octet-stream', $f['name']);
            }
        }
        return self::send('POST', $path, [], null, $body, true, $guard);
    }

    private static function send(string $method, string $path, array $query, ?array $json, ?array $multipart, bool $auth, bool $guard, bool $retried = false): ApiResult
    {
        $url = rtrim(env('API_URL', 'http://localhost:8081/api/v1'), '/') . $path . ($query ? '?' . http_build_query($query) : '');
        $headers = ['Accept: application/json'];
        if ($auth && !empty($_SESSION['tokens']['accessToken'])) {
            $headers[] = 'Authorization: Bearer ' . $_SESSION['tokens']['accessToken'];
        }

        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_CUSTOMREQUEST => $method,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT => 60,
            CURLOPT_CONNECTTIMEOUT => 10,
        ]);
        if ($json !== null) {
            $headers[] = 'Content-Type: application/json';
            curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($json));
        } elseif ($multipart !== null) {
            curl_setopt($ch, CURLOPT_POSTFIELDS, $multipart);
        }
        curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);

        $raw = curl_exec($ch);
        $status = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $err = curl_error($ch);

        if ($raw === false) {
            return new ApiResult(0, ['success' => false, 'error' => ['code' => 'NETWORK', 'message' => 'Cannot reach the server' . ($err ? " ($err)" : '')]]);
        }
        $body = json_decode((string) $raw, true);
        if (!is_array($body)) {
            $body = ['success' => false, 'error' => ['code' => 'BAD_RESPONSE', 'message' => 'Unexpected server response']];
        }

        // Expired access token: refresh once, then retry the original call.
        if ($auth && $status === 401 && !$retried && !empty($_SESSION['tokens']['refreshToken'])) {
            $r = self::send('POST', '/auth/refresh', [], ['refreshToken' => $_SESSION['tokens']['refreshToken']], null, false, false, true);
            if ($r->ok()) {
                self::storeTokens($r->data);
                return self::send($method, $path, $query, $json, $multipart, $auth, $guard, true);
            }
        }

        $res = new ApiResult($status, $body);
        return $guard ? self::guard($res, $auth) : $res;
    }

    public static function storeTokens(array $d): void
    {
        if (!empty($d['accessToken'])) {
            $_SESSION['tokens'] = [
                'accessToken' => $d['accessToken'],
                'refreshToken' => $d['refreshToken'] ?? ($_SESSION['tokens']['refreshToken'] ?? null),
            ];
        }
    }

    /** Applies the global redirects: 401 -> login, 403 with a nextStep -> the matching onboarding page. */
    private static function guard(ApiResult $res, bool $auth): ApiResult
    {
        if (!$auth) {
            return $res;
        }
        if ($res->status === 401) {
            unset($_SESSION['tokens'], $_SESSION['user']);
            flash('warn', 'Your session expired. Please sign in again.');
            redirect('/login');
        }
        if ($res->status === 403 && $res->nextStep()) {
            $target = step_url($res->nextStep());
            $current = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH);
            if (rtrim((string) $current, '/') !== rtrim(url($target), '/')) {
                redirect($target);
            }
        }
        if ($res->status === 403 && $res->code() === 'ACCOUNT_BLOCKED') {
            unset($_SESSION['tokens'], $_SESSION['user']);
            flash('error', $res->message());
            redirect('/login');
        }
        return $res;
    }
}
