<?php
declare(strict_types=1);

namespace App\Core;

/**
 * Tiny rule-based validator. Rules: required, string, email, int, num, bool, min:n, max:n, date, in:a,b
 * Usage: $clean = Validator::check($req->body(), ['email' => 'required|email']);
 */
final class Validator
{
    public static function check(array $input, array $rules): array
    {
        $errors = [];
        $clean = [];

        foreach ($rules as $field => $ruleStr) {
            $rs = explode('|', $ruleStr);
            $value = $input[$field] ?? null;
            if (is_string($value)) {
                $value = trim($value);
            }
            $empty = $value === null || $value === '';

            if ($empty) {
                if (in_array('required', $rs, true)) {
                    $errors[$field] = 'This field is required';
                }
                $clean[$field] = null;
                continue;
            }

            foreach ($rs as $r) {
                [$name, $arg] = array_pad(explode(':', $r, 2), 2, null);
                $err = match ($name) {
                    'email' => filter_var($value, FILTER_VALIDATE_EMAIL) ? null : 'Invalid email address',
                    'int' => filter_var($value, FILTER_VALIDATE_INT) !== false ? null : 'Must be a whole number',
                    'num' => is_numeric($value) ? null : 'Must be a number',
                    'bool' => in_array($value, [true, false, 1, 0, '1', '0', 'true', 'false'], true) ? null : 'Must be true or false',
                    'date' => (\DateTime::createFromFormat('Y-m-d', (string) $value) !== false) ? null : 'Use YYYY-MM-DD',
                    'min' => self::size($value, $rs) < (float) $arg ? "Must be at least $arg" : null,
                    'max' => self::size($value, $rs) > (float) $arg ? "Must be at most $arg" : null,
                    'in' => in_array((string) $value, explode(',', (string) $arg), true) ? null : 'Invalid value',
                    default => null,
                };
                if ($err) {
                    $errors[$field] = $err;
                    break;
                }
            }

            if (!isset($errors[$field])) {
                $clean[$field] = match (true) {
                    in_array('int', $rs, true) => (int) $value,
                    in_array('num', $rs, true) => (float) $value,
                    in_array('bool', $rs, true) => in_array($value, [true, 1, '1', 'true'], true),
                    default => $value,
                };
            }
        }

        if ($errors) {
            throw ApiException::validation($errors);
        }
        return $clean;
    }

    private static function size(mixed $value, array $rules): float
    {
        return (is_numeric($value) && (in_array('int', $rules, true) || in_array('num', $rules, true)))
            ? (float) $value
            : (float) mb_strlen((string) $value);
    }
}
