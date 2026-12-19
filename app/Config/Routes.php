<?php

use CodeIgniter\Router\RouteCollection;

/** @var RouteCollection $routes */
$routes->addRedirect('/', 'login');

// Autentikasi: Login & Logout
$routes->get('/login', 'Auth::login');
$routes->post('/login', 'Auth::authenticate');
$routes->post('/logout', 'Auth::logout');

// Reset Password Routes (Forgot Password)
$routes->get('/forgot-password', 'Auth::forgotPassword');
$routes->post('/forgot-password', 'Auth::sendResetLink');
$routes->get('/reset-password', 'Auth::resetPassword');
$routes->get('/reset-password/(:any)', 'Auth::resetPassword/$1');
$routes->post('/reset-password', 'Auth::updatePassword');

// Tanda Tangan Online Publik (Tanpa Login, berbasis token unik per slot Owner/Client)
$routes->get('/sign/quotation/(:alpha)/(:segment)', 'Signature::show/quotation/$1/$2');
$routes->post('/sign/quotation/(:alpha)/(:segment)', 'Signature::submit/quotation/$1/$2');
$routes->get('/sign/invoice/(:alpha)/(:segment)', 'Signature::show/invoice/$1/$2');
$routes->post('/sign/invoice/(:alpha)/(:segment)', 'Signature::submit/invoice/$1/$2');

// Dashboard Utama
$routes->get('/dashboard', 'Dashboard::index', ['filter' => 'auth']);

// Berpindah Role Aktif (Multi-Role)
$routes->post('/switch-role', 'RoleSelection::set', ['filter' => 'auth']);

// Client Management
$routes->group('client', ['filter' => 'auth'], static function ($routes) {
    $routes->get('/', 'Client::index');
    $routes->post('store', 'Client::store');
    $routes->post('update/(:num)', 'Client::update/$1');
    $routes->post('toggle-status/(:num)', 'Client::toggleStatus/$1');
    $routes->post('delete/(:num)', 'Client::delete/$1');
});

// Project Management (Grouping Penawaran & Invoice per Project)
$routes->group('project', ['filter' => 'auth'], static function ($routes) {
    $routes->get('/', 'Project::index');
    $routes->get('detail/(:num)', 'Project::detail/$1');
    $routes->post('store', 'Project::store');
    $routes->post('update/(:num)', 'Project::update/$1');
    $routes->post('update-status/(:num)', 'Project::updateStatus/$1');
    $routes->post('delete/(:num)', 'Project::delete/$1');
});

// Master Katalog Fitur Reusable
$routes->group('feature-catalog', ['filter' => 'auth'], static function ($routes) {
    $routes->get('/', 'FeatureCatalog::index');
    $routes->get('json', 'FeatureCatalog::json');
    $routes->post('store', 'FeatureCatalog::store');
    $routes->post('update/(:num)', 'FeatureCatalog::update/$1');
    $routes->post('toggle-status/(:num)', 'FeatureCatalog::toggleStatus/$1');
    $routes->post('delete/(:num)', 'FeatureCatalog::delete/$1');
});

// Master Katalog Biaya Lainnya Reusable
$routes->group('other-cost-catalog', ['filter' => 'auth'], static function ($routes) {
    $routes->get('/', 'OtherCostCatalog::index');
    $routes->get('json', 'OtherCostCatalog::json');
    $routes->post('store', 'OtherCostCatalog::store');
    $routes->post('update/(:num)', 'OtherCostCatalog::update/$1');
    $routes->post('toggle-status/(:num)', 'OtherCostCatalog::toggleStatus/$1');
    $routes->post('delete/(:num)', 'OtherCostCatalog::delete/$1');
});

