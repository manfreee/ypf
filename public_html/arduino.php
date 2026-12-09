<?php
header('Content-Type: application/json; charset=utf-8');
require_once __DIR__ . '/conexion.php'; // conexión MySQLi

// Leer el JSON que envía el Arduino
$json = file_get_contents("php://input");
$data = json_decode($json, true);

if (!is_array($data) || !isset($data["id_modulo"])) {
    http_response_code(400);
    echo json_encode(["error" => "JSON inválido o incompleto", "recibido" => $json]);
    exit;
}

$campos = [
    "ID_MODULO" => $data['id_modulo'] ?? null,
    "CORRIENTE_MAX" => $data["CORRIENTE_MAX"] ?? null,
    "VOLTAJE_MAX" => $data["VOLTAJE_MAX"] ?? null,
    "ENERGIA_MAX" => $data["ENERGIA_MAX"] ?? null,
    "POTENCIA_MAX" => $data["POTENCIA_MAX"] ?? null,
    "LUX_MAX" => $data["LUX_MAX"] ?? null,
    "ANGULO_MAX" => $data["ANGULO_MAX"] ?? null,
    "ALARMA_VIENTO" => $data["ALARMA_VIENTO"] ?? null,
    "TEMP_INT" => $data["TEMP_INT"] ?? null,
    "HUM_INT" => $data["HUM_INT"] ?? null,
    "TEMP_SEN" => $data["TEMP_SEN"] ?? null,
    "HUM_SEN" => $data["HUM_SEN"] ?? null,
    "RESPALDO_BAT" => $data["RESPALDO_BAT"] ?? null
];

// Validar que ninguno de los campos falte (sea null)
foreach ($campos as $campo => $valor) {
    if ($valor === null) {
        http_response_code(400);
        echo json_encode([
            "error" => "Campo obligatorio faltante en el JSON",
            "campo" => $campo
        ]);
        exit;
    }
}

// Validar los rangos numéricos sobre el mismo array $campos
$rangos = [
    "CORRIENTE_MAX" => [0, 10],
    "VOLTAJE_MAX" => [0, 50],
    "ENERGIA_MAX" => [0, 50],
    "POTENCIA_MAX" => [0, 50],
    "LUX_MAX" => [0, 65535],
    "ANGULO_MAX" => [0, 360]
];

foreach ($rangos as $campo => $rango) {
    if (!isset($data[$campo]) || !is_numeric($data[$campo])) {
        http_response_code(400);
        echo json_encode(["error" => "Campo numérico obligatorio faltante o inválido", "campo" => $campo]);
        exit;
    }

    $valor = (float) $data[$campo];
    if (!is_finite($valor) || $valor < $rango[0] || $valor > $rango[1]) {
        http_response_code(400);
        echo json_encode([
            "error" => "Valor fuera de rango",
            "campo" => $campo,
            "rango" => $rango
        ]);
        exit;
    }
}

if (floor((float) $data["LUX_MAX"]) != (float) $data["LUX_MAX"]) {
    http_response_code(400);
    echo json_encode(["error" => "LUX_MAX debe ser un número entero"]);
    exit;
}

if (!is_bool($campos["ALARMA_VIENTO"])) {
    http_response_code(400);
    echo json_encode(["error" => "ALARMA_VIENTO debe ser booleano (true/false)"]);
    exit;
}

$campos_texto = ["TEMP_INT", "HUM_INT", "TEMP_SEN", "HUM_SEN", "RESPALDO_BAT"];
foreach ($campos_texto as $campo) {
    if (!is_string($campos[$campo]) || trim($campos[$campo]) === "") {
        http_response_code(400);
        echo json_encode(["error" => "El campo debe ser texto válido", "campo" => $campo]);
        exit;
    }
}

if (!isset($conexion) || !$conexion) {
    echo json_encode(["error" => "Conexión a la base de datos no disponible"]);
    exit;
}

// Mapear los nombres del JSON a los campos usados por la base de datos
$id_modulo = intval($data["id_modulo"]);
$voltaje = (float) $data["VOLTAJE_MAX"];
$corriente = (float) $data["CORRIENTE_MAX"];
$potencia = (float) $data["POTENCIA_MAX"];
$energia = (float) $data["ENERGIA_MAX"];
$angulo = (int) $data["ANGULO_MAX"];
$lux = (int) $data["LUX_MAX"];
$alarma_viento = (bool) $campos["ALARMA_VIENTO"];
$temp_int = $campos["TEMP_INT"];
$hum_int = $campos["HUM_INT"];
$temp_sen = $campos["TEMP_SEN"];
$hum_sen = $campos["HUM_SEN"];
$respaldo_bat = $campos["RESPALDO_BAT"];

