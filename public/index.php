<?php

require_once __DIR__ . '/../vendor/autoload.php';

use App\Infrastructure\Http\Router;

// Instantiate the HTTP Router
$router = new Router();

// Load API routes mapping
require_once __DIR__ . '/../routes/api.php';

// Dispatch the incoming HTTP request
$router->dispatch();