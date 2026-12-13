<?php
declare(strict_types=1);

class AdminController extends Controller
{
    public function dashboard(): void
    {
        Security::requireRole(['super_admin', 'staff_publikasi']);

        $donationModel = new Donation();
        $programModel = new Program();
        $userModel = new User();

        $stats = $donationModel->getFinancialStats();
        $donorCount = $userModel->countActiveDonors();
        $activeProgramCount = $programModel->countActive();
        $recentTransactions = $donationModel->getAllForAdmin(null, 8);
        $recentAudits = AuditLog::getRecent(8);
        $monthlyTrend = $donationModel->getMonthlyTrend(6);

        $this->view('admin/dashboard', [
            'pageTitle'          => 'Dashboard Admin DKM — AmanahFund',
            'activeMenu'         => 'admin_dashboard',
            'stats'              => $stats,
            'donorCount'         => $donorCount,
            'activeProgramCount' => $activeProgramCount,
            'recentTransactions' => $recentTransactions,
            'recentAudits'       => $recentAudits,
            'monthlyTrend'       => $monthlyTrend,
        ], 'dashboard');
    }

    public function programs(): void
    {
        Security::requireRole(['super_admin', 'staff_publikasi']);
        $programModel = new Program();
        $programs = $programModel->getAll(false);

        $this->view('admin/programs', [
            'pageTitle'  => 'Kelola Program Donasi — AmanahFund',
            'activeMenu' => 'admin_programs',
            'programs'   => $programs,
        ], 'dashboard');
    }

    public function storeProgram(): void
    {
        Security::requireRole(['super_admin', 'staff_publikasi']);
        Security::requireCsrf();

        $title = trim((string) ($_POST['title'] ?? ''));
        $category = trim((string) ($_POST['category'] ?? 'Operasional Masjid'));
        $description = trim((string) ($_POST['description'] ?? ''));
        $targetRaw = str_replace(['.', ',', ' '], ['', '', ''], (string) ($_POST['target_amount'] ?? '0'));
        $targetAmount = (float) $targetRaw;
        $status = (string) ($_POST['status'] ?? 'active');

        if (mb_strlen($title) < 5 || mb_strlen($description) < 15 || $targetAmount < 100000) {
            Session::setFlash('danger', 'Judul minimal 5 karakter, deskripsi minimal 15 karakter, dan target dana minimal Rp 100.000.');
            $this->redirect('/admin/programs');
        }

        if (!in_array($status, ['active', 'inactive', 'completed'], true)) {
            $status = 'active';
        }

        $imagePath = 'assets/images/program-renovasi.svg';
        if (!empty($_FILES['image']['name'])) {
            $upload = Security::validateAndStoreUpload(
                $_FILES['image'],
                'programs',
                ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'],
                MAX_UPLOAD_SIZE_BYTES
            );
            if (!$upload['ok']) {
                Session::setFlash('danger', $upload['error'] ?? 'Gagal mengunggah gambar program.');
                $this->redirect('/admin/programs');
            }
            $imagePath = 'uploads/programs/' . $upload['filename'];
        }

        $programModel = new Program();
        $newId = $programModel->create([
            'title'         => $title,
            'category'      => $category,
            'description'   => $description,
            'image_path'    => $imagePath,
            'target_amount' => $targetAmount,
            'status'        => $status,
            'created_by'    => Session::userId(),
        ]);

        AuditLog::record(
            Session::userId(),
            'CREATE_PROGRAM',
            'donation_programs',
            $newId,
            'Menambahkan program donasi baru: "' . $title . '" dengan target ' . formatRupiah($targetAmount) . '.'
        );

        Session::setFlash('success', 'Program donasi baru berhasil ditambahkan.');
        $this->redirect('/admin/programs');
    }