//Verificación de alertas
$alertas = [];

// Alarma de viento (verdadero o 1)
if ($alarma_viento === true || $alarma_viento === 1) {
    $alertas[] = "⚠️ Alarma de Viento activada (posible movimiento del panel).";
}

// Temperatura interior y de sensores (> 45° o estado "Inestable")
if (strcasecmp($temp_int, "Inestable") === 0 || (is_numeric($temp_int) && (float)$temp_int > 45)) {
    $alertas[] = "🌡️ Temperatura Interior crítica (> 45°C): " . $temp_int;
}
if (strcasecmp($temp_sen, "Inestable") === 0 || (is_numeric($temp_sen) && (float)$temp_sen > 45)) {
    $alertas[] = "🌡️ Temperatura Caja de Sensores crítica (> 45°C): " . $temp_sen;
}

// Humedad interior y de sensores (> 60% o estado "Inestable")
if (strcasecmp($hum_int, "Inestable") === 0 || (is_numeric($hum_int) && (float)$hum_int > 60)) {
    $alertas[] = "💧 Humedad Interior crítica (> 60%): " . $hum_int;
}
if (strcasecmp($hum_sen, "Inestable") === 0 || (is_numeric($hum_sen) && (float)$hum_sen > 60)) {
    $alertas[] = "💧 Humedad Caja de Sensores crítica (> 60%): " . $hum_sen;
}

// Si se disparó al menos una alerta
if (!empty($alertas)) {
    // Control antispam: esperar 15 min (900 seg) entre correos del mismo módulo
    $archivo_lock = sys_get_temp_dir() . "/alerta_modulo_" . $id_modulo . ".lock";
    $tiempo_espera = 900; 

    if (!file_exists($archivo_lock) || (time() - filemtime($archivo_lock)) >= $tiempo_espera) {
        
        // Obtener el email del dueño del módulo desde la BD
        $sql_user = "SELECT u.email 
                     FROM usuarios u 
                     INNER JOIN modulos m ON u.id_usuario = m.id_usuario 
                     WHERE m.id_modulo = ? LIMIT 1";
        $stmt_user = $conexion->prepare($sql_user);
        
        if ($stmt_user) {
            $stmt_user->bind_param("i", $id_modulo);
            $stmt_user->execute();
            $res_user = $stmt_user->get_result();

            if ($fila_user = $res_user->fetch_assoc()) {
                $email_destino = $fila_user["email"];
                $asunto = "Alerta en Módulo Solar #" . $id_modulo;
                
                $mensaje = "Se han detectado las siguientes alertas en el módulo #" . $id_modulo . ":\n\n";
                $mensaje .= implode("\n", $alertas) . "\n\n";
                $mensaje .= "Estado de batería de respaldo: " . $respaldo_bat . "\n";
                $mensaje .= "Fecha y hora: " . date("d/m/Y H:i:s");

                $headers = "From: no-reply@necotracking.com.ar\r\n" .
                           "Content-Type: text/plain; charset=UTF-8\r\n";

                if (mail($email_destino, $asunto, $mensaje, $headers)) {
                    touch($archivo_lock); // Actualiza la marca de tiempo del último envío
                }
            }
            $stmt_user->close();
        }
    }
}

echo json_encode([
    "status"  => "OK",
    "mensaje" => "Datos procesados",
    "campos"  => $campos
]);

// Insertar nuevo dato (Consulta preparada)
$sql_insert = "INSERT INTO datos (voltajeMax, corrienteMax, potenciaMax, energiaMax, anguloMax, luxMax, id_modulo) 
               VALUES (?, ?, ?, ?, ?, ?, ?)";
$stmt_insert = $conexion->prepare($sql_insert);
$stmt_insert->bind_param("ddddiii", $voltaje, $corriente, $potencia, $energia, $angulo, $lux, $id_modulo);

if (!$stmt_insert->execute()) {
    echo json_encode(["error" => "Error al insertar en datos: " . $stmt_insert->error]);
    $stmt_insert->close();
    exit;
}
$stmt_insert->close();

