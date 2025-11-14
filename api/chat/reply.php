<?php
// api/chat/reply.php
// Respuesta del responsable a un chat.

session_start();
header('Content-Type: application/json');

require_once __DIR__ . '/../../models/Message.php';
require_once __DIR__ . '/../../models/Chat.php';
require_once __DIR__ . '/../../models/AuditLog.php';

if (!isset($_SESSION['user_id']) || ($_SESSION['rol'] ?? '') !== 'responsable') {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'No autorizado']);
    exit;
}

$input    = json_decode(file_get_contents('php://input'), true);
$chatId   = (int)($input['chat_id'] ?? 0);
$texto    = trim($input['message'] ?? '');
$idemKey  = $input['idem_key'] ?? null;

if ($chatId <= 0 || $texto === '') {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'chat_id y message son obligatorios']);
    exit;
}

$msgModel   = new Message();
$chatModel  = new Chat();
$auditModel = new AuditLog();

// Idempotencia para el responsable, si quieres:
if ($idemKey !== null) {
    $existing = $msgModel->findByIdemKey($idemKey, 'responsable');
    if ($existing) {
        echo json_encode(['success' => true, 'message' => 'Ya procesado previamente']);
        exit;
    }
}

// Verificamos que el chat exista
$chat = $chatModel->findById($chatId);
if (!$chat) {
    http_response_code(404);
    echo json_encode(['success' => false, 'message' => 'Chat no encontrado']);
    exit;
}

// Creamos el mensaje del responsable
$msgModel->createMessage($chatId, 'responsable', $texto, $idemKey);

$auditModel->log($chatId, (int)$_SESSION['user_id'], 'mensaje_responsable', "Responsable responde: {$texto}");

// Devolvemos el feed actualizado
$messages = $msgModel->getMessagesByChatId($chatId);

echo json_encode([
    'success'  => true,
    'chat_id'  => $chatId,
    'messages' => $messages
]);
