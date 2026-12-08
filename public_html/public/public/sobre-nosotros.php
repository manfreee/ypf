<?php
$base = (strpos($_SERVER['SCRIPT_NAME'], '/ypf/public_html') !== false) ? '/ypf/public_html' : '';
include __DIR__ . '/componentes/header.php';
?>

<link rel="stylesheet" href="<?= $base ?>/css/sobre-nosotros.css">
<header class="header-sobre-nosotros">
    <div class="subtitulo">
        <div class="fila arriba">
            <span class="texto grande color-blanco ethnocentric">Sobre</span>
            <span class="linea"></span>
        </div>
        <div class="fila">
            <span class="texto grande color-blanco ethnocentric">Nosotros</span>
        </div>
    </div>
</header>

<!-- Resumen del equipo y explicación del proyecto educativo. -->
<section class="section-uno">
    <div class="contenedor-personas">
        <h5 class="color-primario nulshock">Detras Hay Un Gran Equipo De Trabajo</h5>
        <div class="contenedor-tarjetas">
            <div class="tarjeta borde-redondeado">
                <h6 class="color-blanco negrita-swiss">Personas que trabajaron</h6>
                <p class="color-blanco negrita-swiss grande nulshock">34</p>
            </div>

            <div class="tarjeta borde-redondeado">
                <h6 class="color-blanco negrita-swiss">Horas trabajadas</h6>
                <p class="color-blanco negrita-swiss grande nulshock">120</p>
            </div>

            <div class="tarjeta borde-redondeado">
                <h6 class="color-blanco negrita-swiss">Total de alumnos</h6>
                <p class="color-blanco negrita-swiss grande nulshock">30</p>
            </div>

            <div class="tarjeta borde-redondeado">
                <h6 class="color-blanco negrita-swiss">Total profesores</h6>
                <p class="color-blanco negrita-swiss grande nulshock">4</p>
            </div>
        </div>
    </div>

    <div class="contenedor-informacion borde-redondeado">
        <div class="cont-img borde-redondeado">
            <img src="<?= $base ?>/css/recursos/img/vista-aerea-de-necochea.webp">
        </div>

        <p class="pequenio justificado parrafo">Somos un equipo formado por tres Escuelas Técnicas de Necochea, unidas por un mismo
            objetivo: impulsar la innovación tecnológica y la transición energética.
        </p>

         <p class="pequenio justificado parrafo">
            En este proyecto integramos el trabajo conjunto de seis tecnicaturas: Programación, Multimedios, Electrónica,
            Maestro Mayor de Obras, Electromecánica y Energías Renovables. Cada una aporta su conocimiento para
            desarrollar soluciones tecnológicas reales y sustentables.
        </p>
    </div>
</section>

<!-- Información y especialidades de la Escuela Técnica N° 1. -->
<section class="section-escuela azul">
    <h1 class="nulshock media-negrita">Técnica N°1 Ing. Mario A. El Puerto</h1>
    <div class="contenedor-informacion">
        <div class="cont-img">
            <img src="<?= $base ?>/css/recursos/img/Tecnica-1.jpeg">
        </div>
        <div class="contenedor-desarrollo">
            <h4 class="rockstart media-negrita">Formación en Electrónica y Energías Renovables</h4>
            <p class="light-swiss justificado parrafo">
                La Escuela Técnica N.º 1 ofrece una formación en las especialidades de Electrónica y Energías
                Renovables.
            </p>

            <p class="light-swiss justificado parrafo">
                En Electrónica, los estudiantes trabajan con circuitos, automatización, control, instrumentación y
                mantenimiento de sistemas electrónicos.
                La tecnicatura en Energías Renovables se orienta al estudio, diseño y mantenimiento de sistemas solares,
                eólicos y otras fuentes limpias, fomentando la eficiencia energética y la innovación tecnológica.
                La institución se destaca por su enfoque práctico y su participación en proyectos vinculados al
                desarrollo sostenible.
            </p>
        </div>

    </div>
</section>

