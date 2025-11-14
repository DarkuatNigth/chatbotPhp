<?php
// public/admin/radar.php
require_once __DIR__ . '/../_header.php';
?>
<h2>Radar Admin</h2>

<div>
    <label>Email Admin:</label>
    <input type="email" id="adminEmail">
    <label>Contraseña:</label>
    <input type="password" id="adminPassword">
    <button onclick="loginAdmin()">Login</button>
</div>

<div id="radarTabla" style="margin-top:20px;">
    <!-- Se llenará con los datos de radar_data.php -->
</div>

<script src="<?= $config->baseUrl; ?>/assets/js/radar_admin.js"></script>
<?php require_once __DIR__ . '/../_footer.php'; ?>
