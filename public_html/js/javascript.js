document.addEventListener('DOMContentLoaded', () => {
    const canvasGrafico = document.getElementById('miGrafico');
    if (!canvasGrafico) return; // Evita errores si el script se carga en otras páginas

    const BASE_URL = window.location.pathname.includes('/ypf/public_html') ? '/ypf/public_html' : '';
    const ctx = canvasGrafico.getContext('2d');

    const chart = new Chart(ctx, {
        type: 'line',
        data: {
            labels: [],
            datasets: [
                {
                    label: 'Tensión (V)',
                    data: [],
                    borderColor: 'red',
                    borderWidth: 1.5,
                    tension: 0.2,
                    fill: false
                },
                {
                    label: 'Corriente (A)',
                    data: [],
                    borderColor: 'blue',
                    borderWidth: 1.5,
                    tension: 0.2,
                    fill: false
                },
                {
                    label: 'Potencia (W)',
                    data: [],
                    borderColor: 'green',
                    borderWidth: 1.5,
                    tension: 0.2,
                    fill: false
                }
            ]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            animation: false,
            plugins: {
                legend: {
                    position: 'bottom',
                    labels: { boxWidth: 12, font: { size: 11 } }
                }
            },
            scales: {
                x: {
                    title: { display: true, text: 'Fecha/Hora', font: { size: 12 } },
                    ticks: { maxRotation: 45, minRotation: 45, font: { size: 10 } }
                },
                y: {
                    title: { display: true, text: 'Valor', font: { size: 12 } },
                    ticks: { font: { size: 10 } }
                }
            }
        }
    });

    const intervaloActualizacion = 5;
    let tiempoRestante = intervaloActualizacion;
    let cargando = false;

    async function actualizarDatos() {
        if (cargando) return;
        cargando = true;

        try {
            const respuesta = await fetch(`${BASE_URL}/datos_json.php`);
            if (!respuesta.ok) {
                throw new Error(`Error HTTP: ${respuesta.status}`);
            }
            const datos = await respuesta.json();

            if (!Array.isArray(datos)) {
                throw new Error('El formato de datos recibido no es un arreglo.');
            }

            chart.data.labels = datos.map(d => d.fecha_hora);
            chart.data.datasets[0].data = datos.map(d => Number(d.tension));
            chart.data.datasets[1].data = datos.map(d => Number(d.corriente));
            chart.data.datasets[2].data = datos.map(d => Number(d.potencia));
            chart.update();
        } catch (error) {
            console.error('Error al actualizar datos:', error);
        } finally {
            cargando = false;
        }
    }

    function iniciarContador() {
        const spanTiempo = document.getElementById('tiempo');
        if (spanTiempo) spanTiempo.textContent = tiempoRestante;

        setInterval(async () => {
            if (cargando) return; // Pausa el conteo mientras descarga

            tiempoRestante--;
            if (tiempoRestante <= 0) {
                await actualizarDatos();
                tiempoRestante = intervaloActualizacion;
            }
            if (spanTiempo) {
                spanTiempo.textContent = tiempoRestante;
            }
        }, 1000);
    }

    actualizarDatos().then(() => iniciarContador());
});