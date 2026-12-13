<?php
declare(strict_types=1);

class PrivacyRequest
{
    private PDO $db;

    public function __construct()
    {
        $this->db = Database::getConnection();
    }

    public function create(int $userId, string $type, ?string $reason, string $status = 'pending', ?string $adminNote = null): int
    {
        $processedAt = $status === 'completed' ? date('Y-m-d H:i:s') : null;
        $stmt = $this->db->prepare(
            'INSERT INTO privacy_requests (user_id, request_type, reason, status, admin_note, processed_at)
             VALUES (:user_id, :request_type, :reason, :status, :admin_note, :processed_at)'
        );
        $stmt->execute([
            'user_id'      => $userId,
            'request_type' => $type,
            'reason'       => $reason ? trim($reason) : null,
            'status'       => $status,
            'admin_note'   => $adminNote,
            'processed_at' => $processedAt,
        ]);
        return (int) $this->db->lastInsertId();
    }

    public function hasPendingDeleteRequest(int $userId): bool
    {
        $stmt = $this->db->prepare(
            "SELECT COUNT(*) FROM privacy_requests WHERE user_id = :uid AND request_type = 'delete' AND status = 'pending'"
        );
        $stmt->execute(['uid' => $userId]);
        return (int) $stmt->fetchColumn() > 0;
    }

    public function getByUser(int $userId): array
    {
        $stmt = $this->db->prepare(
            'SELECT * FROM privacy_requests WHERE user_id = :uid ORDER BY created_at DESC'
        );
        $stmt->execute(['uid' => $userId]);
        return $stmt->fetchAll();
    }

    public function getAllForAdmin(): array
    {
        return $this->db->query(
            'SELECT pr.*, u.name AS user_name, u.email AS user_email, u.role AS user_role, u.is_anonymized,
                    p.name AS processor_name
             FROM privacy_requests pr
             INNER JOIN users u ON u.id = pr.user_id
             LEFT JOIN users p ON p.id = pr.processed_by
             ORDER BY FIELD(pr.status, \'pending\', \'approved\', \'completed\', \'rejected\'), pr.created_at DESC'
        )->fetchAll();
    }

    public function findById(int $id): ?array
    {
        $stmt = $this->db->prepare('SELECT * FROM privacy_requests WHERE id = :id LIMIT 1');
        $stmt->execute(['id' => $id]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public function processDelete(int $requestId, int $adminId, string $decision, ?string $adminNote = null): bool
    {
        $this->db->beginTransaction();
        try {
            $stmt = $this->db->prepare('SELECT * FROM privacy_requests WHERE id = :id FOR UPDATE');
            $stmt->execute(['id' => $requestId]);
            $req = $stmt->fetch();

            if (!$req || $req['request_type'] !== 'delete' || $req['status'] !== 'pending') {
                $this->db->rollBack();
                return false;
            }

            if ($decision === 'approve') {
                $userModel = new User();
                $userModel->anonymizeAccount((int) $req['user_id']);
                $newStatus = 'completed';
                $note = $adminNote ?: 'Akun dan data pribadi telah dianonimkan; catatan nominal donasi dipertahankan untuk integritas kas masjid.';
            } else {
                $newStatus = 'rejected';
                $note = $adminNote ?: 'Permintaan penghapusan ditolak oleh administrator.';
            }

            $upd = $this->db->prepare(
                'UPDATE privacy_requests
                 SET status = :status, admin_note = :note, processed_by = :admin_id, processed_at = NOW()
                 WHERE id = :id'
            );
            $upd->execute([
                'id'       => $requestId,
                'status'   => $newStatus,
                'note'     => $note,
                'admin_id' => $adminId,
            ]);

            $this->db->commit();
            return true;
        } catch (Throwable $e) {
            $this->db->rollBack();
            throw $e;
        }
    }
}
