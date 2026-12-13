const BASE_URL = window.location.pathname.includes('/ypf/public_html') ? '/ypf/public_html' : '';

document.addEventListener("DOMContentLoaded", () => {
    const contenedorConfiguracion = document.querySelector(".configuracion");
    const seccionEspecifica = document.querySelector(".seccion-configuracion-especifica");
    const seccionEleccion = document.querySelector(".seccion-configuracion-eleccion");

    const esMobile = () => window.innerWidth <= 768;

    let chartReporte = null;
    let datosReporteActual = [];
    let periodoActual = "diario";

    function inicializarVistaModulos() {
        // 1. Modal flotante para agregar módulo comprado
        const btnAbrir = seccionEspecifica.querySelector("#btnAbrirModalModulo");
        const btnCerrar = seccionEspecifica.querySelector("#btnCerrarModalModulo");
        const modal = seccionEspecifica.querySelector("#modalAgregarModulo");
        const formAgregar = seccionEspecifica.querySelector("#formAgregarModuloAjax");

        if (btnAbrir && modal) {
            btnAbrir.addEventListener("click", (e) => {
                e.preventDefault();
                modal.classList.remove("oculto");
            });
        }
        if (btnCerrar && modal) {
            btnCerrar.addEventListener("click", () => modal.classList.add("oculto"));
        }
        if (modal) {
            modal.addEventListener("click", (e) => {
                if (e.target === modal) modal.classList.add("oculto");
            });
        }

        if (formAgregar) {
            formAgregar.addEventListener("submit", async (e) => {
                e.preventDefault();
                const msgBox = seccionEspecifica.querySelector("#mensajeModalModulo");
                const formData = new FormData(formAgregar);
                formData.append("agregar-modulo", "1");

                try {
                    const resp = await fetch(`${BASE_URL}/public/usuarios/configuracion/modulos.php`, {
                        method: "POST",
                        headers: { "X-Requested-With": "XMLHttpRequest" },
                        body: formData
                    });
                    const res = await resp.json();
                    if (res.success) {
                        modal.classList.add("oculto");
                        cargarModuloSeccion(res.id_modulo);
                    } else if (msgBox) {
                        msgBox.textContent = res.mensaje || "No se pudo agregar el módulo.";
                        msgBox.style.display = "block";
                    }
                } catch (err) {
                    console.error("Error al agregar módulo:", err);
                }
            });
        }

        // 2. Panel de reportes tipo Excel (se abre solo al apretar "Ver Reportes")
        const panelReportes = seccionEspecifica.querySelector("#panelReportesExcel");
        if (!panelReportes) return;

        let idModuloActivo = 0;
        periodoActual = "diario";

        // Botón "Ver Reportes" dentro de cada módulo
        seccionEspecifica.querySelectorAll(".btn-ver-reportes").forEach(btnRep => {
            btnRep.addEventListener("click", (e) => {
                e.stopPropagation();
                const card = btnRep.closest(".modulo-card");
                if (!card) return;

                seccionEspecifica.querySelectorAll(".modulo-card").forEach(c => c.classList.remove("modulo-card-activa"));
                seccionEspecifica.querySelectorAll(".btn-ver-reportes").forEach(b => b.classList.remove("activo"));

                card.classList.add("modulo-card-activa");
                btnRep.classList.add("activo");

                idModuloActivo = parseInt(card.dataset.id, 10);
                panelReportes.dataset.moduloActivo = idModuloActivo;

                const titulo = seccionEspecifica.querySelector("#tituloModuloReporte");
                if (titulo) {
                    titulo.textContent = `Reportes de: ${card.dataset.nombre} (Serie: ${card.dataset.serie})`;
                }

                // Resetear pestaña activa a "Reporte Diario" al abrir un módulo
                periodoActual = "diario";
                seccionEspecifica.querySelectorAll(".excel-tab").forEach(t => {
                    t.classList.toggle("activo", t.dataset.periodo === "diario");
                });

                // Mostrar el panel de reportes y empujar el footer hacia abajo
                panelReportes.classList.remove("oculto");
                cargarDatosReporte(idModuloActivo, periodoActual);
                panelReportes.scrollIntoView({ behavior: "smooth", block: "nearest" });
            });
        });

        // Botón "Cerrar" del panel de reportes
        const btnCerrarPanel = seccionEspecifica.querySelector("#btnCerrarPanelReportes");
        if (btnCerrarPanel) {
            btnCerrarPanel.addEventListener("click", () => {
                panelReportes.classList.add("oculto");
                seccionEspecifica.querySelectorAll(".modulo-card").forEach(c => c.classList.remove("modulo-card-activa"));
                seccionEspecifica.querySelectorAll(".btn-ver-reportes").forEach(b => b.classList.remove("activo"));
                idModuloActivo = 0;
            });
        }

        // Pestañas tipo Excel: Diario, Semanal, Mensual, Anual
        seccionEspecifica.querySelectorAll(".excel-tab").forEach(tab => {
            tab.addEventListener("click", () => {
                if (!idModuloActivo) return;
                seccionEspecifica.querySelectorAll(".excel-tab").forEach(t => t.classList.remove("activo"));
                tab.classList.add("activo");
                periodoActual = tab.dataset.periodo;
                cargarDatosReporte(idModuloActivo, periodoActual);
            });
        });

        // Selector de variable a graficar
        const selectMetrica = seccionEspecifica.querySelector("#selectMetricaReporte");
        if (selectMetrica) {
            selectMetrica.addEventListener("change", () => {
                renderizarGrafico(datosReporteActual, selectMetrica.value);
            });
        }

        // Exportar tabla a Excel (.csv)
        const btnExportar = seccionEspecifica.querySelector("#btnExportarCSV");
        if (btnExportar) {
            btnExportar.addEventListener("click", () => {
                exportarTablaExcelCSV(datosReporteActual, periodoActual);
            });
        }
    }

    function cargarModuloSeccion(idModuloSeleccionado = 0) {
        const extra = idModuloSeleccionado ? `&id_modulo=${encodeURIComponent(idModuloSeleccionado)}` : '';
        fetch(`${BASE_URL}/public/usuarios/configuracion-eleccion.php?opcion=modulos${extra}`)
            .then(r => r.text())
            .then(html => {
                seccionEspecifica.innerHTML = html;
                inicializarVistaModulos();
            })
            .catch(console.error);
    }

    async function cargarDatosReporte(idModulo, periodo) {
        const tbody = seccionEspecifica.querySelector("#tbodyDatosExcel");
        if (tbody) {
            tbody.innerHTML = `<tr><td colspan="7" class="texto-centrado color-gris">Cargando reporte ${periodo}...</td></tr>`;
        }

        try {
            const url = `${BASE_URL}/public/usuarios/configuracion/modulos.php?ajax_reporte=1&id_modulo=${idModulo}&periodo=${encodeURIComponent(periodo)}`;
            const resp = await fetch(url);
            const text = await resp.text();
            const data = JSON.parse(text);

            datosReporteActual = data.registros || [];
            renderizarTablaExcel(datosReporteActual);

            const selectMetrica = seccionEspecifica.querySelector("#selectMetricaReporte");
            const metrica = selectMetrica ? selectMetrica.value : "potencia";
            renderizarGrafico(datosReporteActual, metrica);
        } catch (err) {
            console.error("Error cargando reporte:", err);
            if (tbody) {
                tbody.innerHTML = `<tr><td colspan="7" class="texto-centrado color-error">Error al obtener datos del reporte. Revisá la consola (F12).</td></tr>`;
            }
        }
    }

    function renderizarTablaExcel(registros) {
        const tbody = seccionEspecifica.querySelector("#tbodyDatosExcel");
        if (!tbody) return;

        if (!registros || registros.length === 0) {
            tbody.innerHTML = `<tr><td colspan="7" class="texto-centrado color-gris">No hay lecturas registradas para este período todavía.</td></tr>`;
            return;
        }

        tbody.innerHTML = registros.map(r => `
            <tr>
                <td><strong>${r.fecha_completa || r.etiqueta}</strong></td>
                <td>${r.voltaje} V</td>
                <td>${r.corriente} A</td>
                <td>${r.potencia} W</td>
                <td>${r.energia} kWh</td>
                <td>${r.angulo}°</td>
                <td>${r.lux} lux</td>
            </tr>
        `).join("");
    }

    function renderizarGrafico(registros, metrica) {
        const canvas = seccionEspecifica.querySelector("#graficoModuloReportes");
        if (!canvas || typeof Chart === "undefined") return;

        if (chartReporte) {
            chartReporte.destroy();
        }

        const configMetricas = {
            potencia:  { label: 'Potencia Promedio (W)',     color: '#004aad' },
            energia:   { label: 'Energía Generada (kWh)',    color: '#16a34a' },
            voltaje:   { label: 'Tensión Promedio (V)',      color: '#2563eb' },
            corriente: { label: 'Corriente Promedio (A)',    color: '#d97706' },
            angulo:    { label: 'Ángulo de Seguimiento (°)', color: '#7c3aed' },
            lux:       { label: 'Luminosidad (Lux)',         color: '#eab308' }
        };

        const info = configMetricas[metrica] || configMetricas.potencia;
        const labels = registros.map(r => r.etiqueta);
        const valores = registros.map(r => parseFloat(r[metrica]) || 0);

        chartReporte = new Chart(canvas.getContext("2d"), {
            type: (periodoActual === 'anual' || periodoActual === 'mensual') ? 'bar' : 'line',
            data: {
                labels: labels.length ? labels : ['Sin datos'],
                datasets: [{
                    label: info.label,
                    data: valores.length ? valores : [0],
                    borderColor: info.color,
                    backgroundColor: info.color + '26',
                    borderWidth: 2,
                    fill: true,
                    tension: 0.3,
                    borderRadius: 6
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: true,
                plugins: {
                    legend: { display: true, position: 'top' }
                },
                scales: {
                    y: { beginAtZero: true }
                }
            }
        });
    }

    function exportarTablaExcelCSV(registros, periodo) {
        if (!registros || registros.length === 0) {
            alert("No hay datos en este período para exportar.");
            return;
        }
        const encabezados = ["Fecha/Periodo", "Tension (V)", "Corriente (A)", "Potencia (W)", "Energia (kWh)", "Angulo (°)", "Lux"];
        const filas = registros.map(r => [
            `"${r.fecha_completa || r.etiqueta}"`,
            r.voltaje,
            r.corriente,
            r.potencia,
            r.energia,
            r.angulo,
            r.lux
        ].join(";"));

        const csvContent = "\uFEFF" + [encabezados.join(";"), ...filas].join("\n");
        const blob = new Blob([csvContent], { type: "text/csv;charset=utf-8;" });
        const url = URL.createObjectURL(blob);
        const link = document.createElement("a");
        link.href = url;
        link.download = `reporte_${periodo}_modulo.csv`;
        link.click();
        URL.revokeObjectURL(url);
    }

    // Botón volver en móvil (intacto)
    seccionEspecifica.addEventListener("click", (e) => {
        const btnVolver = e.target.closest(".volver-atras");
        if (!btnVolver) return;

        seccionEspecifica.classList.remove("activo");
        seccionEleccion.classList.remove("oculto");
        seccionEspecifica.innerHTML = "";
    });

    // Manejo de clics en el menú lateral (intacto)
    contenedorConfiguracion.addEventListener("click", (e) => {
        const item = e.target.closest(".eleccion-configuracion");
        if (!item) return;

        const opcion = item.dataset.configId;
        if (!opcion) return;

        document.querySelectorAll(".eleccion-configuracion").forEach(el =>
            el.classList.remove("seleccionado")
        );
        item.classList.add("seleccionado");

        seccionEspecifica.innerHTML = `<p class="pequenio color-gris">Cargando...</p>`;

        fetch(`${BASE_URL}/public/usuarios/configuracion-eleccion.php?opcion=${encodeURIComponent(opcion)}`)
            .then(r => r.text())
            .then(html => {
                seccionEspecifica.innerHTML = html;

                if (esMobile()) {
                    seccionEleccion.classList.add("oculto");
                    seccionEspecifica.classList.add("activo");

                    const contenedorInfo = seccionEspecifica.querySelector(".contenedor-informacion");
                    if (contenedorInfo) contenedorInfo.classList.remove("oculto");
                }

                if (opcion === "modulos") {
                    inicializarVistaModulos();
                }
            })
            .catch(err => {
                seccionEspecifica.innerHTML = `<p class="error">Error al cargar la sección.</p>`;
                console.error(err);
            });
    });

    // Carga la sección por defecto (solo desktop) (intacto)
    if (!esMobile()) {
        // Manejo de clics en el menú lateral
        contenedorConfiguracion.addEventListener("click", (e) => {
        const item = e.target.closest(".eleccion-configuracion");
        if (!item) return;

        const opcion = item.dataset.configId;
        if (!opcion) return;

        document.querySelectorAll(".eleccion-configuracion").forEach(el =>
            el.classList.remove("seleccionado")
        );
        item.classList.add("seleccionado");

        seccionEspecifica.innerHTML = `<p class="pequenio color-gris">Cargando...</p>`;

        fetch(`${BASE_URL}/public/usuarios/configuracion-eleccion.php?opcion=${encodeURIComponent(opcion)}`)
            .then(r => r.text())
            .then(html => {
                seccionEspecifica.innerHTML = html;

                if (opcion === "modulos") {
                    inicializarVistaModulos();
                }

                if (esMobile()) {
                    seccionEspecifica.scrollIntoView({ behavior: "smooth", block: "nearest" });
                }
            })
            .catch(err => {
                seccionEspecifica.innerHTML = `<p class="error">Error al cargar la sección.</p>`;
                console.error(err);
            });
    });

    // Cargar la sección "cuenta" por defecto en computadora y en teléfono
    fetch(`${BASE_URL}/public/usuarios/configuracion-eleccion.php?opcion=cuenta`)
        .then(r => r.text())
        .then(html => seccionEspecifica.innerHTML = html)
        .catch(console.error);
    }
});