// Contar registros actuales (Consulta preparada)
$sql_count = "SELECT COUNT(*) AS cantidad FROM datos WHERE id_modulo = ?";
$stmt_count = $conexion->prepare($sql_count);
$stmt_count->bind_param("i", $id_modulo);
$stmt_count->execute();
$res_count = $stmt_count->get_result();
$cantidad = intval($res_count->fetch_assoc()["cantidad"]);
$stmt_count->close();

// Límite de registros diarios
$limite_prueba = 8640;

if ($cantidad >= $limite_prueba) {
    // Calcular promedio diario (Consulta preparada)
    $sql_prom="SELECT 
                    AVG(voltajeMax) AS voltaje_prom,
                    AVG(corrienteMax) AS corriente_prom,
                    AVG(potenciaMax) AS potencia_prom,
                    AVG(energiaMax) AS energia_prom,
                    AVG(anguloMax) AS angulo_prom,
                    AVG(luxMax) AS lux_prom
                FROM datos
                WHERE id_modulo = ?";
    $stmt_prom = $conexion->prepare($sql_prom);
    $stmt_prom->bind_param("i", $id_modulo);
    $stmt_prom->execute();
    $r = $stmt_prom->get_result()->fetch_assoc();
    $stmt_prom->close();

    // Insertar en promedio_diario (Consulta preparada)
    $sql_insert_prom = "INSERT INTO promedio_diario (voltajeMax, corrienteMax, potenciaMax, energiaMax, anguloMax, luxMax, id_modulo)
                        VALUES (?, ?, ?, ?, ?, ?, ?)";
    $stmt_insert_prom = $conexion->prepare($sql_insert_prom);
    //$lux_prom_int = intval(round($r['lux_prom']));
    $stmt_insert_prom->bind_param(
        /*"dddddii"*/ "ddddddd", 
        $r['voltaje_prom'], 
        $r['corriente_prom'], 
        $r['potencia_prom'], 
        $r['energia_prom'], 
        $r['angulo_prom'], 
        $r['lux_prom'],
        //$intensidad_prom_int, 
        $id_modulo
    );
    
    if (!$stmt_insert_prom->execute()) {
        echo json_encode(["error" => "Error al guardar promedio diario: " . $stmt_insert_prom->error]);
        $stmt_insert_prom->close();
        exit;
    }
    $stmt_insert_prom->close();

    // Limpiar tabla datos (Consulta preparada)
    $stmt_del_datos = $conexion->prepare("DELETE FROM datos WHERE id_modulo = ?");
    $stmt_del_datos->bind_param("i", $id_modulo);
    $stmt_del_datos->execute();
    $stmt_del_datos->close();
}

// Contar días registrados en promedio_diario (Consulta preparada)
$stmt_count_d = $conexion->prepare("SELECT COUNT(*) AS dias FROM promedio_diario WHERE id_modulo = ?");
$stmt_count_d->bind_param("i", $id_modulo);
$stmt_count_d->execute();
$dias = intval($stmt_count_d->get_result()->fetch_assoc()["dias"]);
$stmt_count_d->close();

// Si hay 7 días → crear promedio semanal
if ($dias >= 7) {
    $sql_prom_sem = "SELECT 
                        AVG(voltajeMax) AS voltaje_prom,
                        AVG(corrienteMax) AS corriente_prom,
                        AVG(potenciaMax) AS potencia_prom,
                        AVG(energiaMax) AS energia_prom,
                        AVG(anguloMax) AS angulo_prom,
                        AVG(luxMax) AS lux_prom
                    FROM promedio_diario
                    WHERE id_modulo = ?";
    $stmt_sem = $conexion->prepare($sql_prom_sem);
    $stmt_sem->bind_param("i", $id_modulo);
    $stmt_sem->execute();
    $s = $stmt_sem->get_result()->fetch_assoc();
    $stmt_sem->close();

    // Insertar en promedio_semanal (Consulta preparada)
    $sql_insert_sem = "INSERT INTO promedio_semanal (voltajeMax, corrienteMax, potenciaMax, energiaMax, anguloMax, luxMax, id_modulo)
                       VALUES (?, ?, ?, ?, ?, ?, ?)";
    $stmt_insert_sem = $conexion->prepare($sql_insert_sem);
    //$intensidad_sem_int = intval(round($s['intensidad_prom']));
    $stmt_insert_sem->bind_param(
        /*"dddddii",*/ "ddddddd", 
        $s['voltaje_prom'], 
        $s['corriente_prom'], 
        $s['potencia_prom'], 
        $s['energia_prom'], 
        $s['angulo_prom'], 
        $s['lux_prom'],
        //$intensidad_sem_int, 
        $id_modulo
    );
    $stmt_insert_sem->execute();
    $stmt_insert_sem->close();

    // Limpiar promedios diarios (Consulta preparada)
    $stmt_del_diario = $conexion->prepare("DELETE FROM promedio_diario WHERE id_modulo = ?");
    $stmt_del_diario->bind_param("i", $id_modulo);
    $stmt_del_diario->execute();
    $stmt_del_diario->close();
}

