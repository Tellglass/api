<?php

use CodeIgniter\Router\RouteCollection;

/** @var RouteCollection $routes */

$routes->get('/', static function () {
    return service('response')->setJSON([
        'name'    => 'Tellglass API',
        'version' => 'v1',
    ]);
});

$routes->get('health', 'Api\HealthController::health');
$routes->get('ready', 'Api\HealthController::ready');

$routes->group('api/v1', [
    'filter' => ['apicors', 'requestid', 'apisecure', 'ratelimit', 'jsoncontent'],
], static function (RouteCollection $routes) {
    $routes->options('(:any)', static function () {
        return service('response')->setStatusCode(204);
    });

    $routes->get('health', 'Api\HealthController::healthV1');

    $routes->post('auth/register', 'Api\AuthController::register');
    $routes->post('auth/login', 'Api\AuthController::login');

    $routes->post('submissions', 'Api\SubmissionsController::create');
    $routes->get('stats', 'Api\StatsController::index');
    $routes->get('leaderboard', 'Api\SubmissionsController::leaderboard');

    $routes->group('', ['filter' => 'jwtauth'], static function (RouteCollection $routes) {
        $routes->get('submissions', 'Api\SubmissionsController::index');
        $routes->get('submissions/(:segment)', 'Api\SubmissionsController::show/$1');
        $routes->post('submissions/bulk', 'Api\SubmissionsController::bulk');
        $routes->get('export', 'Api\ExportController::index', ['filter' => 'jwtauth:researcher,partner,admin']);
        $routes->post('stats/refresh', 'Api\StatsController::refresh', ['filter' => 'jwtauth:admin']);
    });
});