    public function updateProgram(string $id): void
    {
        Security::requireRole(['super_admin', 'staff_publikasi']);
        Security::requireCsrf();

        $programId = (int) $id;
        $programModel = new Program();
        $existing = $programModel->findById($programId);
        if (!$existing) {
            Session::setFlash('danger', 'Program donasi tidak ditemukan.');
            $this->redirect('/admin/programs');
        }

        $title = trim((string) ($_POST['title'] ?? ''));
        $category = trim((string) ($_POST['category'] ?? 'Operasional Masjid'));
        $description = trim((string) ($_POST['description'] ?? ''));
        $targetRaw = str_replace(['.', ',', ' '], ['', '', ''], (string) ($_POST['target_amount'] ?? '0'));
        $targetAmount = (float) $targetRaw;
        $status = (string) ($_POST['status'] ?? 'active');

        if (mb_strlen($title) < 5 || mb_strlen($description) < 15 || $targetAmount < 100000) {
            Session::setFlash('danger', 'Data pembaruan program tidak valid.');
            $this->redirect('/admin/programs');
        }

        if (!in_array($status, ['active', 'inactive', 'completed'], true)) {
            $status = $existing['status'];
        }

        $imagePath = $existing['image_path'];
        if (!empty($_FILES['image']['name'])) {
            $upload = Security::validateAndStoreUpload(
                $_FILES['image'],
                'programs',
                ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'],
                MAX_UPLOAD_SIZE_BYTES
            );
            if (!$upload['ok']) {
                Session::setFlash('danger', $upload['error'] ?? 'Gagal mengunggah gambar program.');
                $this->redirect('/admin/programs');
            }
            $imagePath = 'uploads/programs/' . $upload['filename'];
        }

        $programModel->update($programId, [
            'title'         => $title,
            'category'      => $category,
            'description'   => $description,
            'image_path'    => $imagePath,
            'target_amount' => $targetAmount,
            'status'        => $status,
        ]);

        AuditLog::record(
            Session::userId(),
            'UPDATE_PROGRAM',
            'donation_programs',
            $programId,
            'Memperbarui program "' . $title . '" (status: ' . $status . ').'
        );

        Session::setFlash('success', 'Program donasi berhasil diperbarui.');
        $this->redirect('/admin/programs');
    }

    public function deleteProgram(string $id): void
    {
        Security::requireRole(['super_admin', 'staff_publikasi']);
        Security::requireCsrf();

        $programId = (int) $id;
        $programModel = new Program();
        $existing = $programModel->findById($programId);
        if (!$existing) {
            Session::setFlash('danger', 'Program donasi tidak ditemukan.');
            $this->redirect('/admin/programs');
        }

        $outcome = $programModel->deleteOrDeactivate($programId);
        AuditLog::record(
            Session::userId(),
            $outcome === 'deleted' ? 'DELETE_PROGRAM' : 'DEACTIVATE_PROGRAM',
            'donation_programs',
            $programId,
            ($outcome === 'deleted' ? 'Menghapus' : 'Menonaktifkan') . ' program "' . $existing['title'] . '".'
        );

        $msg = $outcome === 'deleted'
            ? 'Program donasi berhasil dihapus.'
            : 'Program memiliki riwayat transaksi sehingga statusnya dinonaktifkan untuk menjaga integritas laporan.';
        Session::setFlash('success', $msg);
        $this->redirect('/admin/programs');
    }

    public function transactions(): void
    {
        Security::requireRole(['super_admin', 'staff_publikasi']);
        $statusFilter = isset($_GET['status']) ? (string) $_GET['status'] : null;

        $donationModel = new Donation();
        $transactions = $donationModel->getAllForAdmin($statusFilter, 150);

        $this->view('admin/transactions', [
            'pageTitle'    => 'Transaksi & Verifikasi Donasi — AmanahFund',
            'activeMenu'   => 'admin_transactions',
            'transactions' => $transactions,
            'statusFilter' => $statusFilter,
        ], 'dashboard');
    }

    public function transactionDetail(string $id): void
    {
        Security::requireRole(['super_admin', 'staff_publikasi']);
        $donationId = (int) $id;

        $donationModel = new Donation();
        $donation = $donationModel->findById($donationId);
        if (!$donation) {
            Session::setFlash('danger', 'Transaksi donasi tidak ditemukan.');
            $this->redirect('/admin/transactions');
        }

        $this->view('admin/transaction_detail', [
            'pageTitle'  => 'Detail Transaksi ' . $donation['reference_code'] . ' — AmanahFund',
            'activeMenu' => 'admin_transactions',
            'donation'   => $donation,
        ], 'dashboard');
    }

