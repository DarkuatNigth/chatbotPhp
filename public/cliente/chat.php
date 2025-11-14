<?php
// public/cliente/chat.php
require_once __DIR__ . '/../_header.php';
?>
<h2>Chat del Cliente</h2>

<div>
    <label>Nombre:</label>
    <input type="text" id="clienteNombre" placeholder="Tu nombre">
</div>
<div>
    <label>Email:</label>
    <input type="email" id="clienteEmail" placeholder="tu@correo.com">
</div>

<div id="chatBox" style="border:1px solid #ccc; height:300px; overflow-y:auto; margin-top:10px; padding:5px;">
    <!-- Aquí se insertan los mensajes vía JS -->
</div>

<div style="margin-top:10px;">
    <input type="text" id="mensajeCliente" placeholder="Escribe tu mensaje..." style="width:80%;">
    <button onclick="enviarMensajeCliente()">Enviar</button>
</div>

<script src="<?= $config->baseUrl; ?>/assets/js/chat_cliente.js"></script>
<?php require_once __DIR__ . '/../_footer.php'; ?>