// Penawaran Harga (Quotation)
$routes->group('quotation', ['filter' => 'auth'], static function ($routes) {
    $routes->get('/', 'Quotation::index');
    $routes->get('create', 'Quotation::create');
    $routes->get('edit/(:num)', 'Quotation::edit/$1');
    $routes->get('detail/(:num)', 'Quotation::detail/$1');
    $routes->get('print/(:num)', 'Quotation::printView/$1');
    $routes->post('store', 'Quotation::store');
    $routes->post('update/(:num)', 'Quotation::update/$1');
    $routes->post('update-status/(:num)', 'Quotation::updateStatus/$1');
    $routes->post('revise/(:num)', 'Quotation::revise/$1');
    $routes->post('duplicate/(:num)', 'Quotation::duplicate/$1');
    $routes->post('convert-invoice/(:num)', 'Quotation::convertToInvoice/$1');
    $routes->post('sign-internal/(:num)', 'Quotation::signInternal/$1');
    $routes->post('reset-sign/(:num)/(:alpha)', 'Quotation::resetSignature/$1/$2');
    $routes->post('regenerate-token/(:num)/(:alpha)', 'Quotation::regenerateToken/$1/$2');
    $routes->post('delete/(:num)', 'Quotation::delete/$1');
});

// Invoice & Pembayaran
$routes->group('invoice', ['filter' => 'auth'], static function ($routes) {
    $routes->get('/', 'Invoice::index');
    $routes->get('create', 'Invoice::create');
    $routes->get('edit/(:num)', 'Invoice::edit/$1');
    $routes->get('detail/(:num)', 'Invoice::detail/$1');
    $routes->get('print/(:num)', 'Invoice::printView/$1');
    $routes->post('store', 'Invoice::store');
    $routes->post('update/(:num)', 'Invoice::update/$1');
    $routes->post('update-status/(:num)', 'Invoice::updateStatus/$1');
    $routes->post('payment/store/(:num)', 'Invoice::storePayment/$1');
    $routes->post('payment/delete/(:num)/(:num)', 'Invoice::deletePayment/$1/$2');
    $routes->post('duplicate/(:num)', 'Invoice::duplicate/$1');
    $routes->post('sign-internal/(:num)', 'Invoice::signInternal/$1');
    $routes->post('reset-sign/(:num)/(:alpha)', 'Invoice::resetSignature/$1/$2');
    $routes->post('regenerate-token/(:num)/(:alpha)', 'Invoice::regenerateToken/$1/$2');
    $routes->post('delete/(:num)', 'Invoice::delete/$1');
});

// Manajemen Pengguna (CRUD & Multi-Role)
$routes->group('user', ['filter' => 'auth'], static function ($routes) {
    $routes->get('/', 'User::index');
    $routes->post('store', 'User::store');
    $routes->post('update/(:num)', 'User::update/$1');
    $routes->post('toggle-status/(:num)', 'User::toggleStatus/$1');
    $routes->post('delete/(:num)', 'User::delete/$1');
});
$routes->get('/users', 'User::index', ['filter' => 'auth']);

// Modul RBAC (Role-Based Access Control) & Role Dinamis
$routes->group('rbac', ['filter' => 'auth'], static function ($routes) {
    $routes->get('/', 'Rbac::index');
    $routes->post('save', 'Rbac::save');
    $routes->post('reset', 'Rbac::reset');
    $routes->post('role-store', 'Rbac::storeRole');
    $routes->post('role-update/(:num)', 'Rbac::updateRole/$1');
    $routes->post('role-delete/(:num)', 'Rbac::deleteRole/$1');
});

// Pengaturan Toko, Rekening Bank, Template T&C & Masa Subscribe
$routes->group('store-setting', ['filter' => 'auth'], static function ($routes) {
    $routes->get('/', 'StoreSetting::index');
    $routes->post('update', 'StoreSetting::update');
    $routes->post('update-subscription', 'StoreSetting::updateSubscription');
    $routes->post('update-tc', 'StoreSetting::updateTc');
    $routes->post('bank/store', 'StoreSetting::storeBank');
    $routes->post('bank/update/(:num)', 'StoreSetting::updateBank/$1');
    $routes->post('bank/delete/(:num)', 'StoreSetting::deleteBank/$1');
});

// Profil Pribadi Pengguna & Ubah Password
$routes->group('profile', ['filter' => 'auth'], static function ($routes) {
    $routes->get('/', 'Profile::index');
    $routes->post('update', 'Profile::update');
    $routes->post('update-password', 'Profile::updatePassword');
});
