<?php

use App\Infrastructure\Http\Router;

/** @var Router $router */

// Authentication Routes
$router->add('POST', '/api/v1/auth/register', 'Api\AuthController', 'register');
$router->add('POST', '/api/v1/auth/login', 'Api\AuthController', 'login');

// Astronomical & Planetary Global Services
$router->add('GET', '/api/v1/sky-positions', 'Api\SkyPositionController', 'index');
$router->add('GET', '/api/v1/planetary-hours', 'Api\PlanetaryHourController', 'index');

// Natal Maps Management Routes
$router->add('POST', '/api/v1/maps', 'Api\MapController', 'store');
$router->add('GET', '/api/v1/maps', 'Api\MapController', 'index');
$router->add('GET', '/api/v1/maps/{id}', 'Api\MapController', 'show');