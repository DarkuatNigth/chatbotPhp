CREATE DATABASE IF NOT EXISTS chatbot_db
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE chatbot_db;

-- Tabla de usuarios
CREATE TABLE IF NOT EXISTS users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nombre VARCHAR(100) NOT NULL,
    email VARCHAR(150) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NULL,
    rol ENUM('cliente','responsable','admin') NOT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
);

-- Tabla de chats
CREATE TABLE IF NOT EXISTS chats (
    id INT AUTO_INCREMENT PRIMARY KEY,
    cliente_id INT NOT NULL,
    responsable_id INT NULL,
    estado ENUM('abierto','pausado','cerrado') NOT NULL DEFAULT 'abierto',
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NULL,
    CONSTRAINT fk_chats_cliente FOREIGN KEY (cliente_id) REFERENCES users(id),
    CONSTRAINT fk_chats_responsable FOREIGN KEY (responsable_id) REFERENCES users(id)
);

-- Tabla de mensajes
CREATE TABLE IF NOT EXISTS mensajes (
    id INT AUTO_INCREMENT PRIMARY KEY,
    chat_id INT NOT NULL,
    remitente ENUM('cliente','responsable','bot') NOT NULL,
    texto TEXT NOT NULL,
    idem_key VARCHAR(64) NULL,
    leido TINYINT(1) NOT NULL DEFAULT 0,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_mensajes_chat FOREIGN KEY (chat_id) REFERENCES chats(id),
    INDEX idx_mensajes_chat (chat_id),
    INDEX idx_mensajes_idem (idem_key)
);

-- Tabla de mensajes predefinidos
CREATE TABLE IF NOT EXISTS mensajes_pred (
    id INT AUTO_INCREMENT PRIMARY KEY,
    codigo VARCHAR(50) NULL,
    texto TEXT NOT NULL,
    activo TINYINT(1) NOT NULL DEFAULT 1
);

-- Tabla de accesos (logins)
CREATE TABLE IF NOT EXISTS accesos (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    ip VARCHAR(45) NULL,
    agente TEXT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_accesos_user FOREIGN KEY (user_id) REFERENCES users(id)
);

-- Tabla de auditoría
CREATE TABLE IF NOT EXISTS auditoria (
    id INT AUTO_INCREMENT PRIMARY KEY,
    chat_id INT NULL,
    usuario_id INT NULL,
    accion VARCHAR(50) NOT NULL,
    detalle TEXT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_auditoria_chat FOREIGN KEY (chat_id) REFERENCES chats(id),
    CONSTRAINT fk_auditoria_user FOREIGN KEY (usuario_id) REFERENCES users(id)
);


-- Tabla de usuarios
CREATE TABLE IF NOT EXISTS asignaciones (
    id INT AUTO_INCREMENT PRIMARY KEY,
    chat_id INT NOT NULL,
    responsable_id INT NOT NULL,
    estado ENUM('activo','terminado') NOT NULL DEFAULT 'activo',
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    ended_at DATETIME NULL,
    CONSTRAINT fk_asignaciones_chat FOREIGN KEY (chat_id) REFERENCES chats(id),
    CONSTRAINT fk_asignaciones_resp FOREIGN KEY (responsable_id) REFERENCES users(id)
);


-- Usuarios demo (usa password_hash generados con password_hash en PHP en producción)
INSERT INTO users (nombre, email, password_hash, rol) VALUES
('Cliente Demo', 'cliente@demo.com', NULL, 'cliente'),
('Responsable 1', 'resp1@demo.com', '$2y$10$abcdefghijklmnopqrstuv', 'responsable'),
('Responsable 2', 'resp2@demo.com', '$2y$10$abcdefghijklmnopqrstuv', 'responsable'),
('Admin', 'admin@demo.com', '$2y$10$abcdefghijklmnopqrstuv', 'admin');

-- Mensajes predefinidos demo
INSERT INTO mensajes_pred (codigo, texto, activo) VALUES
('saludo', 'Hola, gracias por contactarnos. ¿En qué puedo ayudarte?', 1),
('espera', 'Estamos revisando tu caso, por favor espera unos momentos.', 1),
('despedida', 'Gracias por comunicarte con nosotros. ¡Que tengas un excelente día!', 1);
