<?php

use CodeIgniter\Router\RouteCollection;

/** @var RouteCollection $routes */
$routes->get('/', 'Home::index');

// ==========================================
// AUTHENTICATION
// ==========================================

$routes->get('register', 'Auth::register');
$routes->post('register', 'Auth::register');

$routes->get('login', 'Auth::login');
$routes->post('login', 'Auth::login');

$routes->post('logout', 'Auth::logout', [
    'filter' => 'auth'
]);

// ==========================================
// DASHBOARD
// ==========================================

$routes->get('dashboard', 'Dashboard::index', [
    'filter' => 'auth'
]);

$routes->get('admin/dashboard', 'Dashboard::admin', [
    'filter' => 'admin'
]);

$routes->get('user/dashboard', 'Dashboard::user', [
    'filter' => 'auth'
]);

// ==========================================
// ADMIN - EVENT MANAGEMENT
// ==========================================

$routes->group('admin', ['filter' => 'admin'], static function ($routes) {

    $routes->get('events', 'Admin\Events::index');

    $routes->get('events/create', 'Admin\Events::create');
    $routes->post('events/create', 'Admin\Events::create');

    $routes->get('events/(:num)/edit', 'Admin\Events::edit/$1');
    $routes->post('events/(:num)/edit', 'Admin\Events::edit/$1');

    $routes->post('events/(:num)/delete', 'Admin\Events::delete/$1');

    // ==========================================
    // ADMIN - TICKET TYPE MANAGEMENT
    // ==========================================

    $routes->get(
        'events/(:num)/ticket-types',
        'Admin\TicketTypes::index/$1'
    );

    $routes->get(
        'events/(:num)/ticket-types/create',
        'Admin\TicketTypes::create/$1'
    );

    $routes->post(
        'events/(:num)/ticket-types/create',
        'Admin\TicketTypes::create/$1'
    );

    $routes->get(
        'ticket-types/(:num)/edit',
        'Admin\TicketTypes::edit/$1'
    );

    $routes->post(
        'ticket-types/(:num)/edit',
        'Admin\TicketTypes::edit/$1'
    );

    $routes->post(
        'ticket-types/(:num)/delete',
        'Admin\TicketTypes::delete/$1'
    );

    // ==========================================
    // ADMIN - PAYMENT VERIFICATION
    // ==========================================

    $routes->get('payments', 'Admin\Payments::index');

    $routes->get(
        'payments/(:num)/proof',
        'Admin\Payments::proof/$1'
    );

    $routes->post(
        'payments/(:num)/approve',
        'Admin\Payments::approve/$1'
    );

    $routes->post(
        'payments/(:num)/reject',
        'Admin\Payments::reject/$1'
    );

    // ==========================================
    // ADMIN - QR TICKET SCANNER
    // ==========================================

    $routes->get(
        'tickets/scanner',
        'Admin\Tickets::scanner'
    );

    $routes->post(
        'tickets/check-in',
        'Admin\Tickets::checkIn'
    );

    // ==========================================
    // ADMIN - SALES REPORTS
    // ==========================================

    $routes->get(
        'reports',
        'Admin\Reports::index'
    );

    $routes->get(
        'reports/export',
        'Admin\Reports::export'
    );

});

// ==========================================
// USER - E-TICKET
// ==========================================

$routes->get(
    'my-tickets',
    'Tickets::index',
    ['filter' => 'auth']
);

$routes->get(
    'tickets/(:num)',
    'Tickets::show/$1',
    ['filter' => 'auth']
);

$routes->get(
    'tickets/(:num)/qr',
    'Tickets::qr/$1',
    ['filter' => 'auth']
);

// ==========================================
// USER - ORDER MANAGEMENT
// ==========================================

$routes->group('orders', ['filter' => 'auth'], static function ($routes) {

    $routes->post('create', 'Orders::create');

    $routes->get('(:segment)', 'Orders::show/$1');

    $routes->post('(:segment)/cancel', 'Orders::cancel/$1');

    $routes->post('(:segment)/payment','Orders::submitPayment/$1');

});

// ==========================================
// PUBLIC - EVENT CATALOG
// ==========================================

$routes->get('events/(:segment)', 'Home::detail/$1');