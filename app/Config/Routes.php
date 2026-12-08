<?php

use CodeIgniter\Router\RouteCollection;

/** @var RouteCollection $routes */
$routes->get('/', 'Home::index');

$routes->get('login', 'Auth::login');
$routes->post('login', 'Auth::attemptLogin', ['filter' => 'throttle:10,60']);

$routes->get('signup', 'Auth::signup');
$routes->post('signup', 'Auth::attemptSignup', ['filter' => 'throttle:10,60']);

$routes->post('logout', 'Auth::logout');

$routes->group('', ['filter' => 'auth'], static function ($routes) {
    $routes->get('tasks', 'Tasks::taskBoard');
});