    public function verifyTransaction(string $id): void
    {
        Security::requireRole(['super_admin']);
        Security::requireCsrf();

        $donationId = (int) $id;
        $donationModel = new Donation();
        $donation = $donationModel->findById($donationId);
        if (!$donation) {
            Session::setFlash('danger', 'Transaksi tidak ditemukan.');
            $this->redirect('/admin/transactions');
        }

        $donationModel->verify($donationId, (int) Session::userId());
        AuditLog::record(
            Session::userId(),
            'VERIFY_DONATION',
            'donations',
            $donationId,
            'Memverifikasi donasi ' . $donation['reference_code'] . ' sebesar ' . formatRupiah($donation['amount']) . '.'
        );

        Session::setFlash('success', 'Donasi ' . $donation['reference_code'] . ' telah diverifikasi dan saldo program diperbarui.');
        $this->redirect('/admin/transactions/' . $donationId);
    }

    public function rejectTransaction(string $id): void
    {
        Security::requireRole(['super_admin']);
        Security::requireCsrf();

        $donationId = (int) $id;
        $reason = trim((string) ($_POST['rejection_reason'] ?? ''));
        if (mb_strlen($reason) < 5) {
            Session::setFlash('danger', 'Mohon cantumkan alasan penolakan minimal 5 karakter.');
            $this->redirect('/admin/transactions/' . $donationId);
        }

        $donationModel = new Donation();
        $donation = $donationModel->findById($donationId);
        if (!$donation) {
            Session::setFlash('danger', 'Transaksi tidak ditemukan.');
            $this->redirect('/admin/transactions');
        }

        $donationModel->reject($donationId, (int) Session::userId(), $reason);
        AuditLog::record(
            Session::userId(),
            'REJECT_DONATION',
            'donations',
            $donationId,
            'Menolak donasi ' . $donation['reference_code'] . '. Alasan: ' . $reason
        );

        Session::setFlash('warning', 'Donasi ' . $donation['reference_code'] . ' ditolak.');
        $this->redirect('/admin/transactions/' . $donationId);
    }

    public function distributions(): void
    {
        Security::requireRole(['super_admin', 'staff_publikasi']);

        $distModel = new FundDistribution();
        $programModel = new Program();
        $donationModel = new Donation();

        $distributions = $distModel->getAll(100);
        $programs = $programModel->getAll(false);
        $stats = $donationModel->getFinancialStats();

        $this->view('admin/distributions', [
            'pageTitle'     => 'Penyaluran Dana Masjid — AmanahFund',
            'activeMenu'    => 'admin_distributions',
            'distributions' => $distributions,
            'programs'      => $programs,
            'stats'         => $stats,
        ], 'dashboard');
    }

    public function storeDistribution(): void
    {
        Security::requireRole(['super_admin', 'staff_publikasi']);
        Security::requireCsrf();

        $programId = (int) ($_POST['program_id'] ?? 0);
        $activityName = trim((string) ($_POST['activity_name'] ?? ''));
        $amountRaw = str_replace(['.', ',', ' '], ['', '', ''], (string) ($_POST['amount'] ?? '0'));
        $amount = (float) $amountRaw;
        $distributedAt = trim((string) ($_POST['distributed_at'] ?? date('Y-m-d')));
        $recipientInfo = trim((string) ($_POST['recipient_info'] ?? ''));
        $description = trim((string) ($_POST['description'] ?? ''));

        $programModel = new Program();
        $program = $programModel->findById($programId);
        if (!$program) {
            Session::setFlash('danger', 'Program donasi tidak valid.');
            $this->redirect('/admin/distributions');
        }

        if (mb_strlen($activityName) < 5 || mb_strlen($recipientInfo) < 3 || mb_strlen($description) < 10 || $amount <= 0) {
            Session::setFlash('danger', 'Lengkapi seluruh data penyaluran dengan nominal positif yang valid.');
            $this->redirect('/admin/distributions');
        }

        $donationModel = new Donation();
        $stats = $donationModel->getFinancialStats();
        if ($amount > $stats['saldo']) {
            Session::setFlash('danger', 'Nominal penyaluran melebihi saldo kas masjid tersedia (' . formatRupiah($stats['saldo']) . ').');
            $this->redirect('/admin/distributions');
        }

        $proofFile = null;
        if (!empty($_FILES['proof_file']['name'])) {
            $upload = Security::validateAndStoreUpload(
                $_FILES['proof_file'],
                'distributions',
                ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp', 'application/pdf' => 'pdf'],
                MAX_UPLOAD_SIZE_BYTES
            );
            if (!$upload['ok']) {
                Session::setFlash('danger', $upload['error'] ?? 'Gagal mengunggah bukti penyaluran.');
                $this->redirect('/admin/distributions');
            }
            $proofFile = 'uploads/distributions/' . $upload['filename'];
        }

        $distModel = new FundDistribution();
        $distId = $distModel->create([
            'program_id'     => $programId,
            'activity_name'  => $activityName,
            'amount'         => $amount,
            'description'    => $description,
            'recipient_info' => $recipientInfo,
            'proof_file'     => $proofFile,
            'distributed_at' => $distributedAt,
            'created_by'     => Session::userId(),
        ]);

        AuditLog::record(
            Session::userId(),
            'CREATE_DISTRIBUTION',
            'fund_distributions',
            $distId,
            'Mencatat penyaluran dana "' . $activityName . '" sebesar ' . formatRupiah($amount) . '.'
        );

        Session::setFlash('success', 'Penyaluran dana berhasil dicatat dan laporan transparansi publik diperbarui.');
        $this->redirect('/admin/distributions');
    }

