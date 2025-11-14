<?php
// public/_header.php
// Cabecera común: inicia sesión, carga Config y expone APP_CONFIG a JS.

session_start();
require_once __DIR__ . '/../config/Config.php';

$config = new Config();
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Chatbot</title>
    <link rel="stylesheet" href="<?= $config->baseUrl; ?>/assets/css/estilos.css">
    <script>
        // Configuración global accesible desde todos los JS
        const APP_CONFIG = {
            baseUrl: "<?= $config->baseUrl; ?>",
            apiUrl: "<?= $config->baseUrl; ?>/api"
        };
    </script>
</head>
<body>
