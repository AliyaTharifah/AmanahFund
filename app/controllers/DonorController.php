<?php
declare(strict_types=1);

class DonorController extends Controller
{
    public function dashboard(): void
    {
        Security::requireRole(['donor']);
        $userId = (int) Session::userId();

        $donationModel = new Donation();
        $programModel = new Program();

        $summary = $donationModel->getDonorSummary($userId);
        $recentDonations = array_slice($donationModel->getByUser($userId), 0, 5);
        $activePrograms = $programModel->getAll(true);

        $this->view('donor/dashboard', [
            'pageTitle'       => 'Dashboard Donatur — AmanahFund',
            'activeMenu'      => 'dashboard',
            'summary'         => $summary,
            'recentDonations' => $recentDonations,
            'activePrograms'  => array_slice($activePrograms, 0, 3),
        ], 'dashboard');
    }

    public function donateForm(): void
    {
        Security::requireRole(['donor']);
        $programModel = new Program();
        $encKeyModel = new EncryptionKey();
        $userModel = new User();

        $user = $userModel->findById((int) Session::userId());
        $activePrograms = $programModel->getAll(true);
        $selectedProgramId = (int) ($_GET['program_id'] ?? 0);
        $activePublicKey = $encKeyModel->getActivePublicKey();

        $this->view('donor/donate', [
            'pageTitle'         => 'Kirim Donasi — AmanahFund',
            'activeMenu'        => 'donate',
            'activePrograms'    => $activePrograms,
            'selectedProgramId' => $selectedProgramId,
            'activePublicKey'   => $activePublicKey,
            'user'              => $user,
        ], 'dashboard');
    }

    public function storeDonation(): void
    {
        Security::requireRole(['donor']);
        Security::requireCsrf();

        $userId = (int) Session::userId();
        $programId = (int) ($_POST['program_id'] ?? 0);
        $amountRaw = str_replace(['.', ',', ' '], ['', '', ''], (string) ($_POST['amount'] ?? '0'));
        $amount = (float) $amountRaw;
        $paymentMethod = trim((string) ($_POST['payment_method'] ?? ''));
        $isAnonymous = isset($_POST['is_anonymous']) ? 1 : 0;
        $encryptedNote = trim((string) ($_POST['encrypted_note'] ?? ''));

        Session::setOld([
            'program_id'     => (string) $programId,
            'amount'         => (string) $amountRaw,
            'payment_method' => $paymentMethod,
        ]);

        $programModel = new Program();
        $program = $programModel->findById($programId);
        if (!$program || $program['status'] !== 'active') {
            Session::setFlash('danger', 'Program donasi yang dipilih tidak valid atau sudah tidak aktif.');
            $this->redirect('/donatur/donasi');
        }

        if ($amount < 1000 || $amount > 1000000000) {
            Session::setFlash('danger', 'Nominal donasi harus berupa angka positif minimal Rp 1.000.');
            $this->redirect('/donatur/donasi?program_id=' . $programId);
        }

        $allowedMethods = ['Transfer Bank BSI', 'Transfer Bank Muamalat', 'QRIS Masjid'];
        if (!in_array($paymentMethod, $allowedMethods, true)) {
            Session::setFlash('danger', 'Metode pembayaran simulasi tidak valid.');
            $this->redirect('/donatur/donasi?program_id=' . $programId);
        }

        // Pastikan catatan privat jika diisi sudah terenkripsi JSON (bukan plaintext)
        if ($encryptedNote !== '') {
            $decoded = json_decode($encryptedNote, true);
            if (!is_array($decoded) || empty($decoded['ciphertext']) || empty($decoded['wrappedKey']) || empty($decoded['iv'])) {
                Session::setFlash('danger', 'Format catatan terenkripsi tidak valid. Pastikan JavaScript aktif agar pesan doa terenkripsi sebelum dikirim.');
                $this->redirect('/donatur/donasi?program_id=' . $programId);
            }
        }

        $allowedProofMimes = [
            'image/jpeg'      => 'jpg',
            'image/png'       => 'png',
            'image/webp'      => 'webp',
            'application/pdf' => 'pdf',
        ];
        $uploadResult = Security::validateAndStoreUpload(
            $_FILES['payment_proof'] ?? [],
            'proofs',
            $allowedProofMimes,
            MAX_UPLOAD_SIZE_BYTES
        );

        if (!$uploadResult['ok']) {
            Session::setFlash('danger', $uploadResult['error'] ?? 'Gagal mengunggah bukti transfer.');
            $this->redirect('/donatur/donasi?program_id=' . $programId);
        }

        $donationModel = new Donation();
        $donationId = $donationModel->createWithProof([
            'user_id'        => $userId,
            'program_id'     => $programId,
            'amount'         => $amount,
            'payment_method' => $paymentMethod,
            'is_anonymous'   => $isAnonymous,
            'encrypted_note' => $encryptedNote,
        ], $uploadResult);

        Session::clearOld();
        AuditLog::record(
            $userId,
            'CREATE_DONATION',
            'donations',
            $donationId,
            'Donatur mengajukan donasi ke program #' . $programId . ' sebesar ' . formatRupiah($amount) . ' (status: pending).'
        );

        Session::setFlash('success', 'Alhamdulillah, donasi dan bukti transfer berhasil dikirim. Menunggu verifikasi pengurus DKM.');
        $this->redirect('/donatur/riwayat/' . $donationId);
    }

