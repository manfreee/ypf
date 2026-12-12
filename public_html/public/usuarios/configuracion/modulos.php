<?php
ob_start();
require_once __DIR__ . '/../../../conexion.php';
require_once __DIR__ . '/../funciones/configuracion-inicial-modulo.php';
require_once __DIR__ . '/../funciones/modulo-funciones.php';
require_once __DIR__ . '/../../public/funciones/session.php';

$base = (strpos($_SERVER['SCRIPT_NAME'], '/ypf/public_html') !== false) ? '/ypf/public_html' : '';

if (!isset($_SESSION['id_usuario'])) {
    if (isset($_GET['ajax_reporte'])) {
        ob_end_clean();
        header('Content-Type: application/json');
        echo json_encode(['error' => 'No autenticado']);
        exit;
    }
    die("Error: Usuario no autenticado");
}

$id_usuario = (int)$_SESSION['id_usuario'];

/* =========================================================================
   1. ENDPOINT AJAX PARA DATOS DE REPORTES (DIARIO, SEMANAL, MENSUAL, ANUAL)
   ========================================================================= */
if (isset($_GET['ajax_reporte'])) {
    ob_end_clean();
    header('Content-Type: application/json; charset=utf-8');

    $id_mod = isset($_GET['id_modulo']) ? (int)$_GET['id_modulo'] : 0;
    $periodo = $_GET['periodo'] ?? 'diario';

    if (!verificarPropiedadModulo($conexion, $id_mod, $id_usuario)) {
        echo json_encode(['error' => 'Módulo no válido o sin permisos']);
        exit;
    }

    switch ($periodo) {
        case 'semanal':
            $sql = "SELECT 
                        DATE_FORMAT(fecha_hora, '%d/%m') AS etiqueta,
                        DATE_FORMAT(fecha_hora, '%d/%m/%Y') AS fecha_completa,
                        ROUND(AVG(voltajeMax), 2) AS voltaje,
                        ROUND(AVG(corrienteMax), 2) AS corriente,
                        ROUND(AVG(potenciaMax), 2) AS potencia,
                        ROUND(SUM(energiaMax), 3) AS energia,
                        ROUND(AVG(anguloMax), 1) AS angulo,
                        ROUND(AVG(luxMax), 0) AS lux
                    FROM datos
                    WHERE id_modulo = ? AND fecha_hora >= DATE_SUB(NOW(), INTERVAL 7 DAY)
                    GROUP BY DATE(fecha_hora)
                    ORDER BY DATE(fecha_hora) ASC";
            break;

        case 'mensual':
            $sql = "SELECT 
                        DATE_FORMAT(fecha_hora, '%d/%m') AS etiqueta,
                        DATE_FORMAT(fecha_hora, '%d/%m/%Y') AS fecha_completa,
                        ROUND(AVG(voltajeMax), 2) AS voltaje,
                        ROUND(AVG(corrienteMax), 2) AS corriente,
                        ROUND(AVG(potenciaMax), 2) AS potencia,
                        ROUND(SUM(energiaMax), 3) AS energia,
                        ROUND(AVG(anguloMax), 1) AS angulo,
                        ROUND(AVG(luxMax), 0) AS lux
                    FROM datos
                    WHERE id_modulo = ? AND fecha_hora >= DATE_SUB(NOW(), INTERVAL 30 DAY)
                    GROUP BY DATE(fecha_hora)
                    ORDER BY DATE(fecha_hora) ASC";
            break;

        case 'anual':
            $sql = "SELECT 
                        DATE_FORMAT(fecha_hora, '%m/%Y') AS etiqueta,
                        DATE_FORMAT(fecha_hora, '%m/%Y') AS fecha_completa,
                        ROUND(AVG(voltajeMax), 2) AS voltaje,
                        ROUND(AVG(corrienteMax), 2) AS corriente,
                        ROUND(AVG(potenciaMax), 2) AS potencia,
                        ROUND(SUM(energiaMax), 3) AS energia,
                        ROUND(AVG(anguloMax), 1) AS angulo,
                        ROUND(AVG(luxMax), 0) AS lux
                    FROM datos
                    WHERE id_modulo = ? AND fecha_hora >= DATE_SUB(NOW(), INTERVAL 12 MONTH)
                    GROUP BY YEAR(fecha_hora), MONTH(fecha_hora)
                    ORDER BY YEAR(fecha_hora) ASC, MONTH(fecha_hora) ASC";
            break;

        case 'diario':
        default:
            // Muestra lo que va ocurriendo en las horas transcurridas del día de hoy
            $sql = "SELECT 
                        DATE_FORMAT(fecha_hora, '%H:%i') AS etiqueta,
                        DATE_FORMAT(fecha_hora, '%d/%m/%Y %H:%i') AS fecha_completa,
                        ROUND(AVG(voltajeMax), 2) AS voltaje,
                        ROUND(AVG(corrienteMax), 2) AS corriente,
                        ROUND(AVG(potenciaMax), 2) AS potencia,
                        ROUND(SUM(energiaMax), 3) AS energia,
                        ROUND(AVG(anguloMax), 1) AS angulo,
                        ROUND(AVG(luxMax), 0) AS lux
                    FROM datos
                    WHERE id_modulo = ? AND DATE(fecha_hora) = CURDATE()
                    GROUP BY HOUR(fecha_hora)
                    ORDER BY fecha_hora ASC";
            break;
    }

    $stmt = $conexion->prepare($sql);
    $stmt->bind_param("i", $id_mod);
    $stmt->execute();
    $res = $stmt->get_result();

    $filas = [];
    while ($row = $res->fetch_assoc()) {
        $filas[] = $row;
    }
    $stmt->close();

    // Si hoy aún no tiene registros, muestra las últimas 24 lecturas disponibles para que nunca quede vacío
    if (empty($filas) && $periodo === 'diario') {
        $sql_fb = "SELECT 
                        DATE_FORMAT(fecha_hora, '%d/%m %H:%i') AS etiqueta,
                        DATE_FORMAT(fecha_hora, '%d/%m/%Y %H:%i') AS fecha_completa,
                        ROUND(voltajeMax, 2) AS voltaje,
                        ROUND(corrienteMax, 2) AS corriente,
                        ROUND(potenciaMax, 2) AS potencia,
                        ROUND(energiaMax, 3) AS energia,
                        ROUND(anguloMax, 1) AS angulo,
                        ROUND(luxMax, 0) AS lux
                   FROM datos
                   WHERE id_modulo = ?
                   ORDER BY fecha_hora DESC
                   LIMIT 24";
        $stmt_fb = $conexion->prepare($sql_fb);
        $stmt_fb->bind_param("i", $id_mod);
        $stmt_fb->execute();
        $res_fb = $stmt_fb->get_result();
        while ($row = $res_fb->fetch_assoc()) {
            $filas[] = $row;
        }
        $stmt_fb->close();
        $filas = array_reverse($filas);
    }

    echo json_encode([
        'periodo' => $periodo,
        'registros' => $filas
    ]);
    exit;
}