// Contar semanas registradas
$stmt_count_s = $conexion->prepare("SELECT COUNT(*) AS semanas FROM promedio_semanal WHERE id_modulo = ?");
$stmt_count_s->bind_param("i", $id_modulo);
$stmt_count_s->execute();
$semanas = intval($stmt_count_s->get_result()->fetch_assoc()["semanas"]);
$stmt_count_s->close();

// Calcular cuántas semanas tiene el mes actual
$anio = date("Y");
$mes = date("m");
$dias_mes = cal_days_in_month(CAL_GREGORIAN, $mes, $anio);
$semanas_mes = ceil($dias_mes / 7);

// Si completó el mes → crear promedio mensual
if ($semanas >= $semanas_mes) {
    $sql_prom_mes = "SELECT 
                        AVG(voltajeMax) AS voltaje_prom,
                        AVG(corrienteMax) AS corriente_prom,
                        AVG(potenciaMax) AS potencia_prom,
                        AVG(energiaMax) AS energia_prom,
                        AVG(anguloMax) AS angulo_prom,
                        AVG(luxMax) AS lux_prom
                    FROM promedio_semanal
                    WHERE id_modulo = ?";
    $stmt_mes = $conexion->prepare($sql_prom_mes);
    $stmt_mes->bind_param("i", $id_modulo);
    $stmt_mes->execute();
    $m = $stmt_mes->get_result()->fetch_assoc();
    $stmt_mes->close();

    $sql_insert_mes = "INSERT INTO promedio_mensual (voltajeMax, corrienteMax, potenciaMax, energiaMax, anguloMax, luxMax, id_modulo)
                    VALUES (?, ?, ?, ?, ?, ?, ?)";
    $stmt_insert_mes = $conexion->prepare($sql_insert_mes);
    //$intensidad_mes_int = intval(round($m['intensidad_prom']));
    $stmt_insert_mes->bind_param(
        "ddddddi",
        $m['voltaje_prom'],
        $m['corriente_prom'],
        $m['potencia_prom'],
        $m['energia_prom'],
        $m['angulo_prom'],
        $m['lux_prom'],
        //$intensidad_mes_int,
        $id_modulo
    );
    $stmt_insert_mes->execute();
    $stmt_insert_mes->close();

    // Limpiar promedios semanales
    $stmt_del_sem = $conexion->prepare("DELETE FROM promedio_semanal WHERE id_modulo = ?");
    $stmt_del_sem->bind_param("i", $id_modulo);
    $stmt_del_sem->execute();
    $stmt_del_sem->close();
    }

// Reportar estado (Consultas preparadas)
$stmt_cd = $conexion->prepare("SELECT COUNT(*) AS c FROM promedio_diario WHERE id_modulo = ?");
$stmt_cd->bind_param("i", $id_modulo);
$stmt_cd->execute();
$count_d = intval($stmt_cd->get_result()->fetch_assoc()["c"]);
$stmt_cd->close();

$stmt_cs = $conexion->prepare("SELECT COUNT(*) AS c FROM promedio_semanal WHERE id_modulo = ?");
$stmt_cs->bind_param("i", $id_modulo);
$stmt_cs->execute();
$count_s = intval($stmt_cs->get_result()->fetch_assoc()["c"]);
$stmt_cs->close();

$stmt_cm = $conexion->prepare("SELECT COUNT(*) AS c FROM promedio_mensual WHERE id_modulo = ?");
$stmt_cm->bind_param("i", $id_modulo);
$stmt_cm->execute();
$count_m = intval($stmt_cm->get_result()->fetch_assoc()["c"]);
$stmt_cm->close();

echo json_encode([
    "status" => "OK",
    "mensaje" => "Promedios procesados",
    "registros" => [
        "datos" => 0,
        "diarios" => $count_d,
        "semanales" => $count_s,
        "mensuales" => $count_m
    ]
]);

if (isset($conexion)) {
    $conexion->close();
}
?>