<?php
// api/chat/read.php
// Marca mensajes como leídos para el rol actual en un chat.

session_start();
header('Content-Type: application/json');

require_once __DIR__ . '/../../models/Message.php';

$input  = json_decode(file_get_contents('php://input'), true);
$chatId = (int)($input['chat_id'] ?? 0);
$role   = $input['role'] ?? 'cliente'; // 'cliente' o 'responsable'

if ($chatId <= 0) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'chat_id es obligatorio']);
    exit;
}

if (!in_array($role, ['cliente', 'responsable'], true)) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'role inválido']);
    exit;
}

$msgModel = new Message();
$msgModel->markAsReadForRole($chatId, $role);

echo json_encode(['success' => true]);
