<?php
// api/auth/login.php
// Login para responsables y admin.

session_start();
header('Content-Type: application/json');

require_once __DIR__ . '/../../models/User.php';
require_once __DIR__ . '/../../models/AuditLog.php';

$input = json_decode(file_get_contents('php://input'), true);

$email    = trim($input['email'] ?? '');
$password = $input['password'] ?? '';

if ($email === '' || $password === '') {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Email y contraseña son obligatorios']);
    exit;
}

$userModel  = new User();
$auditModel = new AuditLog();

$user = $userModel->findByEmailWithPassword($email);

if (!$user || !password_verify($password, $user['password_hash'])) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Credenciales inválidas']);
    exit;
}

// Guardamos datos básicos en sesión
$_SESSION['user_id'] = $user['id'];
$_SESSION['rol']     = $user['rol'];

$auditModel->log(null, (int)$user['id'], 'login', "Login de {$user['rol']}");

echo json_encode([
    'success' => true,
    'user' => [
        'id'     => $user['id'],
        'nombre' => $user['nombre'],
        'rol'    => $user['rol']
    ]
]);
