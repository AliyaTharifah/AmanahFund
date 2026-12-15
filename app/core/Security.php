<?php
declare(strict_types=1);

class Security
{
    public static function sendSecurityHeaders(): void
    {
        header('X-Frame-Options: SAMEORIGIN');
        header('X-Content-Type-Options: nosniff');
        header('Referrer-Policy: strict-origin-when-cross-origin');
        header('Permissions-Policy: geolocation=(), microphone=(), camera=()');
    }

    public static function escape(?string $value): string
    {
        return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }

    public static function csrfToken(): string
    {
        if (empty($_SESSION['_csrf_token'])) {
            $_SESSION['_csrf_token'] = bin2hex(random_bytes(32));
        }
        return $_SESSION['_csrf_token'];
    }

    public static function csrfField(): string
    {
        $token = self::escape(self::csrfToken());
        return '<input type="hidden" name="_csrf_token" value="' . $token . '">';
    }

    public static function verifyCsrf(?string $submittedToken): bool
    {
        $sessionToken = $_SESSION['_csrf_token'] ?? '';
        if ($sessionToken === '' || $submittedToken === null || $submittedToken === '') {
            return false;
        }
        return hash_equals($sessionToken, $submittedToken);
    }

    public static function requireCsrf(): void
    {
        $token = $_POST['_csrf_token'] ?? ($_SERVER['HTTP_X_CSRF_TOKEN'] ?? null);
        if (!self::verifyCsrf($token)) {
            http_response_code(403);
            if (self::isJsonRequest()) {
                header('Content-Type: application/json; charset=utf-8');
                echo json_encode(['error' => 'Token keamanan CSRF tidak valid atau kedaluwarsa.']);
                exit;
            }
            Session::setFlash('danger', 'Permintaan ditolak: token keamanan (CSRF) tidak valid. Silakan muat ulang halaman.');
            $referer = $_SERVER['HTTP_REFERER'] ?? url('/');
            header('Location: ' . $referer);
            exit;
        }
    }

    public static function requireAuth(): void
    {
        if (!Session::isLoggedIn()) {
            Session::setFlash('warning', 'Silakan masuk terlebih dahulu untuk mengakses halaman tersebut.');
            header('Location: ' . url('/login'));
            exit;
        }
    }

    /**
     * Terapkan RBAC di backend dan catat percobaan akses ilegal ke audit_logs.
     */
    public static function requireRole(array $allowedRoles): void
    {
        self::requireAuth();
        $role = Session::role();
        if (!in_array($role, $allowedRoles, true)) {
            AuditLog::record(
                Session::userId(),
                'UNAUTHORIZED_ACCESS_ATTEMPT',
                'routes',
                null,
                'Akses ditolak untuk peran ' . ($role ?? 'unknown') . ' ke ' . ($_SERVER['REQUEST_URI'] ?? '/')
            );

            http_response_code(403);
            if (self::isJsonRequest()) {
                header('Content-Type: application/json; charset=utf-8');
                echo json_encode(['error' => 'Akses ditolak (HTTP 403): Anda tidak memiliki izin untuk fitur ini.']);
                exit;
            }

            $pageTitle = 'Akses Ditolak (403)';
            require APP_PATH . '/views/errors/403.php';
            exit;
        }
    }

    public static function isAdminRole(?string $role = null): bool
    {
        $role = $role ?? Session::role();
        return in_array($role, ['super_admin', 'staff_publikasi'], true);
    }

    public static function isSuperAdmin(): bool
    {
        return Session::role() === 'super_admin';
    }

    public static function isJsonRequest(): bool
    {
        $accept = $_SERVER['HTTP_ACCEPT'] ?? '';
        $xhr = $_SERVER['HTTP_X_REQUESTED_WITH'] ?? '';
        return strpos($accept, 'application/json') !== false || strtolower($xhr) === 'xmlhttprequest';
    }

    public static function clientIp(): string
    {
        return substr((string) ($_SERVER['REMOTE_ADDR'] ?? '127.0.0.1'), 0, 45);
    }

