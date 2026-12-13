<?php 
    $base = (strpos($_SERVER['SCRIPT_NAME'], '/ypf/public_html') !== false) ? '/ypf/public_html' : ''; 
?>
<link rel="stylesheet" href="<?= $base ?>/css/footer.css?v=3">
<footer class="footer">
    <div class="contenedor-informacion-footer">
        <div class="contenedor-media">
            <a class="logo" href="<?= $base ?>/index.php">
                <img src="<?= $base ?>/css/recursos/img/logo-footer-blanco.png?v=2" alt="logo NecoTracking">
            </a>
            <div class="contenedor-informacion">
                <p><b class="color-blanco">Navegación rapida</b></p>
                <ul class="navegacion">
                    <li><a class="pequenio light" href="<?= $base ?>/index.php">Inicio</a></li>
                    <li><a class="pequenio light" href="<?= $base ?>/public/public/funcionamiento.php">Funcionamiento</a></li>
                    <li><a class="pequenio light" href="<?= $base ?>/public/public/tienda.php">Comprar Modulo</a></li>
                    <li><a class="pequenio light" href="<?= $base ?>/public/public/sobre-nosotros.php">Sobre nosotros</a></li>
                    <li><a class="pequenio light" href="<?= $base ?>/public/public/iniciar-sesion.php">Iniciar sesión</a></li>
                    <li><a class="pequenio light" href="<?= $base ?>/public/public/registrarse.php">Registrarse</a></li>
                </ul>
            </div>

            <div class="contenedor-informacion">
                <p><b class="color-blanco">Contacto</b></p>
                <ul class="contacto">
                    <li>
                        <iconify-icon icon="ic:round-email" class="color-blanco icon-h6"></iconify-icon>
                        <span class="pequenio light"> necoTrackingpreguntas@gmail.com</span>
                    </li>
                    <!-- <li><iconify-icon icon="mingcute:phone-fill" class="color-blanco icon-h6"></iconify-icon>
                        <span class="pequenio light">+54 9 3045 405703</span>
                    </li> -->
                    <li><iconify-icon icon="mingcute:location-fill" class="color-blanco icon-h6"></iconify-icon>
                        <span class="pequenio light">Argentina, Buenos Aires, Necochea</span>
                    </li>
                </ul>
            </div>

            <div class="contenedor-informacion">
                <p><b class="color-blanco">Redes Sociales</b></p>
                <ul class="redes-sociales">
                    <li>
                        <a href="https://www.instagram.com/neco.tracking?utm_source=ig_web_button_share_sheet&bqrl=ZDNlZDc0MzIxNw==">
                            <iconify-icon icon="ri:instagram-fill" class="color-blanco icon-h6"></iconify-icon>
                        </a>
                    </li>
                </ul>
            </div>
        </div>
    </div>
    <h6 class="pequenio copy"><b class="color-blanco">Funcionamiento del servidor y sitio desarrollado por estudiantes de 7° año de la tecnicatura en Programación. <br> © Copyright 2025. Todos los derechos reservados | NecoTracking ©</b></h6>
</footer>
</main>
</body>
</html>