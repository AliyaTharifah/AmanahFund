<?php
declare(strict_types=1);

class FileController extends Controller
{
    /**
     * Sajikan bukti transfer secara aman dengan pemeriksaan kepemilikan RBAC & Anti-Tajassus.
     */
    public function serveProof(string $id): void
    {
        Security::requireAuth();

        $donationId = (int) $id;
        $donationModel = new Donation();
        $donation = $donationModel->findById($donationId);

        if (!$donation || empty($donation['proof_file'])) {
            http_response_code(404);
            exit('Berkas bukti pembayaran tidak ditemukan.');
        }

        $userId = Session::userId();
        $isOwner = ((int) $donation['user_id'] === $userId);
        $isAdmin = Security::isAdminRole();

        if (!$isOwner && !$isAdmin) {
            AuditLog::record(
                $userId,
                'IDOR_PROOF_ACCESS_BLOCKED',
                'payment_proofs',
                $donationId,
                'Percobaan akses bukti transfer milik donatur lain ditolak.'
            );
            http_response_code(403);
            exit('Akses ditolak: Anda tidak berwenang melihat bukti pembayaran ini.');
        }

        $safeFileName = basename((string) $donation['proof_file']);
        $fullPath = UPLOAD_PATH . '/proofs/' . $safeFileName;

        if (!is_file($fullPath)) {
            http_response_code(404);
            exit('Berkas tidak ditemukan di penyimpanan.');
        }

        $mime = $donation['original_mime'] ?: 'application/octet-stream';
        if ($mime === 'image/svg+xml') {
            header('Content-Security-Policy: default-src \'none\'; style-src \'unsafe-inline\'');
        }
        header('Content-Type: ' . $mime);
        header('X-Content-Type-Options: nosniff');
        header('Content-Disposition: inline; filename="' . $safeFileName . '"');
        header('Content-Length: ' . filesize($fullPath));
        readfile($fullPath);
        exit;
    }
}
