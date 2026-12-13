<?php
declare(strict_types=1);

/** @var Router $router */

// Halaman Publik
$router->get('/', 'PublicController@index');
$router->get('/programs', 'PublicController@programs');
$router->get('/programs/{id}', 'PublicController@programDetail');
$router->get('/transparansi', 'PublicController@transparency');
$router->get('/etika-privasi', 'PublicController@ethics');

// Autentikasi
$router->get('/login', 'AuthController@showLogin');
$router->post('/login', 'AuthController@login');
$router->get('/register', 'AuthController@showRegister');
$router->post('/register', 'AuthController@register');
$router->post('/logout', 'AuthController@logout');

// Area Donatur
$router->get('/donatur/dashboard', 'DonorController@dashboard');
$router->get('/donatur/donasi', 'DonorController@donateForm');
$router->post('/donatur/donasi', 'DonorController@storeDonation');
$router->get('/donatur/riwayat', 'DonorController@history');
$router->get('/donatur/riwayat/{id}', 'DonorController@detail');
$router->get('/donatur/profil', 'DonorController@profile');
$router->post('/donatur/profil', 'DonorController@updateProfile');
$router->post('/donatur/password', 'DonorController@updatePassword');

// Privacy Center (Hak Akses, Ekspor & Penghapusan Data)
$router->get('/privacy-center', 'PrivacyController@index');
$router->get('/privacy-center/export', 'PrivacyController@exportJson');
$router->post('/privacy-center/delete-request', 'PrivacyController@submitDeleteRequest');

// Area Admin Masjid (DKM)
$router->get('/admin/dashboard', 'AdminController@dashboard');
$router->get('/admin/programs', 'AdminController@programs');
$router->post('/admin/programs', 'AdminController@storeProgram');
$router->post('/admin/programs/{id}/update', 'AdminController@updateProgram');
$router->post('/admin/programs/{id}/delete', 'AdminController@deleteProgram');
$router->get('/admin/transactions', 'AdminController@transactions');
$router->get('/admin/transactions/{id}', 'AdminController@transactionDetail');
$router->post('/admin/transactions/{id}/verify', 'AdminController@verifyTransaction');
$router->post('/admin/transactions/{id}/reject', 'AdminController@rejectTransaction');
$router->get('/admin/distributions', 'AdminController@distributions');
$router->post('/admin/distributions', 'AdminController@storeDistribution');
$router->get('/admin/privacy-requests', 'AdminController@privacyRequests');
$router->post('/admin/privacy-requests/{id}/process', 'AdminController@processPrivacyRequest');
$router->get('/admin/audit-logs', 'AdminController@auditLogs');
$router->get('/admin/encryption', 'AdminController@encryptionModule');
$router->post('/admin/encryption/public-key', 'AdminController@savePublicKey');
$router->get('/admin/profil', 'AdminController@profile');
$router->post('/admin/profil', 'AdminController@updateProfile');
$router->post('/admin/password', 'AdminController@updatePassword');

// Pengiriman Berkas Bukti Transfer Terproteksi RBAC
$router->get('/files/proof/{id}', 'FileController@serveProof');
