<?php
/**
 * Global helper functions
 */

if (!function_exists('e')) {
    /**
     * Escape HTML output safely
     */
    function e(?string $value): string {
        return htmlspecialchars((string)($value ?? ''), ENT_QUOTES, 'UTF-8');
    }
}

if (!function_exists('csrf_token')) {
    /**
     * Return current CSRF token
     */
    function csrf_token(): string {
        return \Core\CSRF::token();
    }
}

if (!function_exists('csrf_field')) {
    /**
     * Render hidden CSRF token input field
     */
    function csrf_field(): string {
        return '<input type="hidden" name="csrf_token" value="' . e(csrf_token()) . '">';
    }
}

if (!function_exists('auth_user')) {
    /**
     * Get authenticated customer record
     */
    function auth_user(): ?array {
        return \Core\Auth::user();
    }
}

if (!function_exists('auth_check')) {
    /**
     * Check if customer is authenticated
     */
    function auth_check(): bool {
        return \Core\Auth::check();
    }
}

if (!function_exists('url')) {
    /**
     * Generate URL relative to application root
     */
    function url(string $path = ''): string {
        $config = require __DIR__ . '/../config/app.php';
        $baseUrl = rtrim($config['base_url'] ?? '', '/');
        $path = ltrim($path, '/');
        return $baseUrl ? "{$baseUrl}/{$path}" : "/{$path}";
    }
}

if (!function_exists('asset')) {
    /**
     * Return asset URL
     */
    function asset(string $path): string {
        return url(ltrim($path, '/'));
    }
}
