<?php

declare(strict_types=1);

use App\Core\Cors;
use App\Core\Request;
use App\Core\Router;

require dirname(__DIR__) . '/bootstrap.php';

// Libera o consumo pelo frontend (origem separada) e trata preflight OPTIONS
Cors::apply();

$router = new Router();
(require BASE_PATH . '/src/routes.php')($router);

$router->dispatch(new Request());
