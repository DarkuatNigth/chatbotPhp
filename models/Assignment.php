<?php
// models/Assignment.php
// Responsable de asignar chats a responsables y registrar la asignación.

require_once __DIR__ . '/../db/BaseModel.php';

class Assignment extends BaseModel
{
    /**
     * Obtiene el responsable con MENOS chats abiertos.
     * Si no hay ningún usuario con rol 'responsable',
     * hace un fallback y devuelve cualquier usuario.
     */
    public function getLessBusyResponsible(): ?array
    {
        // 1) Intentamos con usuarios rol = 'responsable'
        $sql = "
            SELECT 
                u.id, 
                u.nombre, 
                COUNT(c.id) AS abiertos
            FROM users u
            LEFT JOIN chats c 
                ON c.responsable_id = u.id 
               AND c.estado = 'abierto'
            WHERE u.rol = 'responsable'
            GROUP BY u.id, u.nombre
            ORDER BY abiertos ASC, u.id ASC
            LIMIT 1
        ";

        $stmt = $this->db->query($sql);
        $row  = $stmt->fetch();

        if ($row) {
            return $row; // encontramos un responsable real
        }

        // 2) Fallback: si no hay responsables, tomamos cualquier usuario (ej. admin)
        $stmt = $this->db->query("
            SELECT id, nombre, rol 
            FROM users 
            ORDER BY id ASC 
            LIMIT 1
        ");
        $fallback = $stmt->fetch();

        return $fallback ?: null;
    }

    /**
     * Crea un chat nuevo para un cliente y le asigna un responsable.
     * - Inserta en tabla chats.
     * - Inserta en tabla asignaciones (histórico).
     * Devuelve la fila completa del chat.
     */
    public function createChatWithAssignment(int $clienteId): array
    {
        $responsable = $this->getLessBusyResponsible();
        if (!$responsable) {
            throw new RuntimeException(
                'No hay usuarios disponibles para asignar como responsable.'
            );
        }

        $responsableId = (int)$responsable['id'];

        // Crear el chat
        $stmt = $this->db->prepare("
            INSERT INTO chats (cliente_id, responsable_id, estado, created_at)
            VALUES (?, ?, 'abierto', NOW())
        ");
        $stmt->execute([$clienteId, $responsableId]);
        $chatId = (int)$this->db->lastInsertId();

        // Guardar histórico de asignación
        $this->createAssignmentRow($chatId, $responsableId);

        // Devolver información completa del chat
        $stmt = $this->db->prepare("
            SELECT 
                c.*,
                cli.nombre  AS nombre_cliente,
                resp.nombre AS nombre_responsable
            FROM chats c
            JOIN users cli  ON cli.id  = c.cliente_id
            LEFT JOIN users resp ON resp.id = c.responsable_id
            WHERE c.id = ?
            LIMIT 1
        ");
        $stmt->execute([$chatId]);
        $chat = $stmt->fetch();

        return $chat ?: [
            'id'             => $chatId,
            'cliente_id'     => $clienteId,
            'responsable_id' => $responsableId
        ];
    }

    /**
     * Asigna un responsable a un chat YA EXISTENTE que no lo tenga.
     * Devuelve el chat ya actualizado.
     */
    public function assignResponsibleToExistingChat(int $chatId): array
    {
        $responsable = $this->getLessBusyResponsible();
        if (!$responsable) {
            throw new RuntimeException(
                'No hay usuarios disponibles para asignar como responsable.'
            );
        }

        $responsableId = (int)$responsable['id'];

        // Actualizamos el chat
        $stmt = $this->db->prepare("
            UPDATE chats
               SET responsable_id = ?, updated_at = NOW()
             WHERE id = ?
        ");
        $stmt->execute([$responsableId, $chatId]);

        // Guardamos la asignación
        $this->createAssignmentRow($chatId, $responsableId);

        // Devolvemos el chat
        $stmt = $this->db->prepare("SELECT * FROM chats WHERE id = ? LIMIT 1");
        $stmt->execute([$chatId]);
        $chat = $stmt->fetch();

        return $chat ?: [
            'id'             => $chatId,
            'cliente_id'     => null,
            'responsable_id' => $responsableId
        ];
    }

    /**
     * Inserta una fila en la tabla asignaciones.
     * (Si no quieres histórico, puedes comentar las llamadas a este método.)
     */
    public function createAssignmentRow(int $chatId, int $responsableId): void
    {
        // Si no tienes la tabla asignaciones creada, comenta este bloque.
        $stmt = $this->db->prepare("
            INSERT INTO asignaciones (chat_id, responsable_id, estado, created_at)
            VALUES (?, ?, 'activo', NOW())
        ");
        $stmt->execute([$chatId, $responsableId]);
    }

    /**
     * Marca las asignaciones de un chat como terminadas.
     * Útil cuando cierres el chat.
     */
    public function closeAssignmentsForChat(int $chatId): void
    {
        $stmt = $this->db->prepare("
            UPDATE asignaciones
               SET estado = 'terminado', ended_at = NOW()
             WHERE chat_id = ? AND estado = 'activo'
        ");
        $stmt->execute([$chatId]);
    }
}
