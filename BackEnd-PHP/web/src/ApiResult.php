<?php
declare(strict_types=1);

namespace Web;

final class ApiResult
{
    public array $data;

    public function __construct(public int $status, private array $body)
    {
        $this->data = is_array($body['data'] ?? null) ? $body['data'] : [];
    }

    public function ok(): bool
    {
        return $this->status >= 200 && $this->status < 300 && ($this->body['success'] ?? false) === true;
    }

    public function code(): string
    {
        return (string) ($this->body['error']['code'] ?? '');
    }

    public function message(): string
    {
        return (string) ($this->body['error']['message'] ?? 'Something went wrong');
    }

    /** @return array<string, string> */
    public function fields(): array
    {
        return $this->body['error']['fields'] ?? [];
    }

    public function nextStep(): ?string
    {
        return $this->body['error']['nextStep'] ?? $this->data['nextStep'] ?? null;
    }

    /** Message including the first field error, for flash display. */
    public function describe(): string
    {
        $f = $this->fields();
        return $f ? $this->message() . ': ' . implode(', ', array_map(fn($k, $v) => "$k - $v", array_keys($f), $f)) : $this->message();
    }
}
