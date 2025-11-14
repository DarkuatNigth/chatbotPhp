<?php
// models/Chat.php
// Modelo para gestionar chats y asignaciones.

require_once __DIR__ . '/../db/BaseModel.php';
require_once __DIR__ . '/User.php';

class Chat extends BaseModel
{
    // Busca chat abierto de un cliente
    public function findOpenChatByClient(int $clienteId): ?array
    {
        $stmt = $this->db->prepare("
            SELECT * FROM chats 
            WHERE cliente_id = ? AND estado = 'abierto'
            ORDER BY created_at DESC
            LIMIT 1
        ");
        $stmt->execute([$clienteId]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    // Crea un nuevo chat con cliente y responsable asignado
    public function createChat(int $clienteId, int $responsableId): int
    {
        $stmt = $this->db->prepare("
            INSERT INTO chats (cliente_id, responsable_id, estado, created_at) 
            VALUES (?, ?, 'abierto', NOW())
        ");
        $stmt->execute([$clienteId, $responsableId]);
        return (int)$this->db->lastInsertId();
    }

    // Devuelve el responsable con menos chats abiertos
    public function getLessBusyResponsible(): ?array
    {
        $userModel = new User();
        $responsables = $userModel->getResponsablesWithOpenChats();

        if (empty($responsables)) {
            return null;
        }

        // Ya vienen ordenados por abiertos ASC
        return $responsables[0];
    }

    public function findById(int $chatId): ?array
    {
        $stmt = $this->db->prepare("SELECT * FROM chats WHERE id = ?");
        $stmt->execute([$chatId]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public function updateEstado(int $chatId, string $estado): void
    {
        $stmt = $this->db->prepare("UPDATE chats SET estado = ?, updated_at = NOW() WHERE id = ?");
        $stmt->execute([$estado, $chatId]);
    }

    // Para el radar del admin: lista de chats con info básica
    public function getRadarData(): array
    {
        $sql = "
            SELECT 
                c.id,
                c.estado,
                c.created_at,
                cli.nombre AS cliente,
                resp.nombre AS responsable,
                (
                    SELECT texto 
                    FROM mensajes m 
                    WHERE m.chat_id = c.id 
                    ORDER BY m.created_at DESC LIMIT 1
                ) AS ultimo_mensaje,
                (
                    SELECT remitente 
                    FROM mensajes m 
                    WHERE m.chat_id = c.id 
                    ORDER BY m.created_at DESC LIMIT 1
                ) AS ultimo_remitente
            FROM chats c
            JOIN users cli ON cli.id = c.cliente_id
            LEFT JOIN users resp ON resp.id = c.responsable_id
            ORDER BY c.created_at DESC
            LIMIT 50
        ";
        $stmt = $this->db->query($sql);
        return $stmt->fetchAll();
    }

        /**
     * Devuelve los chats abiertos asignados a un responsable.
     */
    public function getChatsByResponsable(int $responsableId): array
    {
        $sql = "
            SELECT 
                c.id,
                c.estado,
                c.created_at,
                cli.nombre AS cliente,
                (
                    SELECT texto 
                    FROM mensajes m 
                    WHERE m.chat_id = c.id 
                    ORDER BY m.created_at DESC LIMIT 1
                ) AS ultimo_mensaje,
                (
                    SELECT remitente 
                    FROM mensajes m 
                    WHERE m.chat_id = c.id 
                    ORDER BY m.created_at DESC LIMIT 1
                ) AS ultimo_remitente
            FROM chats c
            JOIN users cli ON cli.id = c.cliente_id
            WHERE c.responsable_id = ?
            ORDER BY c.created_at DESC
        ";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([$responsableId]);
        return $stmt->fetchAll();
    }

}
