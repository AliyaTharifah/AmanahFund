<?php
declare(strict_types=1);

class AuditLog
{
    public static function record(
        ?int $userId,
        string $action,
        ?string $targetTable = null,
        ?int $targetId = null,
        string $description = ''
    ): void {
        try {
            $db = Database::getConnection();
            $stmt = $db->prepare(
                'INSERT INTO audit_logs (user_id, action, target_table, target_id, description, ip_address)
                 VALUES (:user_id, :action, :target_table, :target_id, :description, :ip_address)'
            );
            $stmt->execute([
                'user_id'      => $userId,
                'action'       => substr(strtoupper(trim($action)), 0, 100),
                'target_table' => $targetTable ? substr($targetTable, 0, 64) : null,
                'target_id'    => $targetId,
                'description'  => $description,
                'ip_address'   => Security::clientIp(),
            ]);
        } catch (Throwable $e) {
            // Jangan gagalkan alur utama jika pencatatan log mengalami gangguan sementara
        }
    }

    public static function getRecent(int $limit = 100, ?string $actionFilter = null): array
    {
        $db = Database::getConnection();
        $sql = 'SELECT a.*, u.name AS actor_name, u.role AS actor_role
                FROM audit_logs a
                LEFT JOIN users u ON u.id = a.user_id';
        $params = [];
        if ($actionFilter !== null && trim($actionFilter) !== '') {
            $sql .= ' WHERE a.action = :action';
            $params['action'] = trim($actionFilter);
        }
        $sql .= ' ORDER BY a.created_at DESC, a.id DESC LIMIT ' . (int) $limit;

        $stmt = $db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    public static function getDistinctActions(): array
    {
        $db = Database::getConnection();
        return $db->query('SELECT DISTINCT action FROM audit_logs ORDER BY action ASC')->fetchAll(PDO::FETCH_COLUMN);
    }
}
