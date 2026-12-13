<?php
declare(strict_types=1);

class FundDistribution
{
    private PDO $db;

    public function __construct()
    {
        $this->db = Database::getConnection();
    }

    public function getAll(int $limit = 100): array
    {
        $stmt = $this->db->prepare(
            'SELECT fd.*, p.title AS program_title, u.name AS creator_name
             FROM fund_distributions fd
             INNER JOIN donation_programs p ON p.id = fd.program_id
             LEFT JOIN users u ON u.id = fd.created_by
             ORDER BY fd.distributed_at DESC, fd.created_at DESC
             LIMIT ' . (int) $limit
        );
        $stmt->execute();
        return $stmt->fetchAll();
    }

    public function create(array $data): int
    {
        $stmt = $this->db->prepare(
            'INSERT INTO fund_distributions (program_id, activity_name, amount, description, recipient_info, proof_file, distributed_at, created_by)
             VALUES (:program_id, :activity_name, :amount, :description, :recipient_info, :proof_file, :distributed_at, :created_by)'
        );
        $stmt->execute([
            'program_id'     => (int) $data['program_id'],
            'activity_name'  => trim($data['activity_name']),
            'amount'         => (float) $data['amount'],
            'description'    => trim($data['description']),
            'recipient_info' => trim($data['recipient_info']),
            'proof_file'     => $data['proof_file'] ?: null,
            'distributed_at' => $data['distributed_at'],
            'created_by'     => (int) $data['created_by'],
        ]);
        return (int) $this->db->lastInsertId();
    }
}