<!-- Información y especialidades de la Escuela Técnica N° 2. -->
<section class="section-escuela blanco">
    <h1 class="nulshock media-negrita">Técnica N°2 GRAL MARIANO NECOCHEA</h1>
    <div class="contenedor-informacion contrario">

        <div class="contenedor-desarrollo">
            <h4 class="rockstart media-negrita">Especialización en Construcciones, Electromecánica y Alimentación</h4>
            <p class="light-swiss justificado parrafo">La Escuela Técnica N.º 2 brinda tres trayectos técnicos: Maestro Mayor de Obras
                (Construcciones), Electromecánica y Alimentos.
                En este proyecto, se destacan las especialidades de Construcciones y Electromecánica.
            </p>
            <p class="light-swiss justificado parrafo">
                En Construcciones, los estudiantes adquieren conocimientos en diseño, cálculo estructural, dibujo técnico,
                materiales, dirección de obra y planificación de proyectos edilicios.
            </p>
            <p class="light-swiss justificado parrafo">
                En Electromecánica, se forman en sistemas mecánicos, eléctricos e industriales, abordando montaje,
                mantenimiento, máquinas, motores y procesos productivos.
                Ambas especialidades aportan una base fundamental para proyectos de infraestructura y desarrollo
                industrial.
            </p>
        </div>
        <div class="cont-img">
            <img src="<?= $base ?>/css/recursos/img/Tecnica-2.jpeg">
        </div>
    </div>
</section>

<!-- Información y especialidades de la Escuela Técnica N° 3. -->
<section class="section-escuela azul">
    <h1 class="nulshock media-negrita">Técnica N°3 NIKOLA TESLA</h1>
    <div class="contenedor-informacion">
        <div class="cont-img">
            <img src="<?= $base ?>/css/recursos/img/Tecnica-3.jpeg">
        </div>
        <div class="contenedor-desarrollo">
            <h4 class="rockstart media-negrita">Orientación en Programación y Multimedios</h4>
            <p class="light-swiss justificado parrafo">
                La Escuela Técnica N.º 3 se enfoca en las tecnicaturas de Programación y Multimedios.
            </p>
            <p class="light-swiss justificado parrafo">    
                En Programación, los estudiantes se forman en lógica computacional, desarrollo web, aplicaciones, bases
                de datos y software orientado a soluciones prácticas.
            </p>    
            <p class="light-swiss justificado parrafo">    
                La tecnicatura en Multimedios integra diseño digital, producción audiovisual, animación, edición y
                comunicación visual.
                Ambas orientaciones combinan creatividad y tecnología, aportando herramientas clave para proyectos
                digitales e interactivos.
            </p>
        </div>

    </div>
</section>


<!-- Descripción de la colaboración institucional con YPF y la UNAJ. -->
<section class="section-ypf">

    <div class="contenedor-desarrollo">
        <h1 class="nulshock media-negrita color-primario">PROYECTO EN COLABORACIÓN CON YPF Y LA UNAJ</h1>
        <p class="light-swiss justificado parrafo">
            Este proyecto fue desarrollado en colaboración con YPF como parte de una iniciativa
            orientada a la innovación tecnológica y la transición hacia energías más limpias.
            El trabajo conjunto permitió integrar conocimientos de distintas áreas técnicas para dar solución a
            problemas reales vinculados a la generación, monitoreo y optimización del uso energético.
        </p>
        <p class="light-swiss justificado parrafo">
            A través de esta articulación, los estudiantes aplicaron saberes prácticos, diseñaron prototipos funcionales
            y trabajaron con estándares industriales que enriquecen su formación profesional.
            La colaboración con YPF no solo fortaleció el aprendizaje técnico, sino que también impulsó el espíritu de
            investigación, el trabajo interdisciplinario y la creación de tecnologías con impacto comunitario.
        </p>
    </div>
    <div class="cont-img borde-redondeado">
        <img class="borde-redondeado" src="<?= $base ?>/css/recursos/img/ypf.jpeg">
    </div>
</section>

<section class="logos-integrantes">
    <div class="cont-img borde-redondeado">
        <img class="borde-redondeado logo-institucional" src="<?= $base ?>/css/recursos/img/Logo-ypf.webp">
    </div>

    <div class="cont-img borde-redondeado">
        <img class="borde-redondeado logo-institucional" src="<?= $base ?>/css/recursos/img/Logo-unaj.webp">
    </div>
    
    <div class="cont-img borde-redondeado">
        <img class="logo-tec3" src="<?= $base ?>/css/recursos/img/Logo-tecnica-3.png">
    </div>

    <div class="cont-img borde-redondeado">
        <img class="logo-tec1" src="<?= $base ?>/css/recursos/img/Logo-tecnica-1.jpeg">
    </div>

    <div class="cont-img borde-redondeado">
        <img class="logo-tec2" src="<?= $base ?>/css/recursos/img/Logo-tecnica-2.png">
    </div>
    

</section>
<?php include __DIR__ . '/componentes/footer.php'; ?>