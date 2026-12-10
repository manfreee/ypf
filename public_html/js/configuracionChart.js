const BASE_URL = window.location.pathname.includes('/ypf/public_html') ? '/ypf/public_html' : '';

document.addEventListener("DOMContentLoaded", function () {
    const chartEl = document.querySelector("#chartDetallado");
    if (!chartEl) return;

    const datosIniciales = Array.isArray(window.datosDetallado) ? window.datosDetallado : [];

    const options = {
        chart: {
            type: 'bar',
            height: 300,
            animations: { enabled: true, dynamicAnimation: { speed: 500 } }
        },
        series: [{
            name: 'Energía Wh',
            data: datosIniciales.map(d => Number(d.valor))
        }],
        xaxis: {
            categories: datosIniciales.map(d => d.hora)
        },
        yaxis: {
            min: 0,
            softMax: 2
        },
        dataLabels: {
            enabled: true,
            formatter: (val) => Number(val).toFixed(2)
        },
        tooltip: {
            y: { formatter: (val) => Number(val).toFixed(2) + ' Wh' }
        },
        noData: {
            text: 'Sin registros disponibles para este módulo'
        }
    };

    const chart = new ApexCharts(chartEl, options);
    chart.render();

    if (!window.id_modulo || window.id_modulo <= 0) return;

    let actualizando = false;

    setInterval(async () => {
        if (actualizando) return;
        actualizando = true;

        try {
            const res = await fetch(`${BASE_URL}/public/usuarios/getUltimosRegistros.php?id_modulo=${window.id_modulo}&limite=20`);
            if (!res.ok) throw new Error(`Error HTTP: ${res.status}`);

            const data = await res.json();
            if (Array.isArray(data.datos)) {
                chart.updateOptions({
                    series: [{ name: 'Energía Wh', data: data.datos.map(d => Number(d.valor)) }],
                    xaxis: { categories: data.datos.map(d => d.hora) }
                });
            }
        } catch (e) {
            console.error("Error actualizando datos:", e);
        } finally {
            actualizando = false;
        }
    }, 10000);
});