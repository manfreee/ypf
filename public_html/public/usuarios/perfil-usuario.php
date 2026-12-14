<?php
/*Este código define la maquetación base del panel de usuario público. Carga el encabezado de la página, los estilos visuales de configuración y autenticación, y monta un menú lateral de navegación con pestañas (Configuración de la cuenta, Mis Módulos, Mis pedidos y una opción directa para Cerrar sesión). Al igual que el panel administrativo visto anteriormente, deja el contenedor .seccion-configuracion-especifica vacío para que los scripts de JavaScript inyecten dinámicamente el contenido de cada sección según la pestaña seleccionada, finalizando con la carga del pie de página global.*/

// Iniciar sesión si no está iniciada
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$base = (strpos($_SERVER['SCRIPT_NAME'], '/ypf/public_html') !== false) ? '/ypf/public_html' : '';

// Verificar autenticación
if (!isset($_SESSION['id_usuario'])) {
    header('Location: ' . $base . '/public/public/iniciar-sesion.php');
    exit();
}

// Detectar qué pestaña viene por URL (por defecto 'cuenta')
$seccion_activa = $_GET['seccion'] ?? 'cuenta';
$secciones_validas = ['cuenta', 'modulos', 'pedidos'];
if (!in_array($seccion_activa, $secciones_validas)) {
    $seccion_activa = 'cuenta';
}

// Incluye el encabezado global de la aplicación web
include __DIR__ . '/../public/componentes/header.php';
?>
<!-- Enlaces a las hojas de estilo CSS para el diseño del panel de usuario y formularios -->
<link rel="stylesheet" href="<?= $base ?>/css/configuracion.css">
<link rel="stylesheet" href="<?= $base ?>/css/mis-pedidos.css">
<link rel="stylesheet" href="<?= $base ?>/css/autenticacion.css">

<main>
    <!-- Contenedor principal del panel de configuración de perfil de usuario -->
    <div class="configuracion usuario">
        <!-- Menú lateral / Pestañas de navegación de opciones del usuario -->
        <div class="borde-redondeado shadow seccion-configuracion-eleccion usuario">
            
            <!-- Opción: Configuración de la cuenta -->
            <div class="eleccion-configuracion <?= $seccion_activa === 'cuenta' ? 'seleccionado' : '' ?>" data-config-id="cuenta">
                <a class="pequenio light">Configuracion de la Cuenta</a>
            </div>
            
            <!-- Opción: Mis Módulos -->
            <div class="eleccion-configuracion <?= $seccion_activa === 'modulos' ? 'seleccionado' : '' ?>" data-config-id="modulos">
                <a class="pequenio light">Mis Modulos</a>
            </div>
            
            <!-- Opción: Mis pedidos -->
            <div class="eleccion-configuracion <?= $seccion_activa === 'pedidos' ? 'seleccionado' : '' ?>" data-config-id="pedidos">
                <a class="pequenio light">Mis pedidos</a>
            </div>
            
            <!-- Enlace directo para destruir la sesión y salir del sistema -->
            <a href="<?= $base ?>/public/public/funciones/cerrar-sesion.php" class="eleccion-configuracion">
                <p class="pequenio light">Cerrar sesión</p>
            </a>
        </div>

        <!-- Contenedor dinámico donde JavaScript cargará el contenido específico de cada pestaña -->
        <div class="borde-redondeado shadow seccion-configuracion-especifica usuario">

        </div>

    </div>
</main>

<!-- Scripts de JavaScript encargados de gestionar los eventos de interacción, modales y llamadas AJAX -->
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script src="<?= $base ?>/js/configuracion.js"></script>
<script src="<?= $base ?>/js/mostrar-flotante.js"></script>
<script src="<?= $base ?>/js/modificar.js"></script>

<?php if ($seccion_activa !== 'cuenta'): ?>
<script>
document.addEventListener('DOMContentLoaded', function() {
    const pestanaObjetivo = document.querySelector('.eleccion-configuracion[data-config-id="<?= $seccion_activa ?>"]');
    if (pestanaObjetivo) {
        pestanaObjetivo.click();
    }
});
</script>
<?php endif; ?>

<!-- Carga del componente de pie de página global -->
<?php include __DIR__ . '/../public/componentes/footer.php'; ?>