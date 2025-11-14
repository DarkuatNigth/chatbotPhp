<?php
// models/User.php
// Modelo de usuarios: clientes, responsables, admin.

require_once __DIR__ . '/../db/BaseModel.php';

class User extends BaseModel
{
    public function findById(int $id): ?array
    {
        $stmt = $this->db->prepare("SELECT * FROM users WHERE id = ?");
        $stmt->execute([$id]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public function findByEmail(string $email): ?array
    {
        $stmt = $this->db->prepare("SELECT * FROM users WHERE email = ?");
        $stmt->execute([$email]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    // Crea cliente si no existe, y devuelve el ID
    public function createClientIfNotExists(string $nombre, string $email): int
    {
        $user = $this->findByEmail($email);
        if ($user) {
            return (int)$user['id'];
        }

        $stmt = $this->db->prepare(
            "INSERT INTO users (nombre, email, rol, created_at) VALUES (?, ?, 'cliente', NOW())"
        );
        $stmt->execute([$nombre, $email]);
        return (int)$this->db->lastInsertId();
    }

    // Para login de responsable / admin
    public function findByEmailWithPassword(string $email): ?array
    {
        $stmt = $this->db->prepare("SELECT * FROM users WHERE email = ? AND password_hash IS NOT NULL");
        $stmt->execute([$email]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    // Devuelve responsables con su número de chats abiertos (para asignar el menos cargado)
    public function getResponsablesWithOpenChats(): array
    {
        $sql = "
            SELECT u.id, u.nombre, COUNT(c.id) AS abiertos
            FROM users u
            LEFT JOIN chats c ON c.responsable_id = u.id AND c.estado = 'abierto'
            WHERE u.rol = 'responsable'
            GROUP BY u.id, u.nombre
            ORDER BY abiertos ASC, u.id ASC
        ";
        $stmt = $this->db->query($sql);
        return $stmt->fetchAll();
    }
}
