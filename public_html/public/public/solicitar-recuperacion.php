<?php
require_once __DIR__ . "/../../conexion.php";
$base = (strpos($_SERVER['SCRIPT_NAME'], '/ypf/public_html') !== false) ? '/ypf/public_html' : '';
define("CLAVE_SECRETA_RESET", "NecoTracking_2026_ClaveSuperSecreta!");

$mensaje_exito = "";
$mensaje_error = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $email = trim($_POST["email"] ?? "");

    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $mensaje_error = "Por favor, ingresa un correo electrónico válido.";
    } else {
        // Control antispam: 1 envío cada 5 minutos (300 seg) por correo
        $archivo_lock = sys_get_temp_dir() . "/reset_pass_" . md5($email) . ".lock";
        $tiempo_espera = 300;

        if (!file_exists($archivo_lock) || (time() - filemtime($archivo_lock)) >= $tiempo_espera) {
            $sql_user = "SELECT id_usuario, contrasena FROM usuarios WHERE email = ? LIMIT 1";
            $stmt_user = $conexion->prepare($sql_user);

            if ($stmt_user) {
                $stmt_user->bind_param("s", $email);
                $stmt_user->execute();
                $res_user = $stmt_user->get_result();

                if ($fila_user = $res_user->fetch_assoc()) {
                    $id_usuario  = $fila_user["id_usuario"];
                    $pass_actual = $fila_user["contrasena"];
                    $expira      = time() + 3600; // Válido por 1 hora

                    $datos = $id_usuario . "|" . $expira . "|" . $pass_actual;
                    $firma = hash_hmac("sha256", $datos, CLAVE_SECRETA_RESET);

                    $protocolo      = (!empty($_SERVER["HTTPS"]) && $_SERVER["HTTPS"] !== "off") ? "https" : "http";
                    $carpeta_actual = rtrim(dirname($_SERVER["PHP_SELF"]), "/\\");
                    $enlace         = "{$protocolo}://{$_SERVER['HTTP_HOST']}{$carpeta_actual}/restablecer.php?id={$id_usuario}&exp={$expira}&firma={$firma}";

                    $asunto  = "Recuperación de contraseña - NecoTracking";
                    $mensaje = "Hola,\n\n";
                    $mensaje .= "Recibimos una solicitud para restablecer la contraseña de tu cuenta.\n";
                    $mensaje .= "Ingresa al siguiente enlace para crear una nueva contraseña:\n\n";
                    $mensaje .= $enlace . "\n\n";
                    $mensaje .= "Este enlace es válido por 1 hora. Si no realizaste esta solicitud, ignora este mensaje.\n";
                    $mensaje .= "Fecha y hora: " . date("d/m/Y H:i:s");

                    $headers = "From: no-reply@necotracking.com.ar\r\n" .
                               "Content-Type: text/plain; charset=UTF-8\r\n";

                    if (mail($email, $asunto, $mensaje, $headers)) {
                        touch($archivo_lock);
                    }
                }
                $stmt_user->close();
            }
        }
        $mensaje_exito = "Si el correo está registrado, recibirás un enlace para restablecer tu contraseña.";
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <script src="https://code.iconify.design/iconify-icon/1.0.7/iconify-icon.min.js"></script>
    <title>NecoTracking</title>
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
                    <span class="texto grande color-blanco ethnocentric">Recuperar</span>
                    <span class="linea"></span>
                </div>
                <div class="fila">
                    <span class="linea"></span>
                    <span class="texto grande color-blanco ethnocentric">Contraseña</span>
                </div>
            </div>

            <form class="borde-redondeado shadow formulario form-iniciar-sesion" method="POST" action="solicitar-recuperacion.php">
                <h4 class="titulo-form color-primario nulshock">Recuperar contraseña</h4>

                <div class="form-cuerpo">
                    <p class="muy-pequenio gris-claro light-swiss">Ingresa tu correo electrónico y te enviaremos un enlace para restablecer tu clave.</p>

                    <div class="input-grupo">
                        <div class="contenedor-input">
                            <iconify-icon icon="mdi:email" class="input-icon color-primario icon-h6"></iconify-icon>
                            <input required placeholder="Correo electrónico" class="form-input" type="email" name="email" autocomplete="email" value="<?= htmlspecialchars($_POST['email'] ?? '') ?>" />
                        </div>
                    </div>
                </div>

                <div class="contenedor-texto" aria-live="polite">
                    <?php if (!empty($mensaje_error)): ?>
                        <p class="muy-pequenio negrita-swiss color-error"><?= htmlspecialchars($mensaje_error) ?></p>
                    <?php endif; ?>

                    <?php if (!empty($mensaje_exito)): ?>
                        <p class="muy-pequenio negrita-swiss color-exito"><?= htmlspecialchars($mensaje_exito) ?></p>
                    <?php endif; ?>
                </div>

                <button class="btn-primario btn-enviar" type="submit">
                    <span class="pequenio color-blanco negrita-swiss">Enviar enlace</span>
                </button>

                <div class="form-footer">
                    <a href="iniciar-sesion.php" class="pequenio iniciar-sesion-link">Volver al inicio de sesión</a>
                </div>
            </form>
        </div>
    </main>
</body>
</html>