/* =========================================================================
   2. CONSULTAR MÓDULOS COMPRADOS POR EL USUARIO EN LA BD (venta + detalle_venta)
   ========================================================================= */
$opciones_compradas = [];
$sql_compras = "SELECT 
                    p.id_producto,
                    p.nombre AS producto_nombre,
                    p.id_modulo AS id_modulo_base,
                    m.numero_serie,
                    SUM(dv.cantidad) AS total_comprados
                FROM venta v
                INNER JOIN detalle_venta dv ON v.id_venta = dv.id_venta
                INNER JOIN productos p ON dv.id_producto = p.id_producto
                LEFT JOIN modulos m ON p.id_modulo = m.id_modulo
                WHERE v.id_usuario = ?
                GROUP BY p.id_producto, p.nombre, p.id_modulo, m.numero_serie";
$stmt_comp = $conexion->prepare($sql_compras);
$stmt_comp->bind_param("i", $id_usuario);
$stmt_comp->execute();
$res_comp = $stmt_comp->get_result();

while ($comp = $res_comp->fetch_assoc()) {
    $cant = (int)$comp['total_comprados'];
    for ($i = 1; $i <= $cant; $i++) {
        $serie_sugerida = !empty($comp['numero_serie'])
            ? $comp['numero_serie'] . '-' . str_pad((string)$i, 2, '0', STR_PAD_LEFT)
            : 'MOD-' . $id_usuario . '-' . $comp['id_producto'] . '-' . $i;

        // Verificar si esta unidad ya fue registrada por el usuario
        $stmt_ya = $conexion->prepare("SELECT id_modulo FROM modulos WHERE numero_serie = ? AND id_usuario = ?");
        $stmt_ya->bind_param("si", $serie_sugerida, $id_usuario);
        $stmt_ya->execute();
        $stmt_ya->store_result();
        $ya_registrado = ($stmt_ya->num_rows > 0);
        $stmt_ya->close();

        if (!$ya_registrado) {
            $opciones_compradas[] = [
                'serie' => $serie_sugerida,
                'etiqueta' => $comp['producto_nombre'] . " — Unidad #" . $i . " (Serie: " . $serie_sugerida . ")"
            ];
        }
    }
}
$stmt_comp->close();

