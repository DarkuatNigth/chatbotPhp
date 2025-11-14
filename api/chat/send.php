<?php
// api/chat/send.php
// Primer mensaje del cliente o nuevos mensajes del cliente en un chat abierto.
// - Crea usuario cliente si no existe.
// - Crea chat si no existe.
// - Asigna responsable con menos chats abiertos (modelo Assignment).
// - Aplica idempotencia con idem_key.
// - Guarda mensaje del cliente y respuesta del bot.

session_start();
header('Content-Type: application/json');

require_once __DIR__ . '/../../models/User.php';
require_once __DIR__ . '/../../models/Chat.php';
require_once __DIR__ . '/../../models/Message.php';
require_once __DIR__ . '/../../models/PredMessage.php';
require_once __DIR__ . '/../../models/AuditLog.php';
require_once __DIR__ . '/../../models/Assignment.php';

// Leemos JSON de entrada
$input = json_decode(file_get_contents('php://input'), true);

// Datos que esperamos del cliente
$nombre   = trim($input['nombre']  ?? 'Cliente Anónimo');
$email    = trim($input['email']   ?? '');
$texto    = trim($input['message'] ?? '');
$idemKey  = $input['idem_key']     ?? null; // para idempotencia

if ($email === '' || $texto === '') {
    http_response_code(400);
    echo json_encode([
        'success' => false,
        'message' => 'Email y mensaje son obligatorios'
    ]);
    exit;
}

// Instanciamos modelos
$userModel      = new User();
$chatModel      = new Chat();
$msgModel       = new Message();
$predModel      = new PredMessage();
$auditModel     = new AuditLog();
$assignmentModel = new Assignment();

// 1. Crear/obtener cliente
$clienteId = $userModel->createClientIfNotExists($nombre, $email);

// Guardar el cliente en sesión (puede servir para siguientes peticiones)
$_SESSION['cliente_id'] = $clienteId;

// 2. Buscar chat abierto para el cliente
$chat = $chatModel->findOpenChatByClient($clienteId);

try {
    if (!$chat) {
        // 3.a No tiene chat abierto → creamos chat y asignamos responsable
        $chat   = $assignmentModel->createChatWithAssignment($clienteId);
        $chatId = (int)$chat['id'];

        $auditModel->log($chatId, $clienteId, 'crear_chat', 'Chat creado y responsable asignado.');
    } else {
        // 3.b Ya hay chat abierto → si no tiene responsable, lo asignamos ahora
        $chatId = (int)$chat['id'];

        if (empty($chat['responsable_id'])) {
            $chat = $assignmentModel->assignResponsibleToExistingChat($chatId);
            $auditModel->log($chatId, $clienteId, 'asignar_responsable',
                'Responsable asignado a chat existente.');
        }
    }
} catch (RuntimeException $ex) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => $ex->getMessage()
    ]);
    exit;
}

// Aseguramos tener el ID del chat y del responsable
$chatId        = (int)$chat['id'];
$responsableId = isset($chat['responsable_id']) ? (int)$chat['responsable_id'] : null;

// 4. Idempotencia: verificar si ya existe un mensaje del cliente con este idem_key
if ($idemKey !== null) {
    $existing = $msgModel->findByIdemKey($idemKey, 'cliente');
    if ($existing) {
        // Si ya existe, devolvemos el feed actual sin duplicar mensajes
        $messages = $msgModel->getMessagesByChatId($chatId);
        echo json_encode([
            'success'         => true,
            'chat_id'         => $chatId,
            'responsable_id'  => $responsableId,
            'messages'        => $messages
        ]);
        exit;
    }
}

// (Opcional) Antispam simple: evita muchos mensajes iguales en pocos segundos
$windowSeconds = 30;
$maxRepeat     = 3;
if (method_exists($msgModel, 'isSpamClientMessage')) {
    if ($msgModel->isSpamClientMessage($chatId, $texto, $windowSeconds, $maxRepeat)) {
        http_response_code(429); // Too Many Requests
        echo json_encode([
            'success' => false,
            'message' => 'Estás enviando demasiados mensajes iguales en poco tiempo.'
        ]);
        exit;
    }
}

// 5. Crear mensaje del cliente
$msgModel->createMessage($chatId, 'cliente', $texto, $idemKey);

// 6. Elegir mensaje del bot (usamos código 'saludo' si existe)
$pred = $predModel->getByCode('saludo');
if (!$pred) {
    // Si no hay un "saludo", tomamos uno aleatorio cualquiera
    $pred = $predModel->getRandom();
}

$textoBot = $pred ? $pred['texto'] : 'Gracias por escribirnos, en breve te atenderemos.';

// 7. Crear mensaje del bot
$msgModel->createMessage($chatId, 'bot', $textoBot);

// 8. Registrar en auditoría
$auditModel->log($chatId, $clienteId, 'mensaje_cliente', "Cliente envía: {$texto}");
$auditModel->log($chatId, null,      'mensaje_bot',     "Bot responde: {$textoBot}");

// 9. Devolver feed de mensajes del chat
$messages = $msgModel->getMessagesByChatId($chatId);

echo json_encode([
    'success'         => true,
    'chat_id'         => $chatId,
    'responsable_id'  => $responsableId,
    'messages'        => $messages
]);
