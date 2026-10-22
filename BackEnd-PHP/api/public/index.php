<?php
declare(strict_types=1);

require __DIR__ . '/../src/bootstrap.php';

use App\Core\Request;
use App\Core\Response;
use App\Core\Router;

Response::cors();
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'OPTIONS') {
    http_response_code(204);
    exit;
}

$router = new Router();
(require __DIR__ . '/../src/routes.php')($router);
$router->dispatch(new Request());
