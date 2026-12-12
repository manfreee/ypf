<?php
require_once __DIR__ . '/../../../conexion.php';
require_once __DIR__ . '/../../public/funciones/session.php';
require_once __DIR__ . '/modulo-funciones.php';

$base = (strpos($_SERVER['SCRIPT_NAME'], '/ypf/public_html') !== false) ? '/ypf/public_html' : '';

if (!isset($_SESSION['id_usuario'])) {
    header('Location: ' . $base . '/public/public/iniciar-sesion.php');
    exit();
}

$usuario_id = (int)$_SESSION['id_usuario'];
$id_modulo = isset($_GET['id_modulo']) ? (int)$_GET['id_modulo'] : 0;

if ($id_modulo > 0 && verificarPropiedadModulo($conexion, $id_modulo, $usuario_id)) {
    $conexion->begin_transaction();
    try {
        // Limpiar tablas hijas dependientes del módulo para respetar las FK de la BD
        $tablas_hijas = ['datos', 'promedio_diario', 'promedio_semanal', 'promedio_mensual'];
        foreach ($tablas_hijas as $tabla) {
            $stmt_del = $conexion->prepare("DELETE FROM $tabla WHERE id_modulo = ?");
            $stmt_del->bind_param("i", $id_modulo);
            $stmt_del->execute();
            $stmt_del->close();
        }

        // Eliminar el módulo del usuario
        $stmt_mod = $conexion->prepare("DELETE FROM modulos WHERE id_modulo = ? AND id_usuario = ?");
        $stmt_mod->bind_param("ii", $id_modulo, $usuario_id);
        $stmt_mod->execute();
        $stmt_mod->close();

        $conexion->commit();
    } catch (Exception $e) {
        $conexion->rollback();
    }
}

header('Location: ' . $base . '/public/usuarios/perfil-usuario.php?seccion=modulos');
exit();