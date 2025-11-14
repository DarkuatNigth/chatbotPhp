# Chatbot PHP + MySQL (Sin Frameworks)

Proyecto de evaluación tipo **mini-chatbot** implementado en PHP 8 y MySQL, con arquitectura en capas y APIs REST simples.

- Backend: PHP 8 (XAMPP)
- Base de datos: MySQL (MariaDB en XAMPP)
- Frontend: HTML + JS nativo (sin frameworks)
- Sin uso de frameworks PHP (Laravel, Symfony, etc.)

---

## 1. Estructura del proyecto

```text
chatbot/
├── api/
│   ├── auth/
│   │   └── login.php
│   ├── chat/
│   │   ├── send.php
│   │   ├── feed.php
│   │   ├── read.php
│   │   ├── reply.php
│   │   └── list_assigned.php
│   └── admin/
│       └── radar_data.php
│
├── assets/
│   ├── css/
│   │   └── estilos.css
│   └── js/
│       ├── chat_cliente.js
│       ├── panel_responsable.js
│       └── radar_admin.js
│
├── config/
│   └── Config.php
│
├── db/
│   ├── BaseModel.php
│   └── Database.php
│
├── models/
│   ├── Assignment.php
│   ├── AuditLog.php
│   ├── Chat.php
│   ├── Message.php
│   ├── PredMessage.php
│   └── User.php
│
├── public/
│   ├── _footer.php
│   ├── _header.php
│   ├── index.php
│   ├── admin/
│   │   └── radar.php
│   ├── cliente/
│   │   └── chat.php
│   └── responsable/
│       └── panel.php
│
└── db.sql
```

---

## 2. Arquitectura en capas

### 2.1. Capa Configuración (`config/Config.php`)

Centraliza:

- Parámetros de conexión a la base de datos (`dbHost`, `dbName`, `dbUser`, `dbPass`).
- URL base del proyecto (`baseUrl`).
- Parámetros de lógica global (ej. antispam).

### 2.2. Capa de Datos

- `db/Database.php`  
  Clase que hereda de `Config` y expone un `PDO` configurado.

- `db/BaseModel.php`  
  Clase base de la que heredan todos los modelos para usar `$this->db`.

### 2.3. Modelos (`models/`)

- `User.php`  
  - Manejo de usuarios (`cliente`, `responsable`, `admin`).
  - Crear cliente si no existe.
  - Buscar responsables y contar chats abiertos.

- `Chat.php`  
  - Buscar chat abierto por cliente.
  - Cambiar estado de chat.
  - Datos para radar admin.

- `Message.php`  
  - Crear mensajes (cliente / responsable / bot).
  - Idempotencia por `idem_key`.
  - Antispam simple (mismo texto repetido en ventana de tiempo).
  - Obtener feed por `chat_id`.

- `PredMessage.php`  
  - Mensajes predefinidos que usa el bot.
  - Buscar por código (`saludo`) o aleatorio.

- `AuditLog.php`  
  - Registro de acciones: creación de chat, asignación, mensajes, etc.

- `Assignment.php`  
  - Lógica de asignación de responsables:
    - Busca el responsable con menos chats abiertos.
    - Crea chat nuevo + asignación.
    - Asigna responsable a chats existentes sin responsable.
    - Guarda histórico en tabla `asignaciones`.

### 2.4. Capa API (`api/`)

- `api/auth/login.php`  
  Login de responsables y admin (guardado de sesión PHP).

- `api/chat/send.php`  
  Endpoint principal del cliente:
  - Crea usuario cliente si no existe.
  - Busca chat abierto; si no hay, lo crea.
  - Asigna responsable con menos chats abiertos (vía `Assignment.php`).
  - Aplica idempotencia con `idem_key`.
  - Aplica antispam básico.
  - Inserta mensaje del cliente y respuesta del bot (`mensajes_pred`).
  - Devuelve feed del chat.

- `api/chat/feed.php`  
  Devuelve todos los mensajes de un chat.

- `api/chat/read.php`  
  Marca mensajes como leídos para `cliente` o `responsable`.

- `api/chat/reply.php`  
  Respuesta del responsable a un chat.

- `api/chat/list_assigned.php`  
  Lista todos los chats asignados al responsable autenticado.

- `api/admin/radar_data.php`  
  Devuelve resumen de chats para el radar del admin.

### 2.5. Capa de Presentación (`public/` + `assets/js`)

- `public/_header.php`  
  Inicia sesión y expone `APP_CONFIG` en JS con:
  - `baseUrl`
  - `apiUrl`

- `public/index.php`  
  Menú simple con enlaces a:
  - Cliente
  - Responsable
  - Admin

- `public/cliente/chat.php`  
  Vista de chat de cliente (HTML + `chat_cliente.js`).

