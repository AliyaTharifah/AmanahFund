<?php
declare(strict_types=1);

class AuthController extends Controller
{
    public function showLogin(): void
    {
        if (Session::isLoggedIn()) {
            $this->redirectAfterLogin(Session::role() ?? 'donor');
        }

        $this->view('auth/login', [
            'pageTitle' => 'Masuk Akun — AmanahFund',
            'activeNav' => 'login',
        ]);
    }

    public function login(): void
    {
        Security::requireCsrf();

        $email = trim((string) ($_POST['email'] ?? ''));
        $password = (string) ($_POST['password'] ?? '');

        Session::setOld(['email' => $email]);

        if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL) || $password === '') {
            Session::setFlash('danger', 'Masukkan alamat email yang valid dan kata sandi Anda.');
            $this->redirect('/login');
        }

        $userModel = new User();
        $user = $userModel->findByEmail($email);

        if (!$user || !empty($user['deleted_at']) || !empty($user['is_anonymized'])) {
            Session::setFlash('danger', 'Email atau kata sandi tidak sesuai.');
            $this->redirect('/login');
        }

        if (!password_verify($password, $user['password'])) {
            if (Security::isAdminRole($user['role'])) {
                AuditLog::record((int) $user['id'], 'ADMIN_LOGIN_FAILED', 'users', (int) $user['id'], 'Percobaan masuk akun admin gagal karena kata sandi salah.');
            }
            Session::setFlash('danger', 'Email atau kata sandi tidak sesuai.');
            $this->redirect('/login');
        }

        Session::setUser($user);
        Session::clearOld();

        if (Security::isAdminRole($user['role'])) {
            AuditLog::record(
                (int) $user['id'],
                'ADMIN_LOGIN',
                'users',
                (int) $user['id'],
                'Pengurus (' . roleLabel($user['role']) . ') masuk ke sistem.'
            );
        }

        Session::setFlash('success', 'Selamat datang kembali, ' . $user['name'] . '.');
        $this->redirectAfterLogin($user['role']);
    }

    public function showRegister(): void
    {
        if (Session::isLoggedIn()) {
            $this->redirectAfterLogin(Session::role() ?? 'donor');
        }

        $this->view('auth/register', [
            'pageTitle' => 'Daftar Donatur — AmanahFund',
            'activeNav' => 'register',
        ]);
    }

    public function register(): void
    {
        Security::requireCsrf();

        $name = trim((string) ($_POST['name'] ?? ''));
        $email = strtolower(trim((string) ($_POST['email'] ?? '')));
        $phone = trim((string) ($_POST['phone'] ?? ''));
        $password = (string) ($_POST['password'] ?? '');
        $confirm = (string) ($_POST['password_confirmation'] ?? '');

        Session::setOld([
            'name'  => $name,
            'email' => $email,
            'phone' => $phone,
        ]);

        if (mb_strlen($name) < 3 || mb_strlen($name) > 120) {
            Session::setFlash('danger', 'Nama lengkap harus terdiri dari 3 hingga 120 karakter.');
            $this->redirect('/register');
        }

        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            Session::setFlash('danger', 'Format alamat email tidak valid.');
            $this->redirect('/register');
        }

        if (strlen($password) < 8) {
            Session::setFlash('danger', 'Kata sandi minimal terdiri dari 8 karakter.');
            $this->redirect('/register');
        }

        if ($password !== $confirm) {
            Session::setFlash('danger', 'Konfirmasi kata sandi tidak cocok.');
            $this->redirect('/register');
        }

        if ($phone !== '' && !preg_match('/^[0-9+\-\s]{8,20}$/', $phone)) {
            Session::setFlash('danger', 'Format nomor telepon tidak valid.');
            $this->redirect('/register');
        }

        $userModel = new User();
        if ($userModel->findByEmail($email)) {
            Session::setFlash('danger', 'Alamat email sudah terdaftar. Silakan gunakan email lain atau masuk.');
            $this->redirect('/register');
        }

        $userId = $userModel->createDonor($name, $email, $password, $phone);
        $newUser = $userModel->findById($userId);

        Session::setUser($newUser);
        Session::clearOld();
        AuditLog::record($userId, 'DONOR_REGISTERED', 'users', $userId, 'Akun donatur baru berhasil didaftarkan.');

        Session::setFlash('success', 'Pendaftaran berhasil! Selamat datang di AmanahFund.');
        $this->redirect('/donatur/dashboard');
    }

    public function logout(): void
    {
        Security::requireCsrf();
        $uid = Session::userId();
        $role = Session::role();
        if ($uid && Security::isAdminRole($role)) {
            AuditLog::record($uid, 'ADMIN_LOGOUT', 'users', $uid, 'Pengurus keluar dari sistem.');
        }

        Session::destroy();
        Session::start();
        Session::setFlash('info', 'Anda telah keluar dari sistem dengan aman.');
        $this->redirect('/login');
    }

    private function redirectAfterLogin(string $role): void
    {
        if (Security::isAdminRole($role)) {
            $this->redirect('/admin/dashboard');
        }
        $this->redirect('/donatur/dashboard');
    }
}
