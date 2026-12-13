<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/config/config.php';
require_once CONFIG_PATH . '/database.php';
require_once APP_PATH . '/core/Session.php';
require_once APP_PATH . '/core/Security.php';
require_once APP_PATH . '/core/Controller.php';
require_once APP_PATH . '/core/Router.php';

// Muat seluruh Model agar tersedia untuk middleware (misal AuditLog::record)
foreach (glob(APP_PATH . '/models/*.php') as $modelFile) {
    require_once $modelFile;
}

Session::start();
Security::sendSecurityHeaders();

$router = new Router();
require_once ROOT_PATH . '/routes/web.php';

try {
    $router->dispatch($_SERVER['REQUEST_URI'] ?? '/', $_SERVER['REQUEST_METHOD'] ?? 'GET');
} catch (Throwable $e) {
    http_response_code(500);
    if (APP_DEBUG) {
        echo '<div style="font-family:sans-serif;padding:24px;max-width:720px;margin:40px auto;background:#FEF2F2;border:1px solid #FECACA;border-radius:12px;">';
        echo '<h2 style="color:#991B1B;margin-top:0;">Terjadi Kesalahan Sistem</h2>';
        echo '<p style="color:#7F1D1D;">' . htmlspecialchars($e->getMessage(), ENT_QUOTES, 'UTF-8') . '</p>';
        echo '</div>';
    } else {
        echo 'Terjadi kesalahan internal pada server. Silakan coba beberapa saat lagi.';
    }
}
