<?php

use CodeIgniter\Router\RouteCollection;

/** @var RouteCollection $routes */
$routes->get('admin/login', 'Admin::loginForm');
$routes->post('admin/login', 'Admin::login');
$routes->get('admin', 'Admin::index');
$routes->get('admin/activations', 'Admin::activations');
$routes->post('admin/activations/(:num)/remove', 'Admin::removeActivation/$1');
$routes->get('admin/logs/export', 'Admin::exportLogs');
$routes->get('admin/logs', 'Admin::logs');
$routes->get('admin/blocked-targets', 'Admin::blockedTargets');
$routes->post('admin/blocked-targets', 'Admin::createBlockedTarget');
$routes->post('admin/blocked-targets/(:num)/remove', 'Admin::removeBlockedTarget/$1');
$routes->get('admin/theme', 'Admin::theme');
$routes->post('admin/theme', 'Admin::saveTheme');
$routes->post('admin/theme/github', 'Admin::importThemeFromGitHub');
$routes->get('admin/products', 'Admin::products');
$routes->post('admin/products/save', 'Admin::saveProduct');
$routes->post('admin/products/github', 'Admin::importProductFromGitHub');
$routes->get('admin/integrations', 'Admin::integrations');
$routes->post('admin/integrations/token', 'Admin::revealApiToken');
$routes->post('admin/integrations/rotate', 'Admin::rotateApiToken');
$routes->get('admin/settings', 'Admin::settings');
$routes->post('admin/settings/admins', 'Admin::createAdmin');
$routes->post('admin/settings/admins/(:num)', 'Admin::updateAdmin/$1');
$routes->get('admin/licenses/(:num)', 'Admin::licenseDetail/$1');
$routes->get('admin/licenses/export', 'Admin::exportLicenses');
$routes->get('admin/licenses', 'Admin::licenses');
$routes->post('admin/licenses/(:num)/edit', 'Admin::updateLicense/$1');
$routes->post('admin/licenses/(:num)/renew', 'Admin::renewLicense/$1');
$routes->post('admin/logout', 'Admin::logout');
$routes->get('admin/updates', 'Admin::updates');
$routes->post('admin/updates/github', 'Admin::updateFromGitHub');
$routes->post('admin/updates/upload', 'Admin::applyUpdate');
// Backward-compatible route for beta.5 dashboards still open in the browser.
$routes->post('admin/update', 'Admin::applyUpdate');
$routes->post('admin/licenses', 'Admin::createLicense');
$routes->post('admin/licenses/(:num)/status', 'Admin::setLicenseStatus/$1');
$routes->match(['get', 'post', 'options'], '/', 'LicenseApi::index');
$routes->post('api_admin.php', 'LicenseApi::admin');
$routes->get('install', 'Installer::index');
$routes->post('install', 'Installer::install');