/* =========================================================================
   3. PROCESAMIENTO POST: AGREGAR / REGISTRAR MÓDULO AL ID DEL USUARIO
   ========================================================================= */
$mensaje = '';
$tipo_mensaje = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['agregar-modulo'])) {
    $codigo = trim($_POST['codigo'] ?? '');
    $nombre_personalizado = trim($_POST['nombre_modulo'] ?? '');
    $nombre = !empty($nombre_personalizado) ? $nombre_personalizado : ("Módulo Solar " . $codigo);
    $estado_defecto = 1;

    if (!empty($codigo)) {
        $sql_check = "SELECT id_modulo, id_usuario FROM modulos WHERE numero_serie = ?";
        $stmt_check = $conexion->prepare($sql_check);
        $stmt_check->bind_param("s", $codigo);
        $stmt_check->execute();
        $res_check = $stmt_check->get_result();

        if ($res_check->num_rows > 0) {
            $existente = $res_check->fetch_assoc();
            if ((int)$existente['id_usuario'] === $id_usuario) {
                $mensaje = "Este módulo ($codigo) ya está registrado en tu cuenta.";
            } else {
                $mensaje = "El número de serie $codigo ya está asignado a otra cuenta.";
            }
            $tipo_mensaje = 'error';
            $stmt_check->close();
        } else {
            $stmt_check->close();

            $sql_insert = "INSERT INTO modulos (numero_serie, nombre, id_usuario, estado) VALUES (?, ?, ?, ?)";
            $stmt = $conexion->prepare($sql_insert);
            $stmt->bind_param("ssii", $codigo, $nombre, $id_usuario, $estado_defecto);

            if ($stmt->execute()) {
                $nuevo_id = $conexion->insert_id;
                $stmt->close();

                if (function_exists('configuracionInicialModulo')) {
                    configuracionInicialModulo($codigo, $conexion);
                }

                if (!empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest') {
                    ob_end_clean();
                    header('Content-Type: application/json');
                    echo json_encode(['success' => true, 'id_modulo' => $nuevo_id]);
                    exit;
                }

                header("Location: " . $base . "/public/usuarios/perfil-usuario.php?seccion=modulos&id_modulo=" . $nuevo_id);
                exit;
            } else {
                $mensaje = "Error al registrar el módulo: " . $stmt->error;
                $tipo_mensaje = 'error';
                $stmt->close();
            }
        }
    } else {
        $mensaje = "Seleccioná o ingresá un código de módulo válido.";
        $tipo_mensaje = 'error';
    }

    if (!empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest') {
        ob_end_clean();
        header('Content-Type: application/json');
        echo json_encode(['success' => false, 'mensaje' => $mensaje]);
        exit;
    }
}

