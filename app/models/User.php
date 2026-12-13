<?php
declare(strict_types=1);

class User
{
    private PDO $db;

    public function __construct()
    {
        $this->db = Database::getConnection();
    }

    public function findByEmail(string $email): ?array
    {
        $stmt = $this->db->prepare(
            'SELECT id, name, email, password, phone, role, is_anon_default, is_anonymized, deleted_at, created_at
             FROM users
             WHERE email = :email
             LIMIT 1'
        );
        $stmt->execute(['email' => strtolower(trim($email))]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public function findById(int $id): ?array
    {
        $stmt = $this->db->prepare(
            'SELECT id, name, email, phone, role, is_anon_default, is_anonymized, deleted_at, created_at, updated_at
             FROM users
             WHERE id = :id
             LIMIT 1'
        );
        $stmt->execute(['id' => $id]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public function verifyPasswordById(int $id, string $plainPassword): bool
    {
        $stmt = $this->db->prepare('SELECT password FROM users WHERE id = :id LIMIT 1');
        $stmt->execute(['id' => $id]);
        $hash = $stmt->fetchColumn();
        if (!is_string($hash) || $hash === '') {
            return false;
        }
        return password_verify($plainPassword, $hash);
    }

    public function createDonor(string $name, string $email, string $plainPassword, ?string $phone = null): int
    {
        $stmt = $this->db->prepare(
            'INSERT INTO users (name, email, password, phone, role, is_anon_default)
             VALUES (:name, :email, :password, :phone, :role, 0)'
        );
        $stmt->execute([
            'name'     => trim($name),
            'email'    => strtolower(trim($email)),
            'password' => password_hash($plainPassword, PASSWORD_BCRYPT),
            'phone'    => $phone !== null && trim($phone) !== '' ? trim($phone) : null,
            'role'     => 'donor',
        ]);
        return (int) $this->db->lastInsertId();
    }

    public function updateProfile(int $id, string $name, ?string $phone, int $isAnonDefault): bool
    {
        $stmt = $this->db->prepare(
            'UPDATE users
             SET name = :name, phone = :phone, is_anon_default = :is_anon_default
             WHERE id = :id AND deleted_at IS NULL'
        );
        return $stmt->execute([
            'id'              => $id,
            'name'            => trim($name),
            'phone'           => $phone !== null && trim($phone) !== '' ? trim($phone) : null,
            'is_anon_default' => $isAnonDefault ? 1 : 0,
        ]);
    }

    public function updatePassword(int $id, string $newPlainPassword): bool
    {
        $stmt = $this->db->prepare(
            'UPDATE users SET password = :password WHERE id = :id AND deleted_at IS NULL'
        );
        return $stmt->execute([
            'id'       => $id,
            'password' => password_hash($newPlainPassword, PASSWORD_BCRYPT),
        ]);
    }

    /**
     * Anonimisasi data pribadi (Right to Erasure) tanpa menghapus catatan nominal kas masjid.
     */
    public function anonymizeAccount(int $id): bool
    {
        $randomLockPassword = password_hash(bin2hex(random_bytes(32)), PASSWORD_BCRYPT);
        $stmt = $this->db->prepare(
            'UPDATE users
             SET name = :anon_name,
                 email = :anon_email,
                 phone = NULL,
                 password = :locked_password,
                 is_anon_default = 1,
                 is_anonymized = 1,
                 deleted_at = NOW()
             WHERE id = :id'
        );
        return $stmt->execute([
            'id'              => $id,
            'anon_name'       => 'Donatur Teranonimisasi #' . $id,
            'anon_email'      => 'anonymized_' . $id . '_' . bin2hex(random_bytes(4)) . '@deleted.local',
            'locked_password' => $randomLockPassword,
        ]);
    }

    public function countActiveDonors(): int
    {
        $stmt = $this->db->query(
            "SELECT COUNT(*) FROM users WHERE role = 'donor' AND deleted_at IS NULL"
        );
        return (int) $stmt->fetchColumn();
    }

    public function exportPersonalData(int $userId): ?array
    {
        $user = $this->findById($userId);
        if (!$user) {
            return null;
        }

        $donStmt = $this->db->prepare(
            'SELECT d.reference_code, p.title AS program_title, d.amount, d.payment_method,
                    d.is_anonymous, d.status, d.rejection_reason, d.created_at
             FROM donations d
             INNER JOIN donation_programs p ON p.id = d.program_id
             WHERE d.user_id = :uid
             ORDER BY d.created_at DESC'
        );
        $donStmt->execute(['uid' => $userId]);

        $prStmt = $this->db->prepare(
            'SELECT request_type, reason, status, admin_note, created_at, processed_at
             FROM privacy_requests
             WHERE user_id = :uid
             ORDER BY created_at DESC'
        );
        $prStmt->execute(['uid' => $userId]);

        return [
            'exported_at'      => date('c'),
            'application'      => 'AmanahFund - Masjid Al-Amanah',
            'privacy_notice'   => 'Salinan data pribadi ini diekspor sesuai hak akses pengguna berdasarkan prinsip Digital Amanah.',
            'profile'          => [
                'id'              => (int) $user['id'],
                'name'            => $user['name'],
                'email'           => $user['email'],
                'phone'           => $user['phone'],
                'role'            => $user['role'],
                'is_anon_default' => (bool) $user['is_anon_default'],
                'created_at'      => $user['created_at'],
            ],
            'donations'        => $donStmt->fetchAll(),
            'privacy_requests' => $prStmt->fetchAll(),
        ];
    }
}