    public function history(): void
    {
        Security::requireRole(['donor']);
        $userId = (int) Session::userId();

        $donationModel = new Donation();
        $donations = $donationModel->getByUser($userId);

        $this->view('donor/history', [
            'pageTitle'  => 'Riwayat Donasi Saya — AmanahFund',
            'activeMenu' => 'history',
            'donations'  => $donations,
        ], 'dashboard');
    }

    public function detail(string $id): void
    {
        Security::requireRole(['donor']);
        $userId = (int) Session::userId();
        $donationId = (int) $id;

        $donationModel = new Donation();
        $donation = $donationModel->findOwnedByUser($donationId, $userId);

        if (!$donation) {
            AuditLog::record(
                $userId,
                'IDOR_DONATION_ACCESS_BLOCKED',
                'donations',
                $donationId,
                'Percobaan akses detail transaksi #' . $donationId . ' yang bukan milik pengguna aktif.'
            );
            http_response_code(403);
            $pageTitle = 'Akses Ditolak (403)';
            require APP_PATH . '/views/errors/403.php';
            return;
        }

        $this->view('donor/detail', [
            'pageTitle'  => 'Detail Donasi ' . $donation['reference_code'] . ' — AmanahFund',
            'activeMenu' => 'history',
            'donation'   => $donation,
        ], 'dashboard');
    }

    public function profile(): void
    {
        Security::requireRole(['donor']);
        $userModel = new User();
        $user = $userModel->findById((int) Session::userId());

        $this->view('donor/profile', [
            'pageTitle'  => 'Profil Saya — AmanahFund',
            'activeMenu' => 'profile',
            'user'       => $user,
        ], 'dashboard');
    }

    public function updateProfile(): void
    {
        Security::requireRole(['donor']);
        Security::requireCsrf();

        $userId = (int) Session::userId();
        $name = trim((string) ($_POST['name'] ?? ''));
        $phone = trim((string) ($_POST['phone'] ?? ''));
        $isAnonDefault = isset($_POST['is_anon_default']) ? 1 : 0;

        if (mb_strlen($name) < 3 || mb_strlen($name) > 120) {
            Session::setFlash('danger', 'Nama lengkap harus antara 3 hingga 120 karakter.');
            $this->redirect('/donatur/profil');
        }

        if ($phone !== '' && !preg_match('/^[0-9+\-\s]{8,20}$/', $phone)) {
            Session::setFlash('danger', 'Format nomor telepon tidak valid.');
            $this->redirect('/donatur/profil');
        }

        $userModel = new User();
        $userModel->updateProfile($userId, $name, $phone, $isAnonDefault);
        $updated = $userModel->findById($userId);
        Session::setUser($updated);

        AuditLog::record($userId, 'UPDATE_PROFILE', 'users', $userId, 'Donatur memperbarui informasi profil.');
        Session::setFlash('success', 'Profil Anda berhasil diperbarui.');
        $this->redirect('/donatur/profil');
    }

    public function updatePassword(): void
    {
        Security::requireRole(['donor']);
        Security::requireCsrf();

        $userId = (int) Session::userId();
        $current = (string) ($_POST['current_password'] ?? '');
        $newPass = (string) ($_POST['new_password'] ?? '');
        $confirm = (string) ($_POST['confirm_password'] ?? '');

        $userModel = new User();
        if (!$userModel->verifyPasswordById($userId, $current)) {
            Session::setFlash('danger', 'Kata sandi saat ini tidak sesuai.');
            $this->redirect('/donatur/profil');
        }

        if (strlen($newPass) < 8) {
            Session::setFlash('danger', 'Kata sandi baru minimal 8 karakter.');
            $this->redirect('/donatur/profil');
        }

        if ($newPass !== $confirm) {
            Session::setFlash('danger', 'Konfirmasi kata sandi baru tidak cocok.');
            $this->redirect('/donatur/profil');
        }

        $userModel->updatePassword($userId, $newPass);
        AuditLog::record($userId, 'CHANGE_PASSWORD', 'users', $userId, 'Donatur memperbarui kata sandi akun.');
        Session::setFlash('success', 'Kata sandi berhasil diperbarui.');
        $this->redirect('/donatur/profil');
    }
}