    public function privacyRequests(): void
    {
        Security::requireRole(['super_admin']);
        $prModel = new PrivacyRequest();
        $requests = $prModel->getAllForAdmin();

        $this->view('admin/privacy_requests', [
            'pageTitle'  => 'Permintaan Privasi Pengguna — AmanahFund',
            'activeMenu' => 'admin_privacy',
            'requests'   => $requests,
        ], 'dashboard');
    }

    public function processPrivacyRequest(string $id): void
    {
        Security::requireRole(['super_admin']);
        Security::requireCsrf();

        $requestId = (int) $id;
        $decision = (string) ($_POST['decision'] ?? '');
        $adminNote = trim((string) ($_POST['admin_note'] ?? ''));

        if (!in_array($decision, ['approve', 'reject'], true)) {
            Session::setFlash('danger', 'Tindakan tidak valid.');
            $this->redirect('/admin/privacy-requests');
        }

        $prModel = new PrivacyRequest();
        $req = $prModel->findById($requestId);
        if (!$req) {
            Session::setFlash('danger', 'Permintaan privasi tidak ditemukan.');
            $this->redirect('/admin/privacy-requests');
        }

        $ok = $prModel->processDelete($requestId, (int) Session::userId(), $decision, $adminNote ?: null);
        if (!$ok) {
            Session::setFlash('warning', 'Permintaan sudah diproses sebelumnya atau tidak valid.');
            $this->redirect('/admin/privacy-requests');
        }

        AuditLog::record(
            Session::userId(),
            $decision === 'approve' ? 'APPROVE_PRIVACY_DELETE' : 'REJECT_PRIVACY_DELETE',
            'privacy_requests',
            $requestId,
            ($decision === 'approve'
                ? 'Menyetujui anonimisasi akun pengguna #' . $req['user_id']
                : 'Menolak permintaan penghapusan akun pengguna #' . $req['user_id']) . '.'
        );

        Session::setFlash('success', $decision === 'approve'
            ? 'Akun pengguna berhasil dianonimkan dan catatan kas donasi tetap dipertahankan.'
            : 'Permintaan penghapusan akun ditolak.');
        $this->redirect('/admin/privacy-requests');
    }

    public function auditLogs(): void
    {
        Security::requireRole(['super_admin', 'staff_publikasi']);
        $actionFilter = isset($_GET['action']) ? (string) $_GET['action'] : null;

        $logs = AuditLog::getRecent(150, $actionFilter);
        $actions = AuditLog::getDistinctActions();

        $this->view('admin/audit_logs', [
            'pageTitle'    => 'Audit Log Aktivitas — AmanahFund',
            'activeMenu'   => 'admin_audit',
            'logs'         => $logs,
            'actions'      => $actions,
            'actionFilter' => $actionFilter,
        ], 'dashboard');
    }

    public function encryptionModule(): void
    {
        Security::requireRole(['super_admin']);
        $encKeyModel = new EncryptionKey();
        $activeKey = $encKeyModel->getActivePublicKey();

        $db = Database::getConnection();
        $encryptedDonations = $db->query(
            "SELECT d.id, d.reference_code, d.amount, d.is_anonymous, d.status, d.encrypted_note, d.created_at,
                    p.title AS program_title,
                    CASE WHEN d.is_anonymous = 1 THEN 'Hamba Allah (Anonim)' ELSE u.name END AS display_donor
             FROM donations d
             INNER JOIN donation_programs p ON p.id = d.program_id
             INNER JOIN users u ON u.id = d.user_id
             WHERE d.encrypted_note IS NOT NULL AND d.encrypted_note != ''
             ORDER BY d.created_at DESC"
        )->fetchAll();

        $this->view('admin/encryption', [
            'pageTitle'          => 'Modul Enkripsi E2EE (Web Crypto) — AmanahFund',
            'activeMenu'         => 'admin_encryption',
            'activeKey'          => $activeKey,
            'encryptedDonations' => $encryptedDonations,
        ], 'dashboard');
    }

