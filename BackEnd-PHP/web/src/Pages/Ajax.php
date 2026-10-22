<?php
declare(strict_types=1);

namespace Web\Pages;

use Web\Api;
use Web\ApiResult;

/** Same-origin JSON endpoints the browser scripts call. They forward to the API with the session's token. */
final class Ajax
{
    private static function out(ApiResult $res): never
    {
        if ($res->status === 401) {
            json_out(['ok' => false, 'login' => true, 'message' => 'Session expired'], 401);
        }
        json_out(
            ['ok' => $res->ok(), 'data' => $res->data, 'message' => $res->ok() ? null : $res->describe(), 'code' => $res->code()],
            $res->ok() ? 200 : ($res->status ?: 502)
        );
    }

    private static function pass(array $keys): array
    {
        return array_intersect_key($_GET, array_flip($keys));
    }

    public static function paymentMethods(): never
    {
        self::out(Api::get('/exchange/payment-methods', self::pass(['platformId', 'type']), false));
    }

    public static function rates(): never
    {
        self::out(Api::get('/exchange/rates', self::pass(['platformId', 'type', 'paymentMethodId', 'currencyId']), false));
    }

    public static function limits(): never
    {
        $id = (int) ($_GET['platformId'] ?? 0);
        self::out(Api::get("/trading-platforms/$id/limits", self::pass(['type']), false));
    }

    public static function kycStatus(): never
    {
        self::out(Api::get('/kyc/status', [], false));
    }

    public static function ongoing(): never
    {
        self::out(Api::get('/orders/ongoing', [], false));
    }

    public static function chatMessages(): never
    {
        self::out(Api::get('/chat/messages', self::pass(['offset', 'limit']), false));
    }

    public static function chatSend(): never
    {
        $in = json_decode((string) file_get_contents('php://input'), true) ?: $_POST;
        self::out(Api::post('/chat/messages', ['message' => trim((string) ($in['message'] ?? ''))], true, false));
    }
}