/* =========================================================================
   4. CONSULTA DE MÓDULOS REGISTRADOS DEL USUARIO (PARA MOSTRAR EN FILA)
   ========================================================================= */
$sql = "SELECT id_modulo, numero_serie, nombre, estado FROM modulos WHERE id_usuario = ? ORDER BY id_modulo ASC";
$stmt = $conexion->prepare($sql);
$stmt->bind_param("i", $id_usuario);
$stmt->execute();
$result = $stmt->get_result();

$modulos = [];
while ($modulo = $result->fetch_assoc()) {
    $sql_datos = "SELECT voltajeMax, corrienteMax, potenciaMax, energiaMax, anguloMax, luxMax, fecha_hora 
                  FROM datos 
                  WHERE id_modulo = ? 
                  ORDER BY fecha_hora DESC 
                  LIMIT 1";
    $stmt_datos = $conexion->prepare($sql_datos);
    $stmt_datos->bind_param("i", $modulo['id_modulo']);
    $stmt_datos->execute();
    $res_datos = $stmt_datos->get_result();
    $modulo['ultima_lectura'] = $res_datos->fetch_assoc() ?: null;
    $stmt_datos->close();

    $modulos[] = $modulo;
}
$stmt->close();

$id_modulo_seleccionado = isset($_GET['id_modulo']) ? (int)$_GET['id_modulo'] : 0;
$modulo_activo = null;
foreach ($modulos as $m) {
    if ((int)$m['id_modulo'] === $id_modulo_seleccionado) {
        $modulo_activo = $m;
        break;
    }
}
ob_end_flush();
?>

<!-- CABECERA DE LA SECCIÓN MIS MÓDULOS -->
<div class="modulos-header-bar">
    <div>
        <h5 class="media-negrita color-primario">Mis Módulos Registrados (<?= count($modulos) ?>)</h5>
        <p class="pequenio color-gris">Seleccioná cualquiera de tus módulos en fila para ver sus reportes diarios, semanales, mensuales y anuales.</p>
    </div>
    <button type="button" class="btn-primario btn-editar-configuracion btn-mostrar-flotante" id="btnAbrirModalModulo">
        <iconify-icon icon="material-symbols:add-rounded" class="color-blanco icon-h6"></iconify-icon>
        <span class="pequenio color-blanco">Agregar módulo</span>
    </button>
</div>

<?php if (empty($modulos)): ?>
    <div class="contenedor-sin-productos">
        <iconify-icon icon="mage:robot-sad-fill" class="color-gris icon-h3"></iconify-icon>
        <p class="media-negrita color-gris pequenio">Todavía no tenés módulos registrados en tu cuenta.</p>
        <p class="pequenio color-gris">Hacé clic en <b>"Agregar módulo"</b> para activar los módulos que compraste.</p>
    </div>