- `public/responsable/panel.php`  
  Vista de responsable: login, lista de chats, chat seleccionado.

- `public/admin/radar.php`  
  Vista de admin con radar (tabla auto–refrescada) vía `radar_admin.js`.

- JS:
  - `chat_cliente.js`: envía mensajes al endpoint `send.php` y dibuja el chat.
  - `panel_responsable.js`: login, `list_assigned.php`, `feed.php`, `reply.php`.
  - `radar_admin.js`: login admin + `radar_data.php` cada 3 segundos.

---

## 3. Requisitos

- Windows con **XAMPP** (Apache + MySQL + PHP 8.x).
- PHP 8 o superior.
- Navegador moderno (Chrome, Edge, etc.).

---

## 4. Instalación y configuración

### 4.1. Clonar el repositorio

```bash
cd C:\xampp\htdocs
git clone https://github.com/tu-usuario/chatbot.git
```

La ruta quedará:

```text
C:\xampp\htdocs\chatbot
```

### 4.2. Importar la base de datos

1. Abrir `http://localhost/phpmyadmin`.
2. Crear base de datos: `chatbot_db`.
3. Ir a la pestaña **Importar**.
4. Seleccionar el archivo `db.sql` de la raíz del proyecto.
5. Ejecutar la importación.

El script crea:

- `users`
- `chats`
- `mensajes`
- `mensajes_pred`
- `accesos`
- `auditoria`
- `asignaciones`

y algunos datos demo.

### 4.3. Configurar `Config.php`

Editar `config/Config.php`:

```php
protected string $dbHost = '127.0.0.1';
protected string $dbName = 'chatbot_db';
protected string $dbUser = 'root';
protected string $dbPass = ''; // según tu XAMPP

public string $baseUrl = 'http://localhost/chatbot';
```

> Si el proyecto está dentro de otro subdirectorio, ajustar `baseUrl`.

---

## 5. Ejecución

1. Iniciar XAMPP:
   - `Apache`
   - `MySQL`
2. Abrir en el navegador:

```text
http://localhost/chatbot/public/index.php
```

### Vista Cliente

- URL: `http://localhost/chatbot/public/cliente/chat.php`
- Introducir:
  - Nombre (opcional)
  - Email (obligatorio)
  - Mensaje
- Al enviar:
  - Se crea/recupera el cliente.
  - Se crea/recupera un chat.
  - Se asigna un responsable.
  - Se guarda el mensaje y la respuesta del bot.

### Vista Responsable

- URL: `http://localhost/chatbot/public/responsable/panel.php`
- Login con un usuario `responsable` (ej: `resp1@demo.com`).
- Tras el login:
  - Se muestran los chats asignados (vía `list_assigned.php`).
  - Al seleccionar un chat, se carga el feed.
  - Puede responder (usa `reply.php`).

### Vista Admin (Radar)

- URL: `http://localhost/chatbot/public/admin/radar.php`
- Login con un usuario `admin` (ej: `admin@demo.com`).
- Se refresca cada 3 s llamando a `radar_data.php`:
  - ID de chat
  - Cliente
  - Responsable
  - Estado
  - Último mensaje + remitente

---

## 6. Endpoints disponibles

### 6.1. Auth

- `POST /api/auth/login.php`  
  **Body JSON**: `{ "email": "..", "password": ".." }`  
  Devuelve datos de usuario y guarda sesión.

### 6.2. Chat – Cliente

- `POST /api/chat/send.php`  
  Body:
  ```json
  {
    "nombre": "Cliente Demo",
    "email": "cliente@demo.com",
    "message": "Hola necesito ayuda",
    "idem_key": "1234567890"
  }
  ```
  - Crea usuario/ chat si no existen.
  - Asigna responsable con menos chats abiertos.
  - Graba mensaje cliente + respuesta bot.
  - Devuelve `{ chat_id, responsable_id, messages }`.

- `GET /api/chat/feed.php?chat_id=1`  
  Devuelve todos los mensajes del chat.

- `POST /api/chat/read.php`  
  Marca mensajes como leídos.  
  Body:
  ```json
  { "chat_id": 1, "role": "cliente" }
  ```
  o `"responsable"`.

### 6.3. Chat – Responsable

- `GET /api/chat/list_assigned.php`  
  Requiere login como `responsable`.  
  Lista chats asignados.

- `POST /api/chat/reply.php`  
  Body:
  ```json
  {
    "chat_id": 1,
    "message": "Respuesta del responsable",
    "idem_key": "987654321"
  }
  ```
  Inserta mensaje del responsable y devuelve feed actualizado.

### 6.4. Admin

- `GET /api/admin/radar_data.php`  
  Requiere login como `admin`.  
  Devuelve resumen de chats para el radar.
