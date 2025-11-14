<?php
// models/AuditLog.php
// Auditoría básica de acciones en el chat.

require_once __DIR__ . '/../db/BaseModel.php';

class AuditLog extends BaseModel
{
    public function log(?int $chatId, ?int $usuarioId, string $accion, string $detalle = ''): void
    {
        $stmt = $this->db->prepare("
            INSERT INTO auditoria (chat_id, usuario_id, accion, detalle, created_at)
            VALUES (?, ?, ?, ?, NOW())
        ");
        $stmt->execute([$chatId, $usuarioId, $accion, $detalle]);
    }
}
