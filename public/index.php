<?php
// public/index.php
// Página de inicio simple con enlaces a cada rol.

require_once __DIR__ . '/_header.php';
?>
<h1>Bienvenido al Chatbot</h1>
<ul>
    <li><a href="<?= $config->baseUrl; ?>/public/cliente/chat.php">Entrar como Cliente</a></li>
    <li><a href="<?= $config->baseUrl; ?>/public/responsable/panel.php">Panel de Responsable</a></li>
    <li><a href="<?= $config->baseUrl; ?>/public/admin/radar.php">Radar Admin</a></li>
</ul>
<?php require_once __DIR__ . '/_footer.php'; ?>
