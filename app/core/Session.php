<?php
declare(strict_types=1);

class Session
{
    public static function start(): void
    {
        if (session_status() === PHP_SESSION_ACTIVE) {
            return;
        }

        $isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
            || (($_SERVER['SERVER_PORT'] ?? '') === '443');

        ini_set('session.use_strict_mode', '1');
        ini_set('session.use_only_cookies', '1');

        session_name(SESSION_NAME);
        session_set_cookie_params([
            'lifetime' => SESSION_LIFETIME,
            'path'     => '/',
            'domain'   => '',
            'secure'   => $isHttps,
            'httponly' => true,
            'samesite' => 'Lax',
        ]);

        session_start();

        // Regenerasi sesi berkala setiap 30 menit untuk mencegah session fixation
        if (!isset($_SESSION['_last_regeneration'])) {
            $_SESSION['_last_regeneration'] = time();
        } elseif (time() - (int) $_SESSION['_last_regeneration'] > 1800) {
            session_regenerate_id(true);
            $_SESSION['_last_regeneration'] = time();
        }
    }

    public static function setUser(array $user): void
    {
        session_regenerate_id(true);
        $_SESSION['_last_regeneration'] = time();
        $_SESSION['user'] = [
            'id'              => (int) $user['id'],
            'name'            => (string) $user['name'],
            'email'           => (string) $user['email'],
            'role'            => (string) $user['role'],
            'is_anon_default' => (int) ($user['is_anon_default'] ?? 0),
        ];
    }

    public static function user(): ?array
    {
        return $_SESSION['user'] ?? null;
    }

    public static function userId(): ?int
    {
        return isset($_SESSION['user']['id']) ? (int) $_SESSION['user']['id'] : null;
    }

    public static function role(): ?string
    {
        return $_SESSION['user']['role'] ?? null;
    }

    public static function isLoggedIn(): bool
    {
        return !empty($_SESSION['user']['id']);
    }

    public static function destroy(): void
    {
        $_SESSION = [];
        if (ini_get('session.use_cookies')) {
            $params = session_get_cookie_params();
            setcookie(
                session_name(),
                '',
                time() - 42000,
                $params['path'],
                $params['domain'],
                $params['secure'],
                $params['httponly']
            );
        }
        session_destroy();
    }

    public static function setFlash(string $type, string $message): void
    {
        $_SESSION['_flash'] = [
            'type'    => $type,
            'message' => $message,
        ];
    }

    public static function getFlash(): ?array
    {
        if (!isset($_SESSION['_flash'])) {
            return null;
        }
        $flash = $_SESSION['_flash'];
        unset($_SESSION['_flash']);
        return $flash;
    }

    public static function setOld(array $data): void
    {
        unset($data['password'], $data['password_confirmation'], $data['current_password'], $data['_csrf_token']);
        $_SESSION['_old'] = $data;
    }

    public static function old(string $key, string $default = ''): string
    {
        return isset($_SESSION['_old'][$key]) ? (string) $_SESSION['_old'][$key] : $default;
    }

    public static function clearOld(): void
    {
        unset($_SESSION['_old']);
    }
}
