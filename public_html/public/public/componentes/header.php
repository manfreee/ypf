<?php $base = (strpos($_SERVER['SCRIPT_NAME'], '/ypf/public_html') !== false) ? '/ypf/public_html' : ''; ?>
<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <script src="https://code.iconify.design/iconify-icon/1.0.7/iconify-icon.min.js"></script>
    <link rel="stylesheet" href="<?= $base ?>/css/general.css">
    <title>NecoTracking</title>
    <link rel="icon" type="image/x-icon" href="<?= $base ?>/css/recursos/logo/LOGO-DE-SOL-YPF-con-relleno.ico">
</head>

<body>
    <!-- incluye la barra de navegacion -->
    <?php include_once __DIR__ . '/navegador.php';?>
</body>

</html>