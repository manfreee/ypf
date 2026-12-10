<?php
$base = (strpos($_SERVER['SCRIPT_NAME'], '/ypf/public_html') !== false) ? '/ypf/public_html' : '';

if (session_status() === PHP_SESSION_NONE) { 
    session_start(); 
}

include_once(__DIR__ . '/../../../conexion.php');

$id_usuario = $_SESSION['id_usuario'] ?? null;
$mostrar = $_GET['mostrar'] ?? '10s';
$id_modulo = filter_input(INPUT_GET, 'id_modulo', FILTER_VALIDATE_INT) ?? 0;

$nombre = $apellido = $email = $localidad = $provincia = $pais = '';
$modulo_nombre = $numero_serie = '';
$voltajeMax = $corrienteMax = $potenciaMax = $energiaMax = $anguloMax = $luxMax = null;
$fecha_ultimo = null;
$datos_detallados = [];
$usuario_valido = false;
$rol = null;

// Validar usuario y rol
if ($id_usuario) {
    $stmt_rol = $conexion->prepare("SELECT id_rol FROM usuarios WHERE id_usuario = ? LIMIT 1");
    $stmt_rol->bind_param("i", $id_usuario);
    $stmt_rol->execute();
    $res_rol = $stmt_rol->get_result();
    
    if ($res_rol && $res_rol->num_rows > 0) {
        $rol = intval($res_rol->fetch_assoc()['id_rol']);
        if (in_array($rol, [1, 2])) {
            $usuario_valido = true;
        }
    }
    $stmt_rol->close();
}

// Redirigir si no tiene sesión o permisos válidos
if (!$usuario_valido) {
    header("Location: {$base}/public/public/iniciar-sesion.php");
    exit;
}

// Obtener módulos del usuario y sincronizar el módulo activo
$modulos_usuario = [];
$stmt_mods = $conexion->prepare("SELECT id_modulo, numero_serie, nombre FROM modulos WHERE id_usuario = ? ORDER BY id_modulo ASC");
$stmt_mods->bind_param("i", $id_usuario);
$stmt_mods->execute();
$res_mods = $stmt_mods->get_result();

while ($fila = $res_mods->fetch_assoc()) {
    $modulos_usuario[] = $fila;
}
$stmt_mods->close();

$modulo_activo = null;
foreach ($modulos_usuario as $mod) {
    if (intval($mod['id_modulo']) === $id_modulo) {
        $modulo_activo = $mod;
        break;
    }
}

// Si no especificó id_modulo o no le pertenece, asigna el primero
if (!$modulo_activo && !empty($modulos_usuario)) {
    $modulo_activo = $modulos_usuario[0];
}

if ($modulo_activo) {
    $id_modulo = intval($modulo_activo['id_modulo']);
    $numero_serie = $modulo_activo['numero_serie'];
    $modulo_nombre = $modulo_activo['nombre'];
} else {
    $id_modulo = 0;
}

// Obtener último registro y serie histórica
if ($id_modulo > 0) {
    $stmt_ultimo = $conexion->prepare("SELECT * FROM datos WHERE id_modulo = ? ORDER BY fecha_hora DESC LIMIT 1");
    $stmt_ultimo->bind_param("i", $id_modulo);
    $stmt_ultimo->execute();
    $res_ultimo = $stmt_ultimo->get_result();
    
    if ($res_ultimo && $res_ultimo->num_rows > 0) {
        $d = $res_ultimo->fetch_assoc();
        $voltajeMax = $d['voltajeMax']; 
        $corrienteMax = $d['corrienteMax']; 
        $potenciaMax = $d['potenciaMax'];
        $energiaMax = $d['energiaMax']; 
        $anguloMax = $d['anguloMax']; 
        $luxMax = $d['luxMax'];
        $fecha_ultimo = $d['fecha_hora'];
    }
    $stmt_ultimo->close();

    $stmt_det = $conexion->prepare("SELECT fecha_hora, energiaMax FROM datos WHERE id_modulo = ? ORDER BY fecha_hora DESC LIMIT 20");
    $stmt_det->bind_param("i", $id_modulo);
    $stmt_det->execute();
    $res_det = $stmt_det->get_result();
    
    if ($res_det && $res_det->num_rows > 0) {
        while ($fila = $res_det->fetch_assoc()) {
            $datos_detallados[] = [
                "fecha" => $fila['fecha_hora'],
                "hora"  => date("H:i:s", strtotime($fila['fecha_hora'])),
                "valor" => floatval($fila['energiaMax']) * 1000
            ];
        }
    }
    $stmt_det->close();
}

$datos_detallados = array_reverse($datos_detallados);

$precio_kwh = 64;
$estimado = ($energiaMax !== null) ? ($energiaMax * $precio_kwh) : 0;

include(__DIR__ . '/../componentes/header-usuario.php');
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="<?= $base ?>/css/panel-control.css">
</head>
<body>
    <main>
        <form class="filtro-panel" method="get">
            <label>Módulo:</label>
            <select name="id_modulo" onchange="this.form.submit()">
                <?php if (!empty($modulos_usuario)): ?>
                    <?php foreach ($modulos_usuario as $mod): ?>
                        <?php $sel = ($id_modulo == $mod['id_modulo']) ? 'selected' : ''; ?>
                        <option value="<?= $mod['id_modulo'] ?>" <?= $sel ?>>
                            <?= htmlspecialchars($mod['nombre']) ?> (N° serie <?= htmlspecialchars($mod['numero_serie']) ?>)
                        </option>
                    <?php endforeach; ?>
                <?php else: ?>
                    <option value="0">Sin módulos registrados</option>
                <?php endif; ?>
            </select>

            <label>Mostrar:</label>
            <select name="mostrar" onchange="this.form.submit()">
                <option value="10s" <?= $mostrar == '10s' ? 'selected' : '' ?>>Últimos 20 registros</option>
            </select>
        </form>

        <div class="tarjeta-ultimo">
            <h3>Último registro</h3>
            <p><strong>Fecha:</strong> <?= $fecha_ultimo ?? "—" ?></p>
            <p><strong>Tensión:</strong> <?= $voltajeMax !== null ? $voltajeMax . " V" : "—" ?></p>
            <p><strong>Corriente:</strong> <?= $corrienteMax !== null ? $corrienteMax . " A" : "—" ?></p>
            <p><strong>Potencia:</strong> <?= $potenciaMax !== null ? $potenciaMax . " W" : "—" ?></p>
            <p><strong>Energía:</strong> <?= $energiaMax !== null ? $energiaMax . " kWh" : "—" ?></p>
        </div>

        <div class="grid-control-panel">
            <div class="grid-secundaria">
                <div class="contenedor-informacion">
                    <p class="gris-claro">Fluctuación de energía (Wh)</p>
                </div>
                <div class="grafico" id="chartDetallado"></div>
            </div>
        </div>

        <div class="tarjeta-ultimo">
            <h3>Valor estimado generado</h3>
            <p><strong>$ ARS:</strong> $<?= number_format($estimado, 2, ",", ".") ?></p>
        </div>

        <script>
            window.id_modulo = <?= json_encode($id_modulo) ?>;
            window.datosDetallado = <?= json_encode($datos_detallados) ?>;
        </script>

        <script src="https://cdn.jsdelivr.net/npm/apexcharts"></script>
        <script src="<?= $base ?>/js/configuracionChart.js"></script>
    </main>
</body>
</html>