<?php

use CodeIgniter\Router\RouteCollection;

/** @var RouteCollection $routes */
$routes->setDefaultNamespace('App\\Controllers');
$routes->setDefaultController('StoreController');
$routes->setDefaultMethod('index');
$routes->setTranslateURIDashes(false);
$routes->set404Override();
$routes->setAutoRoute(false);

// Public storefront and authentication.
$routes->get('/', 'StoreController::index');
$routes->get('kontak', 'StoreController::contact');
$routes->get('produk/(:segment)', 'StoreController::detail/$1');
$routes->group('', ['filter' => 'guest'], static function (RouteCollection $routes): void {
    $routes->get('register', 'AuthController::register');
    $routes->post('register', 'AuthController::register');
    $routes->get('login', 'AuthController::login');
    $routes->post('login', 'AuthController::login');
});
$routes->post('logout', 'AuthController::logout', ['filter' => 'auth']);

// Profile and password management for every authenticated role.
$routes->group('profil', ['filter' => 'auth'], static function (RouteCollection $routes): void {
    $routes->get('/', 'ProfileController::index');
    $routes->post('/', 'ProfileController::update');
    $routes->post('password', 'ProfileController::changePassword');
});

// Customer area.
$routes->group('', ['filter' => ['auth', 'role:customer']], static function (RouteCollection $routes): void {
    $routes->get('keranjang', 'CartController::index');
    $routes->post('keranjang/tambah/(:num)', 'CartController::add/$1');
    $routes->post('keranjang/perbarui', 'CartController::update');
    $routes->post('keranjang/setujui-harga', 'CartController::acceptPrices');
    $routes->post('keranjang/hapus/(:num)', 'CartController::remove/$1');

    $routes->get('alamat', 'AddressController::index');
    $routes->get('alamat/tambah', 'AddressController::create');
    $routes->post('alamat', 'AddressController::store');
    $routes->get('alamat/(:num)/edit', 'AddressController::edit/$1');
    $routes->post('alamat/(:num)', 'AddressController::update/$1');
    $routes->post('alamat/(:num)/utama', 'AddressController::makeDefault/$1');
    $routes->post('alamat/(:num)/hapus', 'AddressController::delete/$1');

    $routes->get('checkout', 'CheckoutController::index');
    $routes->post('checkout', 'CheckoutController::placeOrder');
    $routes->get('pesanan', 'CustomerOrderController::index');
    $routes->get('pesanan/(:num)', 'CustomerOrderController::show/$1');
    $routes->post('pesanan/(:num)/bukti', 'CustomerOrderController::uploadProof/$1');
});

// Admin area.
$routes->group('admin', ['filter' => ['auth', 'role:admin']], static function (RouteCollection $routes): void {
    $routes->get('/', 'Admin\\DashboardController::index');
    $routes->get('produk', 'Admin\\ProductsController::index');
    $routes->get('produk/tambah', 'Admin\\ProductsController::create');
    $routes->post('produk', 'Admin\\ProductsController::store');
    $routes->get('produk/(:num)/edit', 'Admin\\ProductsController::edit/$1');
    $routes->post('produk/(:num)', 'Admin\\ProductsController::update/$1');
    $routes->post('produk/(:num)/hapus', 'Admin\\ProductsController::delete/$1');
    $routes->get('kategori', 'Admin\\CategoriesController::index');
    $routes->get('kategori/tambah', 'Admin\\CategoriesController::create');
    $routes->post('kategori', 'Admin\\CategoriesController::store');
    $routes->get('kategori/(:num)/edit', 'Admin\\CategoriesController::edit/$1');
    $routes->post('kategori/(:num)', 'Admin\\CategoriesController::update/$1');
    $routes->post('kategori/(:num)/hapus', 'Admin\\CategoriesController::delete/$1');
    $routes->get('pesanan', 'Admin\\OrdersController::index');
    $routes->get('pesanan/(:num)', 'Admin\\OrdersController::show/$1');
    $routes->post('pesanan/(:num)/verifikasi', 'Admin\\OrdersController::verify/$1');
    $routes->post('pesanan/(:num)/tolak', 'Admin\\OrdersController::reject/$1');
    $routes->get('laporan', 'Admin\\ReportsController::index');
    $routes->get('pengguna', 'Admin\\UsersController::index');
    $routes->post('pengguna/(:num)/status', 'Admin\\UsersController::toggle/$1');
    $routes->get('pengaturan', 'Admin\\SettingsController::index');
    $routes->post('pengaturan', 'Admin\\SettingsController::save');
});

// Warehouse sees only verified, paid orders inside the controller query and detail guard.
$routes->group('gudang', ['filter' => ['auth', 'role:gudang']], static function (RouteCollection $routes): void {
    $routes->get('/', 'Warehouse\\DashboardController::index');
    $routes->get('pesanan', 'Warehouse\\OrdersController::index');
    $routes->get('pesanan/(:num)', 'Warehouse\\OrdersController::show/$1');
    $routes->post('pesanan/(:num)/resi', 'Warehouse\\OrdersController::saveTracking/$1');
    $routes->post('pesanan/(:num)/selesai', 'Warehouse\\OrdersController::complete/$1');
});
