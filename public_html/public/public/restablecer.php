<?php
require_once __DIR__ . "/../../conexion.php";
$base = (strpos($_SERVER['SCRIPT_NAME'], '/ypf/public_html') !== false) ? '/ypf/public_html' : '';
define("CLAVE_SECRETA_RESET", "NecoTracking_2026_ClaveSuperSecreta!");

$id_usuario    = $_GET["id"] ?? $_POST["id"] ?? "";
$expira        = $_GET["exp"] ?? $_POST["exp"] ?? "";
$firma         = $_GET["firma"] ?? $_POST["firma"] ?? "";
$token_valido  = false;
$mensaje_error = "";
$mensaje_exito = "";

// 1. Validar firma y expiración contra la columna 'contrasena'
if (!empty($id_usuario) && !empty($expira) && !empty($firma) && time() <= (int)$expira) {
    $sql = "SELECT contrasena FROM usuarios WHERE id_usuario = ? LIMIT 1";
    $stmt = $conexion->prepare($sql);
    $stmt->bind_param("i", $id_usuario);
    $stmt->execute();
    $res = $stmt->get_result();

    if ($fila = $res->fetch_assoc()) {
        $datos = $id_usuario . "|" . $expira . "|" . $fila["contrasena"];
        $firma_esperada = hash_hmac("sha256", $datos, CLAVE_SECRETA_RESET);

        if (hash_equals($firma_esperada, $firma)) {
            $token_valido = true;
        }
    }
    $stmt->close();
}

if (!$token_valido && $_SERVER["REQUEST_METHOD"] !== "POST") {
    $mensaje_error = "El enlace es inválido o ya ha expirado.";
}

// 2. Actualizar la columna 'contrasena' en la BD
if ($_SERVER["REQUEST_METHOD"] === "POST" && $token_valido) {
    $nueva_pass = $_POST["contrasena"] ?? "";

    if (strlen($nueva_pass) >= 8) {
        $pass_hash = password_hash($nueva_pass, PASSWORD_DEFAULT);

        $sql_update = "UPDATE usuarios SET contrasena = ? WHERE id_usuario = ?";
        $stmt_update = $conexion->prepare($sql_update);
        $stmt_update->bind_param("si", $pass_hash, $id_usuario);

        if ($stmt_update->execute()) {
            $mensaje_exito = "Contraseña actualizada correctamente. Ya puedes iniciar sesión.";
            $token_valido = false;
        } else {
            $mensaje_error = "Ocurrió un error al guardar la nueva contraseña.";
        }
        $stmt_update->close();
    } else {
        $mensaje_error = "La contraseña debe tener al menos 8 caracteres.";
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>NecoTracking</title>
    <script src="https://code.iconify.design/iconify-icon/1.0.7/iconify-icon.min.js"></script>
    <link rel="stylesheet" href="<?= $base ?>/css/general.css">
    <link rel="stylesheet" href="<?= $base ?>/css/autenticacion.css">
    <link rel="icon" type="image/x-icon" href="<?= $base ?>/css/recursos/logo/LOGO-DE-SOL-YPF-con-relleno.ico">
</head>
<body>
    <main>
        <div class="contenedor-principal">
            <div class="circulo uno"></div>
            <div class="circulo dos"></div>
            <a class="auth-home-link nulshock" href="<?= $base ?>/index.php">NecoTracking</a>

            <div class="contenedor-letras">
                <div class="fila">
                    <span class="texto grande color-blanco ethnocentric">Nueva</span>
                    <span class="linea"></span>
                </div>
                <div class="fila">
                    <span class="linea"></span>
                    <span class="texto grande color-blanco ethnocentric">Clave</span>
                </div>
            </div>

            <section class="borde-redondeado shadow formulario form-iniciar-sesion">
                <h4 class="titulo-form color-primario nulshock">Crear nueva contraseña</h4>

                <div class="form-cuerpo">
                    <div class="contenedor-texto" aria-live="polite">
                        <?php if (!empty($mensaje_error)): ?>
                            <p class="muy-pequenio negrita-swiss color-error"><?= htmlspecialchars($mensaje_error) ?></p>
                        <?php endif; ?>
                        <?php if (!empty($mensaje_exito)): ?>
                            <p class="muy-pequenio negrita-swiss color-exito"><?= htmlspecialchars($mensaje_exito) ?></p>
                        <?php endif; ?>
                    </div>

                    <?php if ($token_valido): ?>
                        <form method="POST" action="restablecer.php">
                            <input type="hidden" name="id" value="<?= htmlspecialchars($id_usuario) ?>">
                            <input type="hidden" name="exp" value="<?= htmlspecialchars($expira) ?>">
                            <input type="hidden" name="firma" value="<?= htmlspecialchars($firma) ?>">

                            <div class="input-grupo">
                                <div class="contenedor-input">
                                    <iconify-icon icon="fluent:password-16-filled" class="input-icon color-primario icon-h6"></iconify-icon>
                                    <input required placeholder="Nueva contraseña (mín. 8 caracteres)" class="form-input" type="password" name="contrasena" minlength="8" autocomplete="new-password" />
                                </div>
                            </div>

                            <button class="btn-primario btn-enviar" type="submit">
                                <span class="pequenio color-blanco negrita-swiss">Guardar contraseña</span>
                            </button>
                        </form>
                    <?php endif; ?>

                    <?php if (!empty($mensaje_exito)): ?>
                        <div class="form-footer">
                            <a href="iniciar-sesion.php" class="pequenio iniciar-sesion-link">Ir a iniciar sesión</a>
                        </div>
                    <?php else: ?>
                        <div class="form-footer">
                            <a href="iniciar-sesion.php" class="pequenio iniciar-sesion-link">Volver al inicio de sesión</a>
                        </div>
                    <?php endif; ?>
                </div>
            </section>
        </div>
    </main>
</body>
</html>