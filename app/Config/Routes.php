<?php

use CodeIgniter\Router\RouteCollection;

/** @var RouteCollection $routes */
$routes->get('admin/login', 'Admin::loginForm');
$routes->post('admin/login', 'Admin::login');
$routes->get('admin', 'Admin::index');
$routes->get('admin/licenses', 'Admin::licenses');
$routes->post('admin/logout', 'Admin::logout');
$routes->post('admin/update', 'Admin::applyUpdate');
$routes->post('admin/licenses', 'Admin::createLicense');
$routes->post('admin/licenses/(:num)/status', 'Admin::setLicenseStatus/$1');
$routes->match(['get', 'post', 'options'], '/', 'LicenseApi::index');
$routes->post('api_admin.php', 'LicenseApi::admin');
$routes->get('install', 'Installer::index');
$routes->post('install', 'Installer::install');
