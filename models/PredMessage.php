<?php
// models/PredMessage.php
// Mensajes predefinidos que usará el bot.

require_once __DIR__ . '/../db/BaseModel.php';

class PredMessage extends BaseModel
{
    // Devuelve un mensaje predefinido aleatorio
    public function getRandom(): ?array
    {
        $stmt = $this->db->query("
            SELECT * FROM mensajes_pred 
            WHERE activo = 1 
            ORDER BY RAND() 
            LIMIT 1
        ");
        $row = $stmt->fetch();
        return $row ?: null;
    }

    // Podrías tener distintos códigos, por ejemplo "saludo"
    public function getByCode(string $codigo): ?array
    {
        $stmt = $this->db->prepare("
            SELECT * FROM mensajes_pred 
            WHERE activo = 1 AND codigo = ?
            ORDER BY RAND()
            LIMIT 1
        ");
        $stmt->execute([$codigo]);
        $row = $stmt->fetch();
        return $row ?: null;
    }
}
