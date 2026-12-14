<?php 
/*Procesa y finaliza la compra guardando los datos directamente en la base de datos dentro de una transacción SQL. Verifica sesión y carrito, calcula el total final del pedido (incluyendo envío e impuestos del 21%), registra la venta general en 'venta' y desglosa cada ítem en 'detalle_venta'. Una vez guardada la transacción, vacía el carrito y redirige directamente al perfil del usuario.*/

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$base = (strpos($_SERVER['SCRIPT_NAME'], '/ypf/public_html') !== false) ? '/ypf/public_html' : '';

// Verificar que el usuario esté autenticado en el sistema
if (!isset($_SESSION['id_usuario'])) {
    header("Location: " . $base . "/public/public/iniciar-sesion.php");
    exit;
}

// Redirigir a tienda.php si el carrito está vacío o no existe
if (empty($_SESSION['carrito'])) {
    header("Location: " . $base . "/public/public/tienda.php");
    exit;
}

// Conexión a la base de datos
include_once(__DIR__ . '/../../conexion.php');

// Lectura de los datos del usuario y del carrito desde la sesión
$carrito = $_SESSION['carrito'];
$id_usuario = $_SESSION['id_usuario'];

// Calcular el subtotal consultando los precios actuales de cada producto
$subtotal = 0;
foreach ($carrito as $item) {
    $stmt = $conexion->prepare("SELECT precio, precio_servicio FROM productos WHERE id_producto = ?");
    $stmt->bind_param("i", $item['id_producto']);
    $stmt->execute();
    $prod = $stmt->get_result()->fetch_assoc();
    $stmt->close();
    
    if ($prod) {
        $precio_item = $prod['precio'] * $item['cantidad'];
        if (!empty($item['incluir_servicio'])) {
            $precio_item += $prod['precio_servicio'];
        }
        $subtotal += $precio_item;
    }
}

// Definición de costo fijo de envío e impuestos (21%) para obtener el total general
$envio = 5000;
$impuestos = $subtotal * 0.21;
$total = $subtotal + $envio + $impuestos;

// Iniciar transacción de base de datos para garantizar integridad en los registros
$conexion->begin_transaction();

try {
    // 1. Insertar el registro de la orden general en la tabla 'venta'
    $stmt = $conexion->prepare("INSERT INTO venta (fecha_hora, id_usuario, total) VALUES (NOW(), ?, ?)");
    $stmt->bind_param("id", $id_usuario, $total);
    $stmt->execute();
    $id_venta = $conexion->insert_id;
    $stmt->close();
    
    // 2. Preparar inserción de cada producto en la tabla 'detalle_venta'
    $stmt_detalle = $conexion->prepare(
        "INSERT INTO detalle_venta (id_venta, id_producto, cantidad, precio_unitario, incluir_servicio, precio_servicio, subtotal, comprobante, verificado) 
         VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)"
    );
    
    // Preparar actualización de stock
    $stmt_stock = $conexion->prepare("UPDATE productos SET stock = stock - ? WHERE id_producto = ?");

    foreach ($carrito as $item) {
        $stmt_precio = $conexion->prepare("SELECT precio, precio_servicio FROM productos WHERE id_producto = ?");
        $stmt_precio->bind_param("i", $item['id_producto']);
        $stmt_precio->execute();
        $producto = $stmt_precio->get_result()->fetch_assoc();
        $stmt_precio->close();
        
        if (!$producto) continue;

        $precio_unitario = (float)$producto['precio'];
        $incluir_servicio = !empty($item['incluir_servicio']) ? 1 : 0;
        $precio_servicio = $incluir_servicio ? (float)$producto['precio_servicio'] : 0.00;
        
        $subtotal_detalle = ($precio_unitario * $item['cantidad']) + $precio_servicio;
        
        $comprobante = '';
        $verificado = 0;

        $stmt_detalle->bind_param(
            "iiididdsi", 
            $id_venta, 
            $item['id_producto'], 
            $item['cantidad'], 
            $precio_unitario, 
            $incluir_servicio, 
            $precio_servicio, 
            $subtotal_detalle, 
            $comprobante, 
            $verificado
        );
        $stmt_detalle->execute();

        // Actualizar stock disponible
        $stmt_stock->bind_param("ii", $item['cantidad'], $item['id_producto']);
        $stmt_stock->execute();
    }
    
    $stmt_detalle->close();
    $stmt_stock->close();
    
    // Confirmar y aplicar todos los cambios de la transacción
    $conexion->commit();
    
    // Vaciar el carrito de la sesión tras completar la compra con éxito
    $_SESSION['carrito'] = [];

    // Redirigir directamente al perfil del usuario en la pestaña "Mis pedidos"
    header("Location: " . $base . "/public/usuarios/perfil-usuario.php?seccion=pedidos");
    exit;
    exit;
    
} catch (Exception $e) {
    if (isset($conexion)) {
        $conexion->rollback();
    }
    error_log("Error al procesar la compra: " . $e->getMessage());
    die("Error al procesar el pedido. Por favor, intenta de nuevo o ponte en contacto con soporte.");
}
?>