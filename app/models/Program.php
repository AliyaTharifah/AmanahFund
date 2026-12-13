<?php
declare(strict_types=1);

class Program
{
    private PDO $db;

    public function __construct()
    {
        $this->db = Database::getConnection();
    }

    public function getAll(bool $onlyActive = false): array
    {
        $sql = 'SELECT p.*,
                       (SELECT COUNT(*) FROM donations d WHERE d.program_id = p.id AND d.status = \'verified\') AS verified_donor_count
                FROM donation_programs p';
        if ($onlyActive) {
            $sql .= " WHERE p.status = 'active'";
        }
        $sql .= " ORDER BY FIELD(p.status, 'active', 'completed', 'inactive'), p.created_at DESC";
        return $this->db->query($sql)->fetchAll();
    }

    public function getPublicList(): array
    {
        $sql = "SELECT p.*,
                       (SELECT COUNT(*) FROM donations d WHERE d.program_id = p.id AND d.status = 'verified') AS verified_donor_count
                FROM donation_programs p
                WHERE p.status IN ('active', 'completed')
                ORDER BY FIELD(p.status, 'active', 'completed'), p.created_at DESC";
        return $this->db->query($sql)->fetchAll();
    }

    public function findById(int $id): ?array
    {
        $stmt = $this->db->prepare(
            "SELECT p.*,
                    (SELECT COUNT(*) FROM donations d WHERE d.program_id = p.id AND d.status = 'verified') AS verified_donor_count
             FROM donation_programs p
             WHERE p.id = :id
             LIMIT 1"
        );
        $stmt->execute(['id' => $id]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public function countActive(): int
    {
        return (int) $this->db->query("SELECT COUNT(*) FROM donation_programs WHERE status = 'active'")->fetchColumn();
    }

    public function create(array $data): int
    {
        $slug = $this->generateUniqueSlug($data['title']);
        $stmt = $this->db->prepare(
            'INSERT INTO donation_programs (title, slug, category, description, image_path, target_amount, collected_amount, status, created_by)
             VALUES (:title, :slug, :category, :description, :image_path, :target_amount, 0.00, :status, :created_by)'
        );
        $stmt->execute([
            'title'         => trim($data['title']),
            'slug'          => $slug,
            'category'      => trim($data['category']),
            'description'   => trim($data['description']),
            'image_path'    => $data['image_path'] ?: 'assets/images/program-renovasi.svg',
            'target_amount' => (float) $data['target_amount'],
            'status'        => $data['status'],
            'created_by'    => $data['created_by'],
        ]);
        return (int) $this->db->lastInsertId();
    }

    public function update(int $id, array $data): bool
    {
        $stmt = $this->db->prepare(
            'UPDATE donation_programs
             SET title = :title,
                 category = :category,
                 description = :description,
                 image_path = :image_path,
                 target_amount = :target_amount,
                 status = :status
             WHERE id = :id'
        );
        return $stmt->execute([
            'id'            => $id,
            'title'         => trim($data['title']),
            'category'      => trim($data['category']),
            'description'   => trim($data['description']),
            'image_path'    => $data['image_path'],
            'target_amount' => (float) $data['target_amount'],
            'status'        => $data['status'],
        ]);
    }

    public function deleteOrDeactivate(int $id): string
    {
        $check = $this->db->prepare('SELECT COUNT(*) FROM donations WHERE program_id = :id');
        $check->execute(['id' => $id]);
        $hasDonations = (int) $check->fetchColumn() > 0;

        $checkDist = $this->db->prepare('SELECT COUNT(*) FROM fund_distributions WHERE program_id = :id');
        $checkDist->execute(['id' => $id]);
        $hasDist = (int) $checkDist->fetchColumn() > 0;

        if ($hasDonations || $hasDist) {
            $stmt = $this->db->prepare("UPDATE donation_programs SET status = 'inactive' WHERE id = :id");
            $stmt->execute(['id' => $id]);
            return 'deactivated';
        }

        $stmt = $this->db->prepare('DELETE FROM donation_programs WHERE id = :id');
        $stmt->execute(['id' => $id]);
        return 'deleted';
    }

    public function recalculateCollectedAmount(int $programId): void
    {
        $stmt = $this->db->prepare(
            "UPDATE donation_programs p
             SET p.collected_amount = (
                 SELECT COALESCE(SUM(d.amount), 0)
                 FROM donations d
                 WHERE d.program_id = :pid AND d.status = 'verified'
             )
             WHERE p.id = :pid2"
        );
        $stmt->execute(['pid' => $programId, 'pid2' => $programId]);
    }

    private function generateUniqueSlug(string $title): string
    {
        $base = strtolower(trim(preg_replace('/[^a-zA-Z0-9]+/', '-', $title), '-'));
        if ($base === '') {
            $base = 'program-donasi';
        }
        return $base . '-' . bin2hex(random_bytes(3));
    }
}
