<?php
declare(strict_types=1);

class Donation
{
    private PDO $db;

    public function __construct()
    {
        $this->db = Database::getConnection();
    }

    public function createWithProof(array $donationData, array $proofData): int
    {
        $this->db->beginTransaction();
        try {
            $refCode = 'AF-' . date('Ymd') . '-' . strtoupper(bin2hex(random_bytes(3)));
            $stmt = $this->db->prepare(
                'INSERT INTO donations (reference_code, user_id, program_id, amount, payment_method, is_anonymous, encrypted_note, status)
                 VALUES (:reference_code, :user_id, :program_id, :amount, :payment_method, :is_anonymous, :encrypted_note, \'pending\')'
            );
            $stmt->execute([
                'reference_code' => $refCode,
                'user_id'        => (int) $donationData['user_id'],
                'program_id'     => (int) $donationData['program_id'],
                'amount'         => (float) $donationData['amount'],
                'payment_method' => $donationData['payment_method'],
                'is_anonymous'   => !empty($donationData['is_anonymous']) ? 1 : 0,
                'encrypted_note' => $donationData['encrypted_note'] ?: null,
            ]);

            $donationId = (int) $this->db->lastInsertId();

            $proofStmt = $this->db->prepare(
                'INSERT INTO payment_proofs (donation_id, file_path, original_mime, file_size)
                 VALUES (:donation_id, :file_path, :original_mime, :file_size)'
            );
            $proofStmt->execute([
                'donation_id'   => $donationId,
                'file_path'     => $proofData['filename'],
                'original_mime' => $proofData['mime'],
                'file_size'     => (int) $proofData['size'],
            ]);

            $this->db->commit();
            return $donationId;
        } catch (Throwable $e) {
            $this->db->rollBack();
            throw $e;
        }
    }

    public function getByUser(int $userId): array
    {
        $stmt = $this->db->prepare(
            'SELECT d.*, p.title AS program_title, pp.id AS proof_id, pp.file_path AS proof_file, pp.verified_at
             FROM donations d
             INNER JOIN donation_programs p ON p.id = d.program_id
             LEFT JOIN payment_proofs pp ON pp.donation_id = d.id
             WHERE d.user_id = :uid
             ORDER BY d.created_at DESC'
        );
        $stmt->execute(['uid' => $userId]);
        return $stmt->fetchAll();
    }

    /**
     * Anti-Tajassus (IDOR protection): Hanya kembalikan transaksi jika milik user aktif.
     */
    public function findOwnedByUser(int $donationId, int $userId): ?array
    {
        $stmt = $this->db->prepare(
            'SELECT d.*, p.title AS program_title, pp.id AS proof_id, pp.file_path AS proof_file,
                    pp.original_mime, pp.verified_at
             FROM donations d
             INNER JOIN donation_programs p ON p.id = d.program_id
             LEFT JOIN payment_proofs pp ON pp.donation_id = d.id
             WHERE d.id = :id AND d.user_id = :uid
             LIMIT 1'
        );
        $stmt->execute(['id' => $donationId, 'uid' => $userId]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public function findById(int $donationId): ?array
    {
        $stmt = $this->db->prepare(
            'SELECT d.*, p.title AS program_title, u.name AS donor_name, u.email AS donor_email,
                    pp.id AS proof_id, pp.file_path AS proof_file, pp.original_mime, pp.verified_at,
                    v.name AS verifier_name
             FROM donations d
             INNER JOIN donation_programs p ON p.id = d.program_id
             INNER JOIN users u ON u.id = d.user_id
             LEFT JOIN payment_proofs pp ON pp.donation_id = d.id
             LEFT JOIN users v ON v.id = pp.verified_by
             WHERE d.id = :id
             LIMIT 1'
        );
        $stmt->execute(['id' => $donationId]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public function getAllForAdmin(?string $statusFilter = null, int $limit = 100): array
    {
        $sql = 'SELECT d.*, p.title AS program_title, u.name AS donor_name, u.email AS donor_email,
                       pp.id AS proof_id, pp.file_path AS proof_file, pp.original_mime, pp.verified_at
                FROM donations d
                INNER JOIN donation_programs p ON p.id = d.program_id
                INNER JOIN users u ON u.id = d.user_id
                LEFT JOIN payment_proofs pp ON pp.donation_id = d.id';

        $params = [];
        if ($statusFilter && in_array($statusFilter, ['pending', 'verified', 'rejected'], true)) {
            $sql .= ' WHERE d.status = :status';
            $params['status'] = $statusFilter;
        }
        $sql .= ' ORDER BY FIELD(d.status, \'pending\', \'verified\', \'rejected\'), d.created_at DESC LIMIT ' . (int) $limit;

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    public function verify(int $donationId, int $adminId): bool
    {
        $this->db->beginTransaction();
        try {
            $stmt = $this->db->prepare('SELECT program_id, status FROM donations WHERE id = :id FOR UPDATE');
            $stmt->execute(['id' => $donationId]);
            $donation = $stmt->fetch();
            if (!$donation) {
                $this->db->rollBack();
                return false;
            }

            $upd = $this->db->prepare(
                "UPDATE donations SET status = 'verified', rejection_reason = NULL WHERE id = :id"
            );
            $upd->execute(['id' => $donationId]);

            $updProof = $this->db->prepare(
                'UPDATE payment_proofs SET verified_by = :admin_id, verified_at = NOW() WHERE donation_id = :id'
            );
            $updProof->execute(['admin_id' => $adminId, 'id' => $donationId]);

            $programModel = new Program();
            $programModel->recalculateCollectedAmount((int) $donation['program_id']);

            $this->db->commit();
            return true;
        } catch (Throwable $e) {
            $this->db->rollBack();
            throw $e;
        }
    }

    public function reject(int $donationId, int $adminId, string $reason): bool
    {
        $this->db->beginTransaction();
        try {
            $stmt = $this->db->prepare('SELECT program_id FROM donations WHERE id = :id FOR UPDATE');
            $stmt->execute(['id' => $donationId]);
            $donation = $stmt->fetch();
            if (!$donation) {
                $this->db->rollBack();
                return false;
            }

            $upd = $this->db->prepare(
                "UPDATE donations SET status = 'rejected', rejection_reason = :reason WHERE id = :id"
            );
            $upd->execute(['id' => $donationId, 'reason' => trim($reason)]);

            $updProof = $this->db->prepare(
                'UPDATE payment_proofs SET verified_by = :admin_id, verified_at = NOW() WHERE donation_id = :id'
            );
            $updProof->execute(['admin_id' => $adminId, 'id' => $donationId]);

            $programModel = new Program();
            $programModel->recalculateCollectedAmount((int) $donation['program_id']);

            $this->db->commit();
            return true;
        } catch (Throwable $e) {
            $this->db->rollBack();
            throw $e;
        }
    }

    public function getDonorSummary(int $userId): array
    {
        $stmt = $this->db->prepare(
            "SELECT
                COUNT(*) AS total_transactions,
                COALESCE(SUM(CASE WHEN status = 'verified' THEN amount ELSE 0 END), 0) AS total_verified_amount,
                SUM(CASE WHEN status = 'verified' THEN 1 ELSE 0 END) AS verified_count,
                SUM(CASE WHEN status = 'pending' THEN 1 ELSE 0 END) AS pending_count,
                SUM(CASE WHEN status = 'rejected' THEN 1 ELSE 0 END) AS rejected_count
             FROM donations
             WHERE user_id = :uid"
        );
        $stmt->execute(['uid' => $userId]);
        $row = $stmt->fetch();
        return $row ?: [
            'total_transactions'    => 0,
            'total_verified_amount' => 0,
            'verified_count'        => 0,
            'pending_count'         => 0,
            'rejected_count'        => 0,
        ];
    }

    public function getFinancialStats(): array
    {
        $verified = (float) $this->db->query(
            "SELECT COALESCE(SUM(amount), 0) FROM donations WHERE status = 'verified'"
        )->fetchColumn();

        $pendingCount = (int) $this->db->query(
            "SELECT COUNT(*) FROM donations WHERE status = 'pending'"
        )->fetchColumn();

        $verifiedCount = (int) $this->db->query(
            "SELECT COUNT(*) FROM donations WHERE status = 'verified'"
        )->fetchColumn();

        $distributed = (float) $this->db->query(
            'SELECT COALESCE(SUM(amount), 0) FROM fund_distributions'
        )->fetchColumn();

        $saldo = $verified - $distributed;

        return [
            'total_verified'    => $verified,
            'total_distributed' => $distributed,
            'saldo'             => $saldo,
            'pending_count'     => $pendingCount,
            'verified_count'    => $verifiedCount,
        ];
    }

    public function getMonthlyTrend(int $months = 6): array
    {
        $stmt = $this->db->prepare(
            "SELECT DATE_FORMAT(created_at, '%Y-%m') AS month_key,
                    COALESCE(SUM(CASE WHEN status = 'verified' THEN amount ELSE 0 END), 0) AS total_in
             FROM donations
             WHERE created_at >= DATE_SUB(CURDATE(), INTERVAL :months MONTH)
             GROUP BY month_key
             ORDER BY month_key ASC"
        );
        $stmt->execute(['months' => $months]);
        return $stmt->fetchAll();
    }

    public function getProgramTransparencyBreakdown(): array
    {
        return $this->db->query(
            "SELECT p.id, p.title, p.category, p.status, p.target_amount,
                    COALESCE((SELECT SUM(d.amount) FROM donations d WHERE d.program_id = p.id AND d.status = 'verified'), 0) AS total_in,
                    COALESCE((SELECT COUNT(*) FROM donations d WHERE d.program_id = p.id AND d.status = 'verified'), 0) AS donation_count,
                    COALESCE((SELECT SUM(fd.amount) FROM fund_distributions fd WHERE fd.program_id = p.id), 0) AS total_out
             FROM donation_programs p
             ORDER BY total_in DESC, p.id ASC"
        )->fetchAll();
    }
}
