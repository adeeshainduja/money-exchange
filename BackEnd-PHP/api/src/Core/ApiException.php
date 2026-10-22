<?php
declare(strict_types=1);

namespace App\Core;

use RuntimeException;

final class ApiException extends RuntimeException
{
    public function __construct(
        public readonly string $errorCode,
        string $message,
        public readonly int $status = 400,
        public readonly array $fields = [],
        public readonly array $extra = []
    ) {
        parent::__construct($message);
    }

    public static function validation(array $fields, string $message = 'Validation failed'): self
    {
        return new self('VALIDATION_FAILED', $message, 400, $fields);
    }

    public static function notFound(string $message = 'Not found'): self
    {
        return new self('NOT_FOUND', $message, 404);
    }

    public static function forbidden(string $code, string $message, array $extra = []): self
    {
        return new self($code, $message, 403, [], $extra);
    }

    public static function unauthorized(string $message = 'Authentication required', string $code = 'UNAUTHORIZED'): self
    {
        return new self($code, $message, 401);
    }
}
