<?php
// models/Message.php
// Modelo para gestionar los mensajes del chat.

require_once __DIR__ . '/../db/BaseModel.php';

class Message extends BaseModel
{
    // Crea un mensaje (cliente, responsable o bot)
    public function createMessage(
        int $chatId,
        string $remitente,
        string $texto,
        ?string $idemKey = null
    ): int {
        $stmt = $this->db->prepare("
            INSERT INTO mensajes (chat_id, remitente, texto, idem_key, leido, created_at)
            VALUES (?, ?, ?, ?, 0, NOW())
        ");
        $stmt->execute([$chatId, $remitente, $texto, $idemKey]);
        return (int)$this->db->lastInsertId();
    }

    // Buscar mensaje por idem_key y remitente (para idempotencia)
    public function findByIdemKey(string $idemKey, string $remitente): ?array
    {
        $stmt = $this->db->prepare("
            SELECT * FROM mensajes 
            WHERE idem_key = ? AND remitente = ?
            ORDER BY created_at DESC
            LIMIT 1
        ");
        $stmt->execute([$idemKey, $remitente]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    // Obtener todos los mensajes de un chat
    public function getMessagesByChatId(int $chatId): array
    {
        $stmt = $this->db->prepare("
            SELECT * FROM mensajes 
            WHERE chat_id = ?
            ORDER BY created_at ASC
        ");
        $stmt->execute([$chatId]);
        return $stmt->fetchAll();
    }

    // Marcar como leídos los mensajes dirigidos a un rol (simple)
    public function markAsReadForRole(int $chatId, string $role): void
    {
        // Si el rol es 'cliente', marcamos como leídos los mensajes de responsable o bot
        // Si el rol es 'responsable', marcamos como leídos los mensajes de cliente
        if ($role === 'cliente') {
            $stmt = $this->db->prepare("
                UPDATE mensajes 
                SET leido = 1 
                WHERE chat_id = ? AND remitente IN ('responsable', 'bot')
            ");
        } else {
            $stmt = $this->db->prepare("
                UPDATE mensajes 
                SET leido = 1 
                WHERE chat_id = ? AND remitente = 'cliente'
            ");
        }
        $stmt->execute([$chatId]);
    }
        /**
     * Verifica si el cliente está haciendo spam:
     * - mismo texto
     * - en la misma ventana de tiempo (X segundos)
     * Devuelve true si se considera spam.
     */
    public function isSpamClientMessage(int $chatId, string $texto, int $windowSeconds = 30, int $maxRepeat = 3): bool
    {
        $sql = "
            SELECT COUNT(*) AS cnt
            FROM mensajes
            WHERE chat_id = ?
              AND remitente = 'cliente'
              AND texto = ?
              AND created_at >= (NOW() - INTERVAL ? SECOND)
        ";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([$chatId, $texto, $windowSeconds]);
        $row = $stmt->fetch();

        $count = (int)($row['cnt'] ?? 0);
        return $count >= $maxRepeat;
    }

}
