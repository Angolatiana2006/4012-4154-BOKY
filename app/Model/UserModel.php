<?php
declare(strict_types=1);

namespace App\Model;

use flight\database\SimplePdo;

class UserModel
{
    private SimplePdo $db;

    public function __construct(SimplePdo $db)
    {
        $this->db = $db;
    }

    public function getUserById(int $id, string $type)
    {
        $table = ($type === 'personnel') ? 'users' : 'clients';
        return $this->db->fetchRow("SELECT * FROM $table WHERE id = ?", [$id]);
    }

    public function findByEmail(string $email, string $type, ?int $excludeId = null)
    {
        $table = ($type === 'personnel') ? 'users' : 'clients';
        $sql = "SELECT id FROM $table WHERE email = ?";
        $params = [$email];
        
        if ($excludeId !== null) {
            $sql .= " AND id != ?";
            $params[] = $excludeId;
        }
        
        return $this->db->fetchRow($sql, $params);
    }

    public function updateUser(int $id, string $type, array $data): void
    {
        $table = ($type === 'personnel') ? 'users' : 'clients';
        
        if (!empty($data['password'])) {
            $this->db->runQuery(
                "UPDATE $table SET nom = ?, email = ?, password = ? WHERE id = ?",
                [$data['nom'], $data['email'], $data['password'], $id]
            );
        } else {
            $this->db->runQuery(
                "UPDATE $table SET nom = ?, email = ? WHERE id = ?",
                [$data['nom'], $data['email'], $id]
            );
        }
    }
}