<?php else: ?>
<!-- LISTADO DE TARJETAS EN FILA (UNO AL LADO DEL OTRO) -->
    <div class="contenedor-modulos-grid">
        <?php foreach ($modulos as $mod): 
            $lec = $mod['ultima_lectura'];
        ?>
            <div class="modulo-card" 
                 data-id="<?= (int)$mod['id_modulo'] ?>"
                 data-nombre="<?= htmlspecialchars($mod['nombre']) ?>"
                 data-serie="<?= htmlspecialchars($mod['numero_serie']) ?>">
                
                <div class="cont-superior">
                    <div>
                        <h6 class="medium texto-truncado"><?= htmlspecialchars($mod['nombre']) ?></h6>
                        <span class="badge-serie">ID #<?= (int)$mod['id_modulo'] ?> · Serie: <?= htmlspecialchars($mod['numero_serie']) ?></span>
                    </div>
                    <span class="badge-estado <?= (int)$mod['estado'] === 1 ? 'activo' : 'inactivo' ?>">
                        <?= (int)$mod['estado'] === 1 ? 'Activo' : 'Inactivo' ?>
                    </span>
                </div>

                <div class="cont-datos-sensores">
                    <div class="item" title="Tensión">
                        <iconify-icon icon="mdi:lightning-bolt" class="color-primario icon-h6"></iconify-icon>
                        <p class="pequenio color-gris"><?= $lec ? round($lec['voltajeMax'], 2) . ' V' : '-- V' ?></p>
                    </div>
                    <div class="item" title="Corriente">
                        <iconify-icon icon="mdi:flash" class="color-primario icon-h6"></iconify-icon>
                        <p class="pequenio color-gris"><?= $lec ? round($lec['corrienteMax'], 2) . ' A' : '-- A' ?></p>
                    </div>
                    <div class="item" title="Potencia">
                        <iconify-icon icon="mdi:power" class="color-primario icon-h6"></iconify-icon>
                        <p class="pequenio color-gris"><?= $lec ? round($lec['potenciaMax'], 2) . ' W' : '-- W' ?></p>
                    </div>
                    <div class="item" title="Energía">
                        <iconify-icon icon="mdi:solar-power" class="color-primario icon-h6"></iconify-icon>
                        <p class="pequenio color-gris"><?= $lec ? round($lec['energiaMax'], 3) . ' kWh' : '-- kWh' ?></p>
                    </div>
                </div>

                <div class="modulo-card-acciones">
                    <button type="button" class="btn-ver-reportes" data-id="<?= (int)$mod['id_modulo'] ?>">
                        <iconify-icon icon="mdi:chart-bar"></iconify-icon>
                        <span>Ver Reportes</span>
                    </button>
                    <a href="<?= $base ?>/public/usuarios/funciones/eliminar-modulo.php?id_modulo=<?= (int)$mod['id_modulo'] ?>" 
                       class="btn-desvincular-mini"
                       onclick="return confirm('¿Seguro que querés desvincular/eliminar este módulo de tu cuenta?');">
                        <iconify-icon icon="material-symbols:delete-outline-rounded"></iconify-icon>
                    </a>
                </div>
            </div>
        <?php endforeach; ?>
    </div>

    <!-- PANEL DE REPORTES (OCULTO HASTA APRETAR "VER REPORTES") -->
    <div class="panel-reportes-excel oculto" id="panelReportesExcel" data-modulo-activo="0">
        
        <div class="excel-encabezado">
            <div>
                <h6 class="media-negrita color-primario" id="tituloModuloReporte">
                    Reportes del Módulo
                </h6>
                <p class="pequenio color-gris">Seleccioná una hoja de período y la métrica a graficar</p>
            </div>

            <div class="excel-controles">
                <select id="selectMetricaReporte" class="form-input-mini">
                    <option value="potencia">Potencia (W)</option>
                    <option value="energia">Energía (kWh)</option>
                    <option value="voltaje">Tensión (V)</option>
                    <option value="corriente">Corriente (A)</option>
                    <option value="angulo">Ángulo (°)</option>
                    <option value="lux">Luminosidad (Lux)</option>
                </select>

                <button type="button" id="btnExportarCSV" class="btn-excel-exportar">
                    <iconify-icon icon="mdi:file-excel-outline"></iconify-icon>
                    <span>Exportar Excel</span>
                </button>

                <button type="button" id="btnCerrarPanelReportes" class="btn-cerrar-reportes" title="Ocultar reportes">
                    &times; Cerrar
                </button>
            </div>
        </div>

        <!-- PESTAÑAS TIPO HOJAS DE EXCEL -->
        <div class="excel-tabs" role="tablist">
            <button type="button" class="excel-tab activo" data-periodo="diario">Reporte Diario</button>
            <button type="button" class="excel-tab" data-periodo="semanal">Reporte Semanal</button>
            <button type="button" class="excel-tab" data-periodo="mensual">Reporte Mensual</button>
            <button type="button" class="excel-tab" data-periodo="anual">Reporte Anual</button>
        </div>

        <!-- CONTENIDO DE LA HOJA ACTIVA -->
        <div class="excel-hoja-contenido">
            <div class="excel-grafico-box">
                <canvas id="graficoModuloReportes" height="110"></canvas>
            </div>

            <div class="excel-tabla-wrapper">
                <table class="tabla-excel" id="tablaDatosExcel">
                    <thead>
                        <tr>
                            <th>Período / Fecha</th>
                            <th>Tensión Prom. (V)</th>
                            <th>Corriente Prom. (A)</th>
                            <th>Potencia Prom. (W)</th>
                            <th>Energía Total (kWh)</th>
                            <th>Ángulo (°)</th>
                            <th>Luz (Lux)</th>
                        </tr>
                    </thead>
                    <tbody id="tbodyDatosExcel">
                        <tr>
                            <td colspan="7" class="texto-centrado color-gris">Seleccioná "Ver Reportes" en un módulo.</td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
