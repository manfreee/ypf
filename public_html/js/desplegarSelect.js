document.addEventListener('DOMContentLoaded', () => {
    const contenedoresSelect = document.querySelectorAll('.contenedor-select');
    if (!contenedoresSelect.length) return;

    const cerrarTodos = (excepcion = null) => {
        contenedoresSelect.forEach(contenedor => {
            if (contenedor === excepcion) return;
            const contenido = contenedor.querySelector('.contenido-select');
            contenedor.classList.remove('mostrar-flex');
            if (contenido) {
                contenido.classList.remove('mostrar-flex');
                contenido.classList.add('oculto');
            }
        });
    };

    contenedoresSelect.forEach(contenedor => {
        const header = contenedor.querySelector('.header-select');
        const contenido = contenedor.querySelector('.contenido-select');
        if (!header || !contenido) return;

        const headerTexto = header.querySelector('p');
        const opciones = contenido.querySelectorAll('p');

        // Busca el botón desplegar dentro del padre inmediato o contenedor cercano
        const padre = contenedor.parentElement;
        const botonDesplegar = padre ? padre.querySelector('.desplegar-select') : document.querySelector('.desplegar-select');
        const botonCerrar = contenedor.querySelector('.cerrar-select');

        const abrirSelect = () => {
            cerrarTodos(contenedor);
            contenedor.classList.add('mostrar-flex');
            contenido.classList.remove('oculto');
            contenido.classList.add('mostrar-flex');
        };

        const cerrarSelect = () => {
            contenedor.classList.remove('mostrar-flex');
            contenido.classList.remove('mostrar-flex');
            contenido.classList.add('oculto');
        };

        header.addEventListener('click', e => {
            e.stopPropagation();
            const estaOculto = contenido.classList.contains('oculto');
            cerrarTodos(contenedor);
            if (estaOculto) {
                abrirSelect();
            } else {
                cerrarSelect();
            }
        });

        opciones.forEach(opcion => {
            opcion.addEventListener('click', e => {
                e.stopPropagation();
                if (headerTexto) {
                    headerTexto.textContent = opcion.textContent;
                }
                cerrarSelect();
            });
        });

        if (botonDesplegar) {
            botonDesplegar.addEventListener('click', e => {
                e.stopPropagation();
                abrirSelect();
            });
        }

        if (botonCerrar) {
            botonCerrar.addEventListener('click', e => {
                e.stopPropagation();
                cerrarSelect();
            });
        }
    });

    // Un solo listener global para click fuera y scroll
    document.addEventListener('click', e => {
        if (!e.target.closest('.contenedor-select') && !e.target.closest('.desplegar-select')) {
            cerrarTodos();
        }
    });

    window.addEventListener('scroll', () => cerrarTodos(), { passive: true });
});