    public function savePublicKey(): void
    {
        Security::requireRole(['super_admin']);
        Security::requireCsrf();

        $label = trim((string) ($_POST['key_label'] ?? 'Kunci Publik DKM'));
        $pubJwk = trim((string) ($_POST['public_key_jwk'] ?? ''));
        $fingerprint = trim((string) ($_POST['fingerprint'] ?? ''));

        $decoded = json_decode($pubJwk, true);
        if (!is_array($decoded) || ($decoded['kty'] ?? '') !== 'RSA' || isset($decoded['d'])) {
            Session::setFlash('danger', 'Public Key JWK tidak valid atau mengandung komponen Private Key (`d`). Server menolak penyimpanan komponen privat.');
            $this->redirect('/admin/encryption');
        }

        $encKeyModel = new EncryptionKey();
        $keyId = $encKeyModel->publishNewPublicKey(
            (int) Session::userId(),
            $label,
            $pubJwk,
            $fingerprint ?: ('SHA256:' . strtoupper(substr(hash('sha256', $pubJwk), 0, 20)))
        );

        AuditLog::record(
            Session::userId(),
            'PUBLISH_E2EE_PUBLIC_KEY',
            'encryption_public_keys',
            $keyId,
            'Mempublikasikan Public Key RSA-OAEP baru untuk enkripsi catatan donatur.'
        );

        Session::setFlash('success', 'Public Key RSA-OAEP baru berhasil dipublikasikan. Simpan Private Key Anda di perangkat lokal dengan aman!');
        $this->redirect('/admin/encryption');
    }

    public function profile(): void
    {
        Security::requireRole(['super_admin', 'staff_publikasi']);
        $userModel = new User();
        $user = $userModel->findById((int) Session::userId());

        $this->view('admin/profile', [
            'pageTitle'  => 'Profil Pengurus — AmanahFund',
            'activeMenu' => 'admin_profile',
            'user'       => $user,
        ], 'dashboard');
    }

    public function updateProfile(): void
    {
        Security::requireRole(['super_admin', 'staff_publikasi']);
        Security::requireCsrf();

        $userId = (int) Session::userId();
        $name = trim((string) ($_POST['name'] ?? ''));
        $phone = trim((string) ($_POST['phone'] ?? ''));

        if (mb_strlen($name) < 3 || mb_strlen($name) > 120) {
            Session::setFlash('danger', 'Nama harus 3–120 karakter.');
            $this->redirect('/admin/profil');
        }

        $userModel = new User();
        $userModel->updateProfile($userId, $name, $phone, 0);
        $updated = $userModel->findById($userId);
        Session::setUser($updated);

        AuditLog::record($userId, 'UPDATE_ADMIN_PROFILE', 'users', $userId, 'Pengurus memperbarui profil.');
        Session::setFlash('success', 'Profil pengurus berhasil diperbarui.');
        $this->redirect('/admin/profil');
    }

    public function updatePassword(): void
    {
        Security::requireRole(['super_admin', 'staff_publikasi']);
        Security::requireCsrf();

        $userId = (int) Session::userId();
        $current = (string) ($_POST['current_password'] ?? '');
        $newPass = (string) ($_POST['new_password'] ?? '');
        $confirm = (string) ($_POST['confirm_password'] ?? '');

        $userModel = new User();
        if (!$userModel->verifyPasswordById($userId, $current)) {
            Session::setFlash('danger', 'Kata sandi saat ini tidak sesuai.');
            $this->redirect('/admin/profil');
        }

        if (strlen($newPass) < 8 || $newPass !== $confirm) {
            Session::setFlash('danger', 'Kata sandi baru minimal 8 karakter dan konfirmasi harus cocok.');
            $this->redirect('/admin/profil');
        }

        $userModel->updatePassword($userId, $newPass);
        AuditLog::record($userId, 'CHANGE_ADMIN_PASSWORD', 'users', $userId, 'Pengurus memperbarui kata sandi.');
        Session::setFlash('success', 'Kata sandi berhasil diperbarui.');
        $this->redirect('/admin/profil');
    }
}
