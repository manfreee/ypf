let timeoutMensaje = null;

function mostrarFlotante() {
    const flotante = document.querySelector('.flotante');
    if (!flotante) return;

    flotante.classList.toggle('oculto');

    const mensajeError = flotante.querySelector('.contenedor-texto');
    if (mensajeError) {
        mensajeError.textContent = '';
        mensajeError.style.display = 'none';
    }

    const inputCodigo = flotante.querySelector('input[name="codigo"]');
    if (inputCodigo && !flotante.classList.contains('oculto')) {
        inputCodigo.focus();
    }
}

function cerrarFlotante() {
    const flotante = document.querySelector('.flotante');
    if (flotante && !flotante.classList.contains('oculto')) {
        flotante.classList.add('oculto');
    }
}

function mostrarMensaje(elemento, mensaje, tipo = 'error') {
    if (!elemento) return;

    if (timeoutMensaje) {
        clearTimeout(timeoutMensaje);
    }

    elemento.textContent = mensaje;
    elemento.style.display = 'block';
    elemento.style.color = tipo === 'error' ? '#dc3545' : '#28a745';

    timeoutMensaje = setTimeout(() => {
        elemento.style.display = 'none';
    }, 5000);
}

// Delegación de clicks unificada
document.addEventListener('click', (e) => {
    const botonMostrar = e.target.closest('.btn-mostrar-flotante');
    if (botonMostrar) {
        e.preventDefault();
        mostrarFlotante();
        return;
    }

    const botonCancelar = e.target.closest('.btn-cancelar-modificacion');
    if (botonCancelar) {
        e.preventDefault();
        cerrarFlotante();
        return;
    }

    // Cerrar si hace click fuera del flotante abierto
    const flotante = document.querySelector('.flotante');
    if (flotante && !flotante.classList.contains('oculto') && !e.target.closest('.flotante')) {
        cerrarFlotante();
    }
});

// Cerrar con tecla Escape
document.addEventListener('keydown', (e) => {
    if (e.key === 'Escape') {
        cerrarFlotante();
    }
});

// Envío del formulario de agregar módulo (soporta Enter y click en submit)
document.addEventListener('submit', (e) => {
    const formAgregarModulo = e.target.closest('.form-agregar-modulo');
    if (!formAgregarModulo) return;

    e.preventDefault();
    const inputCodigo = formAgregarModulo.querySelector('input[name="codigo"]');
    const mensajeError = formAgregarModulo.querySelector('.contenedor-texto');
    const submitBtn = formAgregarModulo.querySelector('button[type="submit"]');

    if (!inputCodigo) return;

    const codigo = inputCodigo.value.trim();
    if (!codigo) {
        mostrarMensaje(mensajeError, 'El código no puede estar vacío', 'error');
        return;
    }

    const originalBtnText = submitBtn ? submitBtn.innerHTML : '';
    if (submitBtn) {
        submitBtn.disabled = true;
        submitBtn.innerHTML = '<span class="pequenio"><b class="color-blanco">Agregando...</b></span>';
    }

    const formData = new FormData(formAgregarModulo);
    formData.append('agregar-modulo', 'true');

    fetch(formAgregarModulo.action, {
        method: 'POST',
        body: formData,
        credentials: 'same-origin',
        headers: {
            'X-Requested-With': 'XMLHttpRequest'
        }
    })
    .then(response => {
        if (response.redirected) {
            window.location.href = response.url;
            return null;
        }
        return response.text();
    })
    .then(text => {
        if (text === null) return;

        const parser = new DOMParser();
        const doc = parser.parseFromString(text, 'text/html');
        const errorElement = doc.querySelector('.contenedor-texto');

        if (errorElement && errorElement.textContent.trim()) {
            mostrarMensaje(mensajeError, errorElement.textContent.trim(), 'error');
        } else {
            window.location.reload();
        }
    })
    .catch(error => {
        console.error('Error:', error);
        mostrarMensaje(mensajeError, 'Error al procesar la solicitud', 'error');
    })
    .finally(() => {
        if (submitBtn) {
            submitBtn.disabled = false;
            submitBtn.innerHTML = originalBtnText;
        }
    });
});