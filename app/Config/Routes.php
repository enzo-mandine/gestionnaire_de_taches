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
    $routes->post('tasks/create', 'Tasks::create');
    $routes->post('tasks/(:num)/update', 'Tasks::update/$1');
    $routes->post('tasks/(:num)/status', 'Tasks::changeStatus/$1');
    $routes->post('tasks/(:num)/delete', 'Tasks::delete/$1');
});