<?php endif; ?>

<!-- MODAL FLOTANTE PARA REGISTRAR MÓDULO COMPRADO POR EL USUARIO -->
<div class="modal-overlay-modulo oculto" id="modalAgregarModulo">
    <div class="flotante borde-redondeado shadow">
        <div class="modal-encabezado-modulo">
            <h6 class="media-negrita color-primario">Agregar Módulo a mi Cuenta</h6>
            <button type="button" class="btn-cerrar-modal" id="btnCerrarModalModulo">&times;</button>
        </div>

        <form class="form-agregar-modulo" id="formAgregarModuloAjax" method="POST" action="<?= $base ?>/public/usuarios/configuracion/modulos.php">
            <div class="input-grupo">
                <label class="pequenio negrita color-primario">Nombre identificador</label>
                <div class="contenedor-input">
                    <input placeholder="Ej: Módulo Solar 2" class="form-input" type="text" name="nombre_modulo" maxlength="60" required />
                </div>
            </div>

            <?php if (!empty($opciones_compradas)): ?>
                <div class="input-grupo">
                    <label class="pequenio negrita color-primario">Módulos comprados disponibles para activar</label>
                    <select name="codigo" class="form-input" required>
                        <option value="">-- Elegí un módulo comprado --</option>
                        <?php foreach ($opciones_compradas as $op): ?>
                            <option value="<?= htmlspecialchars($op['serie']) ?>">
                                <?= htmlspecialchars($op['etiqueta']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
            <?php else: ?>
                <div class="input-grupo">
                    <label class="pequenio negrita color-primario">Número de Serie del Módulo</label>
                    <div class="contenedor-input">
                        <input required placeholder="Ej: 000002" class="form-input" type="text" name="codigo" maxlength="100" />
                    </div>
                    <p class="pequenio color-gris" style="margin-top:4px;">No tenés compras pendientes de activar, podés vincularlo ingresando su número de serie.</p>
                </div>
            <?php endif; ?>

            <div id="mensajeModalModulo" class="contenedor-texto pequenio media-negrita texto-centrado color-error" style="display: none;"></div>

            <button class="btn primario btn-enviar" type="submit" name="agregar-modulo">
                <span class="pequenio"><b class="color-blanco">Registrar Módulo</b></span>
            </button>

            <div class="form-footer">
                <a class="pequenio iniciar-sesion-link" href="<?= $base ?>/public/public/tienda.php">
                    ¿Querés comprar más módulos? <span class="pequenio"><b>Ir a la Tienda</b></span>
                </a>
            </div>
        </form>
    </div>
</div>