<?php
namespace Core;

abstract class Controller {
    /**
     * Render a view file wrapped inside a layout
     */
    protected function render(string $viewPath, array $data = [], string $layout = 'main'): void {
        extract($data);
        
        $viewFile = __DIR__ . "/../views/{$viewPath}.php";
        if (!file_exists($viewFile)) {
            http_response_code(500);
            die("View not found: {$viewPath}");
        }

        ob_start();
        require $viewFile;
        $content = ob_get_clean();

        if ($layout === 'none') {
            echo $content;
            return;
        }

        $layoutFile = __DIR__ . "/../views/layouts/{$layout}.php";
        if (!file_exists($layoutFile)) {
            http_response_code(500);
            die("Layout not found: {$layout}");
        }

        require $layoutFile;
    }

    /**
     * Return JSON response
     */
    protected function json(array $data, int $statusCode = 200): void {
        http_response_code($statusCode);
        header('Content-Type: application/json');
        echo json_encode($data);
        exit;
    }

    /**
     * Return standardized RESTful API JSON response envelope
     */
    protected function apiResponse(bool $success, string $message, mixed $data = null, int $statusCode = 200, mixed $errors = null): void {
        http_response_code($statusCode);
        header('Content-Type: application/json');
        echo json_encode([
            'success'     => $success,
            'status_code' => $statusCode,
            'message'     => $message,
            'data'        => $data,
            'errors'      => $errors
        ]);
        exit;
    }

    /**
     * Redirect to another URL
     */
    protected function redirect(string $url): void {
        header("Location: {$url}");
        exit;
    }

    /**
     * Helper to retrieve POST/GET input
     */
    protected function input(string $key, mixed $default = null): mixed {
        return $_POST[$key] ?? $_GET[$key] ?? $default;
    }

    /**
     * Check if request is AJAX
     */
    protected function isAjax(): bool {
        return !empty($_SERVER['HTTP_X_REQUESTED_WITH']) && 
               strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest';
    }
}
