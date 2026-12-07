<?php
$base = (strpos($_SERVER['SCRIPT_NAME'], '/ypf/public_html') !== false) ? '/ypf/public_html' : '';
include __DIR__ . '/componentes/header.php';
?>

<link rel="stylesheet" href="<?= $base ?>/css/funcionamiento.css">

<!-- Presentación principal. -->
<header class="header-funcionamiento">
    <div class="cont-img">
        <img src="<?= $base ?>/css/recursos/img/panel-1.v4.png">
    </div>
    <div class="contenedor-textos">
        <p class="grande ethnocentric color-blanco titulo-principal">CONOCÉ LA ENERGÍA AZUL</p>
        <div class="contenedor-informacion">
            <p class="color-blanco nulshock">La energía azul combina innovación, sostenibilidad y control inteligente para gestionar tus módulos solares de forma eficiente y en tiempo real.</p>
            <p class="pequenio light-swiss color-blanco">Nuestro sistema analiza el rendimiento de tus paneles, detecta variaciones en la producción y te envía alertas automáticas ante cualquier cambio relevante. De esta manera, podés entender tu consumo, optimizar recursos y acompañar la transición energética desde un enfoque local y sustentable.</p>
        </div>
    </div>
</header>

<!-- Beneficios generales  -->
<section class="contenedor-informacion-general">
    <div class="contenedor-izquierda">
        <div class="borde-redondeado cont-img">
            <img class="borde-redondeado" src="<?= $base ?>/css/recursos/img/paneles-funcionamiento.jpg">
        </div>
        <div class="contenedor-texto">
            <p class="color-primario nulshock">BENEFICIOS DE LA ENERGIA RENOVABLE:</p>
            <ul class="contenedor-punteado">
                <li class="light-swiss">Reduce el consumo eléctrico tradicional, disminuyendo costos a mediano y largo plazo.</li>
                <li class="light-swiss">Aprovecha una fuente de energía renovable e inagotable, ideal para el clima de la costa.</li>
                <li class="light-swiss">Requiere poco mantenimiento, ya que los paneles trabajan de forma autónoma.</li>
                <li class="light-swiss">Aumenta la eficiencia energética del hogar o emprendimiento.</li>
                <li class="light-swiss">Contribuye al cuidado del ambiente, reduciendo la huella de carbono.</li>
            </ul>
        </div>
    </div>
    <div class="contenedor-derecha">

        <h6 class="nulshock">La energía solar no solo es una tendencia mundial: es una herramienta concreta para mejorar la calidad de vida, reducir gastos y fomentar un futuro más sustentable en nuestra región.</h6>
        <div class="contenedor-texto">
            <p class="color-primario nulshock">BENEFICIOS DE LA ENERGIA SOLAR:</p>
            <ul class="contenedor-punteado">
                <li class="light-swiss">Monitoreo permanente de cada módulo solar.</li>
                <li class="light-swiss">Alertas automáticas por e-mail ante fallas o desconexiones.</li>
                <li class="light-swiss">Historial detallado del rendimiento energético.</li>
                <li class="light-swiss">Mayor vida útil de los paneles gracias a la detección temprana de problemas.</li>
                <li class="light-swiss">Acceso desde cualquier dispositivo, en cualquier momento.</li>
            </ul>
        </div>

        <div class="borde-redondeado cont-img">
            <img class="borde-redondeado" src="<?= $base ?>/css/recursos/img/paneles-funcionamiento-2.jpg">
        </div>
    </div>
</section>

