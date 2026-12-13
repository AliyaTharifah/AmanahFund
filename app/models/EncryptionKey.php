<?php
declare(strict_types=1);

class EncryptionKey
{
    private PDO $db;

    public function __construct()
    {
        $this->db = Database::getConnection();
    }

    public function getActivePublicKey(): ?array
    {
        $stmt = $this->db->query(
            'SELECT ek.*, u.name AS admin_name
             FROM encryption_public_keys ek
             INNER JOIN users u ON u.id = ek.admin_user_id
             WHERE ek.is_active = 1
             ORDER BY ek.id DESC
             LIMIT 1'
        );
        $row = $stmt->fetch();
        return $row ?: null;
    }

    /**
     * Hanya menyimpan Public Key (RSA-OAEP JWK). Private Key TIDAK PERNAH dikirim atau disimpan di server.
     */
    public function publishNewPublicKey(int $adminUserId, string $label, string $publicKeyJwkJson, string $fingerprint): int
    {
        $this->db->beginTransaction();
        try {
            $this->db->exec('UPDATE encryption_public_keys SET is_active = 0 WHERE is_active = 1');

            $stmt = $this->db->prepare(
                'INSERT INTO encryption_public_keys (admin_user_id, key_label, public_key_jwk, fingerprint, is_active)
                 VALUES (:admin_user_id, :key_label, :public_key_jwk, :fingerprint, 1)'
            );
            $stmt->execute([
                'admin_user_id'  => $adminUserId,
                'key_label'      => trim($label),
                'public_key_jwk' => $publicKeyJwkJson,
                'fingerprint'    => substr(trim($fingerprint), 0, 64),
            ]);
            $id = (int) $this->db->lastInsertId();
            $this->db->commit();
            return $id;
        } catch (Throwable $e) {
            $this->db->rollBack();
            throw $e;
        }
    }
}
