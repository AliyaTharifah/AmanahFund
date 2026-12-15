<?php
declare(strict_types=1);

define('ROOT_PATH', dirname(__DIR__));
define('APP_PATH', ROOT_PATH . '/app');
define('CONFIG_PATH', ROOT_PATH . '/config');
define('PUBLIC_PATH', ROOT_PATH . '/public');
define('UPLOAD_PATH', PUBLIC_PATH . '/uploads');

/**
 * Muat variabel lingkungan dari file .env tanpa dependensi eksternal.
 */
function loadEnvFile(string $envPath): void
{
    if (!is_file($envPath) || !is_readable($envPath)) {
        return;
    }

    $lines = file($envPath, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    if ($lines === false) {
        return;
    }

    foreach ($lines as $line) {
        $trimmed = trim($line);
        if ($trimmed === '' || strpos($trimmed, '#') === 0) {
            continue;
        }

        $eqPos = strpos($trimmed, '=');
        if ($eqPos === false) {
            continue;
        }

        $key = trim(substr($trimmed, 0, $eqPos));
        $val = trim(substr($trimmed, $eqPos + 1));

        $firstChar = substr($val, 0, 1);
        $lastChar  = substr($val, -1);
        if (($firstChar === '"' && $lastChar === '"') ||
            ($firstChar === "'" && $lastChar === "'")) {
            $val = substr($val, 1, -1);
        }

        if ($key !== '' && !array_key_exists($key, $_ENV)) {
            $_ENV[$key] = $val;
            putenv($key . '=' . $val);
        }
    }
}

loadEnvFile(ROOT_PATH . '/.env');

function envVal(string $key, string $default = ''): string
{
    $val = $_ENV[$key] ?? getenv($key);
    return ($val === false || $val === null) ? $default : (string) $val;
}

define('APP_NAME', envVal('APP_NAME', 'AmanahFund'));
define('APP_ENV', envVal('APP_ENV', 'local'));
define('APP_DEBUG', filter_var(envVal('APP_DEBUG', 'true'), FILTER_VALIDATE_BOOLEAN));

// BASE_PATH_URL: prefix path URL sebelum route (tanpa trailing slash).
// Di InfinityFree set APP_BASE_URL= (kosong) karena file diupload langsung ke public_html.
// Di XAMPP lokal set APP_BASE_URL=/AmanahFund/public
// Jika APP_BASE_URL tidak diset di .env, fallback ke deteksi otomatis.
$_appBaseUrlEnv = envVal('APP_BASE_URL', '__auto__');
if ($_appBaseUrlEnv !== '__auto__') {
    define('BASE_PATH_URL', rtrim($_appBaseUrlEnv, '/'));
} else {
    $scriptName = str_replace('\\', '/', $_SERVER['SCRIPT_NAME'] ?? '/index.php');
    $baseDir = str_replace('\\', '/', dirname($scriptName));
    $baseDir = rtrim($baseDir, '/');
    if ($baseDir === '.' || $baseDir === '/') {
        $baseDir = '';
    }
    define('BASE_PATH_URL', $baseDir);
}

define('DB_HOST', envVal('DB_HOST', '127.0.0.1'));
define('DB_PORT', envVal('DB_PORT', '3306'));
define('DB_DATABASE', envVal('DB_DATABASE', 'amanahfund'));
define('DB_USERNAME', envVal('DB_USERNAME', 'root'));
define('DB_PASSWORD', envVal('DB_PASSWORD', ''));
define('DB_CHARSET', envVal('DB_CHARSET', 'utf8mb4'));

define('SESSION_NAME', envVal('SESSION_NAME', 'AMANAHFUND_SESSID'));
define('SESSION_LIFETIME', (int) envVal('SESSION_LIFETIME', '7200'));
define('MAX_UPLOAD_SIZE_BYTES', ((int) envVal('MAX_UPLOAD_SIZE_MB', '2')) * 1024 * 1024);

date_default_timezone_set('Asia/Jakarta');

if (APP_DEBUG) {
    error_reporting(E_ALL);
    ini_set('display_errors', '1');
} else {
    error_reporting(E_ALL & ~E_NOTICE & ~E_DEPRECATED);
    ini_set('display_errors', '0');
}