    /**
     * Validasi ketat file upload berdasarkan MIME asli (finfo) dan buat nama acak.
     *
     * @return array{ok:bool, filename?:string, mime?:string, size?:int, error?:string}
     */
    public static function validateAndStoreUpload(
        array $file,
        string $subDir,
        array $allowedMimeMap,
        int $maxBytes = MAX_UPLOAD_SIZE_BYTES
    ): array {
        if (!isset($file['error']) || is_array($file['error'])) {
            return ['ok' => false, 'error' => 'Format unggahan berkas tidak valid.'];
        }

        if ($file['error'] !== UPLOAD_ERR_OK) {
            $errMap = [
                UPLOAD_ERR_INI_SIZE   => 'Ukuran berkas melebihi batas server.',
                UPLOAD_ERR_FORM_SIZE  => 'Ukuran berkas melebihi batas formulir.',
                UPLOAD_ERR_PARTIAL    => 'Berkas hanya terunggah sebagian.',
                UPLOAD_ERR_NO_FILE    => 'Berkas wajib diunggah.',
                UPLOAD_ERR_NO_TMP_DIR => 'Direktori sementara server tidak tersedia.',
                UPLOAD_ERR_CANT_WRITE => 'Gagal menyimpan berkas ke disk.',
            ];
            return ['ok' => false, 'error' => $errMap[$file['error']] ?? 'Gagal mengunggah berkas.'];
        }

        $size = (int) ($file['size'] ?? 0);
        if ($size <= 0 || $size > $maxBytes) {
            $maxMb = round($maxBytes / (1024 * 1024), 1);
            return ['ok' => false, 'error' => "Ukuran berkas harus antara 1 byte hingga {$maxMb} MB."];
        }

        $tmpPath = (string) ($file['tmp_name'] ?? '');
        if (!is_uploaded_file($tmpPath) && APP_ENV !== 'testing') {
            return ['ok' => false, 'error' => 'Sumber berkas unggahan tidak sah.'];
        }

        $finfo = new finfo(FILEINFO_MIME_TYPE);
        $realMime = $finfo->file($tmpPath);
        if ($realMime === false || !array_key_exists($realMime, $allowedMimeMap)) {
            return ['ok' => false, 'error' => 'Tipe berkas tidak diizinkan. Gunakan gambar JPG, PNG, WEBP, atau PDF yang valid.'];
        }

        $ext = $allowedMimeMap[$realMime];
        $randomName = bin2hex(random_bytes(16)) . '.' . $ext;
        $targetDir = UPLOAD_PATH . '/' . trim($subDir, '/');
        if (!is_dir($targetDir)) {
            mkdir($targetDir, 0755, true);
        }

        $destination = $targetDir . '/' . $randomName;
        $moved = APP_ENV === 'testing' ? copy($tmpPath, $destination) : move_uploaded_file($tmpPath, $destination);

        if (!$moved) {
            return ['ok' => false, 'error' => 'Gagal memindahkan berkas ke penyimpanan aman.'];
        }

        return [
            'ok'       => true,
            'filename' => $randomName,
            'mime'     => $realMime,
            'size'     => $size,
        ];
    }
}

/**
 * Helper global ringkas untuk view & route URL.
 */
function e(?string $value): string
{
    return Security::escape($value);
}

function url(string $path = '/'): string
{
    $cleanPath = '/' . ltrim($path, '/');
    return BASE_PATH_URL . ($cleanPath === '/' ? '/' : $cleanPath);
}

function asset(string $path): string
{
    return BASE_PATH_URL . '/' . ltrim($path, '/');
}

function formatRupiah($amount): string
{
    return 'Rp ' . number_format((float) $amount, 0, ',', '.');
}

function formatDateIndo(?string $dateStr, bool $withTime = false): string
{
    if (empty($dateStr)) {
        return '-';
    }
    $ts = strtotime($dateStr);
    if ($ts === false) {
        return $dateStr;
    }
    $months = [
        1 => 'Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun',
        'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des',
    ];
    $d = date('d', $ts);
    $m = $months[(int) date('n', $ts)] ?? date('M', $ts);
    $y = date('Y', $ts);
    $formatted = "{$d} {$m} {$y}";
    if ($withTime) {
        $formatted .= ' ' . date('H:i', $ts) . ' WIB';
    }
    return $formatted;
}

function statusBadgeHtml(string $status): string
{
    $label = e(statusLabel($status));
    switch ($status) {
        case 'verified':
        case 'approved':
        case 'completed':
        case 'active':
            return '<span class="badge badge-af-success">' . $label . '</span>';
        case 'pending':
            return '<span class="badge badge-af-warning">' . $label . '</span>';
        case 'rejected':
        case 'inactive':
            return '<span class="badge badge-af-danger">' . $label . '</span>';
        default:
            return '<span class="badge bg-secondary-subtle text-secondary">' . e($status) . '</span>';
    }
}

function statusLabel(string $status): string
{
    switch ($status) {
        case 'pending':   return 'Menunggu Verifikasi';
        case 'verified':  return 'Terverifikasi';
        case 'rejected':  return 'Ditolak';
        case 'active':    return 'Aktif';
        case 'inactive':  return 'Nonaktif';
        case 'completed': return 'Selesai';
        case 'approved':  return 'Disetujui';
        default:          return ucfirst($status);
    }
}

function roleLabel(string $role): string
{
    switch ($role) {
        case 'super_admin':     return 'Super Admin / Bendahara DKM';
        case 'staff_publikasi': return 'Staff Publikasi DKM';
        case 'donor':           return 'Donatur';
        default:                return ucfirst($role);
    }
}
