<?php
declare(strict_types=1);

namespace App\Core;

use Throwable;

final class Response
{
    public static function json(array $body, int $status = 200): never
    {
        http_response_code($status);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode($body, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRESERVE_ZERO_FRACTION);
        exit;
    }

    public static function ok(mixed $data = null, int $status = 200): never
    {
        $body = ['success' => true];
        if ($data !== null) {
            $body['data'] = $data;
        }
        self::json($body, $status);
    }

    public static function fromException(Throwable $e): never
    {
        if ($e instanceof ApiException) {
            $err = ['code' => $e->errorCode, 'message' => $e->getMessage()] + $e->extra;
            if ($e->fields) {
                $err['fields'] = $e->fields;
            }
            self::json(['success' => false, 'error' => $err], $e->status);
        }

        $id = Logger::error($e);
        $err = ['code' => 'INTERNAL_ERROR', 'message' => 'Unexpected server error', 'errorId' => $id];
        if (Env::bool('APP_DEBUG')) {
            $err['debug'] = $e->getMessage();
        }
        self::json(['success' => false, 'error' => $err], 500);
    }

    public static function cors(): void
    {
        $origin = Env::get('CORS_ORIGIN', '');
        if ($origin !== '') {
            header('Access-Control-Allow-Origin: ' . $origin);
            header('Vary: Origin');
            header('Access-Control-Allow-Headers: Authorization, Content-Type');
            header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');
        }
    }
}
