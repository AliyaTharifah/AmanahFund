<?php
declare(strict_types=1);

class PrivacyController extends Controller
{
    public function index(): void
    {
        Security::requireAuth();
        $userId = (int) Session::userId();

        $userModel = new User();
        $prModel = new PrivacyRequest();
        $donationModel = new Donation();

        $user = $userModel->findById($userId);
        $requests = $prModel->getByUser($userId);
        $donorSummary = $donationModel->getDonorSummary($userId);

        $this->view('privacy/index', [
            'pageTitle'    => 'Privacy Center — AmanahFund',
            'activeMenu'   => 'privacy',
            'user'         => $user,
            'requests'     => $requests,
            'donorSummary' => $donorSummary,
        ], 'dashboard');
    }

    public function exportJson(): void
    {
        Security::requireAuth();
        $userId = (int) Session::userId();
        $format = strtolower((string) ($_GET['format'] ?? 'json'));

        $userModel = new User();
        $data = $userModel->exportPersonalData($userId);
        if (!$data) {
            Session::setFlash('danger', 'Data pengguna tidak ditemukan.');
            $this->redirect('/privacy-center');
        }

        $prModel = new PrivacyRequest();
        $prModel->create(
            $userId,
            'export',
            'Pengguna mengunduh salinan data pribadi (' . strtoupper($format) . ').',
            'completed',
            'Ekspor mandiri selesai.'
        );

        AuditLog::record(
            $userId,
            'PRIVACY_DATA_EXPORT',
            'users',
            $userId,
            'Pengguna mengekspor salinan data pribadi dalam format ' . strtoupper($format) . '.'
        );

        if ($format === 'csv') {
            header('Content-Type: text/csv; charset=utf-8');
            header('Content-Disposition: attachment; filename="amanahfund-data-pribadi-' . date('Ymd-His') . '.csv"');
            $out = fopen('php://output', 'w');
            fputcsv($out, ['Kategori', 'Referensi/Atribut', 'Program/Nilai', 'Nominal', 'Metode', 'Status', 'Tanggal']);
            fputcsv($out, ['Profil', 'Nama', $data['profile']['name'], '', '', '', $data['profile']['created_at']]);
            fputcsv($out, ['Profil', 'Email', $data['profile']['email'], '', '', '', '']);
            fputcsv($out, ['Profil', 'Telepon', $data['profile']['phone'] ?? '-', '', '', '', '']);
            foreach ($data['donations'] as $don) {
                fputcsv($out, [
                    'Donasi',
                    $don['reference_code'],
                    $don['program_title'],
                    $don['amount'],
                    $don['payment_method'],
                    $don['status'],
                    $don['created_at'],
                ]);
            }
            fclose($out);
            exit;
        }

        header('Content-Type: application/json; charset=utf-8');
        header('Content-Disposition: attachment; filename="amanahfund-data-pribadi-' . date('Ymd-His') . '.json"');
        echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
        exit;
    }

    public function submitDeleteRequest(): void
    {
        Security::requireAuth();
        Security::requireCsrf();

        $userId = (int) Session::userId();
        $role = Session::role();

        if ($role === 'super_admin') {
            Session::setFlash('warning', 'Akun Super Admin utama tidak dapat mengajukan penghapusan mandiri demi menjaga keberlangsungan tata kelola DKM.');
            $this->redirect('/privacy-center');
        }

        $reason = trim((string) ($_POST['reason'] ?? ''));
        if (mb_strlen($reason) < 10) {
            Session::setFlash('danger', 'Mohon sertakan alasan pengajuan penghapusan/anonimisasi minimal 10 karakter.');
            $this->redirect('/privacy-center');
        }

        $prModel = new PrivacyRequest();
        if ($prModel->hasPendingDeleteRequest($userId)) {
            Session::setFlash('warning', 'Anda sudah memiliki pengajuan penghapusan akun yang sedang menunggu proses admin.');
            $this->redirect('/privacy-center');
        }

        $reqId = $prModel->create($userId, 'delete', $reason, 'pending');
        AuditLog::record(
            $userId,
            'PRIVACY_DELETE_REQUESTED',
            'privacy_requests',
            $reqId,
            'Pengguna mengajukan permintaan penghapusan/anonimisasi data pribadi.'
        );

        Session::setFlash('success', 'Pengajuan penghapusan/anonimisasi akun berhasil dikirim dan akan ditinjau oleh Admin DKM.');
        $this->redirect('/privacy-center');
    }
}
