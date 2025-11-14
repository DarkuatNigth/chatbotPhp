<?php
// api/chat/feed.php
// Devuelve todos los mensajes de un chat específico.

session_start();
header('Content-Type: application/json');

require_once __DIR__ . '/../../models/Message.php';
require_once __DIR__ . '/../../models/Chat.php';

$chatId = isset($_GET['chat_id']) ? (int)$_GET['chat_id'] : 0;

if ($chatId <= 0) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'chat_id es obligatorio']);
    exit;
}

$chatModel = new Chat();
$chat      = $chatModel->findById($chatId);

if (!$chat) {
    http_response_code(404);
    echo json_encode(['success' => false, 'message' => 'Chat no encontrado']);
    exit;
}

$msgModel = new Message();
$messages = $msgModel->getMessagesByChatId($chatId);

echo json_encode([
    'success' => true,
    'chat_id' => $chatId,
    'messages' => $messages
]);
