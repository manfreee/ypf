<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

header('Content-Type: application/json; charset=utf-8');

$id_usuario = $_SESSION['id_usuario'] ?? null;
if (!$id_usuario) {
    http_response_code(401);
    echo json_encode(["error" => "No autorizado", "datos" => []]);
    exit;
}

include(__DIR__ . '/../../../conexion.php');

$id_modulo = filter_input(INPUT_GET, 'id_modulo', FILTER_VALIDATE_INT) ?? 0;
$limite = filter_input(INPUT_GET, 'limite', FILTER_VALIDATE_INT) ?? 20;

if ($limite <= 0 || $limite > 100) {
    $limite = 20;
}

if ($id_modulo > 0) {
    // Verifica que el módulo pertenezca al usuario logueado antes de devolver datos
    $query = "SELECT d.fecha_hora, d.energiaMax 
              FROM datos d
              INNER JOIN modulos m ON d.id_modulo = m.id_modulo
              WHERE d.id_modulo = ? AND m.id_usuario = ?
              ORDER BY d.fecha_hora DESC 
              LIMIT ?";

    $stmt = $conexion->prepare($query);
    if ($stmt) {
        $stmt->bind_param("iii", $id_modulo, $id_usuario, $limite);
        $stmt->execute();
        $res = $stmt->get_result();

        $datos = [];
        while ($fila = $res->fetch_assoc()) {
            $datos[] = [
                "fecha" => $fila['fecha_hora'],
                "hora"  => date("H:i:s", strtotime($fila['fecha_hora'])),
                "valor" => floatval($fila['energiaMax']) * 1000
            ];
        }

        $stmt->close();
        $datos = array_reverse($datos);

        echo json_encode(["datos" => $datos]);
        exit;
    }
}

echo json_encode(["datos" => []]);
exit;