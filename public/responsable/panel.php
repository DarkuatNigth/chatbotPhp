<?php
// public/responsable/panel.php
require_once __DIR__ . '/../_header.php';
?>
<h2>Panel del Responsable</h2>

<!-- Aquí podrías tener un login simple por ahora -->
<div>
    <label>Email:</label>
    <input type="email" id="loginEmail">
    <label>Contraseña:</label>
    <input type="password" id="loginPassword">
    <button onclick="loginResponsable()">Login</button>
</div>

<h3>Chats Asignados</h3>
<div id="listaChats"></div>

<h3>Chat Seleccionado</h3>
<div id="chatResponsable" style="border:1px solid #ccc; height:300px; overflow-y:auto; margin-top:10px; padding:5px;">
</div>

<div style="margin-top:10px;">
    <input type="text" id="mensajeResponsable" placeholder="Respuesta..." style="width:80%;">
    <button onclick="responderChat()">Responder</button>
</div>

<script src="<?= $config->baseUrl; ?>/assets/js/panel_responsable.js"></script>
<?php require_once __DIR__ . '/../_footer.php'; ?>
