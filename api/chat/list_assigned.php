<?php
// api/chat/list_assigned.php
// Lista los chats asignados al responsable autenticado.

session_start();
header('Content-Type: application/json');

require_once __DIR__ . '/../../models/Chat.php';

if (!isset($_SESSION['user_id']) || ($_SESSION['rol'] ?? '') !== 'responsable') {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'No autorizado']);
    exit;
}

$responsableId = (int)$_SESSION['user_id'];

$chatModel = new Chat();
$chats     = $chatModel->getChatsByResponsable($responsableId);

echo json_encode([
    'success' => true,
    'chats'   => $chats
]);