<!-- Características principales del módulo solar y de su funcionamiento. -->
<section class="section-descripcion-modulo">
    <div class="contenedor-izquierda">
        <div class="tarjeta">
            <p class="color-primario pequenio nulshock">Lectura en tiempo real
            </p>
            <p class="muy-pequenio light-swiss">Nuestro módulo registra tensión, corriente, temperatura y estado general del panel para obtener un diagnóstico completo de la instalación.</p>
        </div>
        <div class="tarjeta">
            <p class="color-primario pequenio nulshock">Comunicación segura
            </p>
            <p class="muy-pequenio light-swiss">Los datos se envían automáticamente al servidor, donde se procesan y actualizan para que el usuario tenga información precisa y confiable.</p>
        </div>
        <div class="tarjeta">
            <p class="color-primario pequenio nulshock">Alertas inteligentes
            </p>
            <p class="muy-pequenio light-swiss">Cuando el sistema detecta una anomalía (baja producción, desconexión o sobrecalentamiento) se genera un aviso inmediato al usuario.</p>
        </div>
    </div>
    <div class="contenedor-principal">
        <div class="cont-img">
            <img src="<?= $base ?>/css/recursos/img/panel-1.v3.png">
        </div>
    </div>
    <div class="contenedor-derecha">
        <div class="tarjeta">
            <p class="color-primario pequenio nulshock">Eficiencia energética aumentada
            </p>
            <p class="muy-pequenio light-swiss">El análisis constante permite mejorar el aprovechamiento de la energía solar y evitar pérdidas.</p>
        </div>
        <div class="tarjeta">
            <p class="color-primario pequenio nulshock">Tecnología local
            </p>
            <p class="muy-pequenio light-swiss">Desarrollado en Necochea, logrando combinar simplicidad, utilidad y accesibilidad para acompañar el avance de las energías renovables en la región.</p>

        </div>
        <div class="tarjeta">
            <p class="color-primario pequenio nulshock">Instalación simple
            </p>
            <p class="muy-pequenio light-swiss">El módulo está diseñado para integrarse fácilmente con instalaciones solares domiciliarias o comerciales.</p>
        </div>
    </div>

</section>

<!-- Funciones disponibles desde la plataforma web. -->
<section class="sitio-web">
    <div class="subtitulo">
        <p class="texto grande nulshock media-negrita color-secundario">Monitoreo por sitio web</p>
        <p>Desde nuestra plataforma online podés consultar toda la información de tus módulos, configurar sensores y revisar el historial energético de cada instalación. Todo en un entorno claro, seguro y fácil de usar.</p>
    </div>
    <div class="contenedor-informacion">
        <!-- Cards que describen una acción o la información disponible para el usuario. -->
        <div class="contenedor-izquierda">
            <div class="tarjeta">
                <iconify-icon icon="solar:cloud-download-bold" class="icon color-blanco icon-h3"></iconify-icon>
                <div class="tarjeta-texto">
                    <p class="media-negrita nulshock color-secundario pequenio">Estado de tu modulo a un solo click</p>
                    <p class="pequenio light-swiss">Consultá el estado actual de tu instalación solar en tiempo real, con datos claros de rendimiento y alertas activas.</p>
                </div>
            </div>
            <div class="tarjeta">
                <iconify-icon icon="material-symbols-light:mobile-2" class="icon color-blanco icon-h3"></iconify-icon>
                <div class="tarjeta-texto">
                    <p class="media-negrita nulshock color-secundario pequenio">Configuración total</p>
                    <p class="pequenio light-swiss">Accedé a una sección diseñada para personalizar usuario o agregar modulos.
                    </p>
                </div>
            </div>
            <div class="tarjeta">
                <iconify-icon icon="streamline:cloud-check-solid" class="icon color-blanco icon-h3"></iconify-icon>
                <div class="tarjeta-texto">
                    <p class="media-negrita nulshock color-secundario pequenio">Control de todos tus Modulos</p>
                    <p class="pequenio light-swiss">Si tenés varios módulos instalados, podés verlos en una sola pantalla y supervisar el estado de cada uno de forma centralizada.</p>
                </div>
            </div>
        </div>
        <div class="cont-img">
            <img src="<?= $base ?>/css/recursos/img/Group 9.png">
        </div>
    </div>
</section>

<!-- Inlcuir el footer-->
<?php include __DIR__ . '/componentes/footer.php'; ?>