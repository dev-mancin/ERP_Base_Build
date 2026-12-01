/* Panel de control: widgets reordenables, redimensionables y graficos configurables. */
(function () {
    'use strict';

    var dash = document.getElementById('dash');
    var grid = document.getElementById('dashGrid');
    var store = document.getElementById('widgetStore');
    var tray = document.getElementById('trayList');
    var datosEl = document.getElementById('dashData');
    if (!dash || !grid || !store || !datosEl) { return; }

    var datos = JSON.parse(datosEl.textContent);
    var CLAVE = 'ferre:panel:v2:' + datos.usuario;
    var ETIQUETAS_ANCHO = { '3': '1/4', '4': '1/3', '6': '1/2', '8': '2/3', '12': 'Todo' };
    var TIPOS = [
        { id: 'bar', texto: 'Barras' },
        { id: 'barh', texto: 'Barras horizontales' },
        { id: 'line', texto: 'Lineas' },
        { id: 'doughnut', texto: 'Circular' }
    ];

    var editando = false;
    var charts = {};
    var config = JSON.parse(JSON.stringify(datos.graficos));

    /* ---------------------------- Utilidades ---------------------------- */
    function todos() {
        return Array.prototype.slice.call(document.querySelectorAll('.widget[data-widget]'));
    }
    function porId(id) { return dash.querySelector('.widget[data-widget="' + id + '"]'); }
    function visibles() { return Array.prototype.slice.call(grid.querySelectorAll(':scope > .widget')); }
    function ocultos() { return Array.prototype.slice.call(store.querySelectorAll(':scope > .widget')); }
    function spansDe(w) { return w.dataset.spans.split(','); }

    function css(nombre) {
        return getComputedStyle(document.documentElement).getPropertyValue(nombre).trim();
    }

    var REBOTE = 'cubic-bezier(0.34, 1.56, 0.64, 1)';
    function anima() {
        return !window.matchMedia('(prefers-reduced-motion: reduce)').matches && typeof Element.prototype.animate === 'function';
    }

    /* Aparicion con rebote al agregar un widget al panel. */
    function aparecer(w) {
        w.classList.add('is-revealed');
        if (!anima()) { return; }
        w.animate([
            { opacity: 0, transform: 'scale(0.6) rotate(-2deg)' },
            { opacity: 1, transform: 'scale(1.05) rotate(0.6deg)', offset: 0.6 },
            { opacity: 1, transform: 'scale(1)' }
        ], { duration: 650, easing: 'ease-out' });
    }

    /* Rebote de todos los widgets y barras de edicion al entrar o salir del modo edicion. */
    function rebotarEdicion(entrando) {
        if (!anima()) { return; }
        visibles().forEach(function (w, i) {
            w.animate([
                { transform: 'scale(1)' },
                { transform: entrando ? 'scale(0.965)' : 'scale(1.02)', offset: 0.35 },
                { transform: entrando ? 'scale(1.012)' : 'scale(0.995)', offset: 0.7 },
                { transform: 'scale(1)' }
            ], { duration: 560, delay: i * 45, easing: 'ease-out' });
            var barra = w.querySelector('.widget-edit-bar');
            if (entrando && barra) {
                barra.animate([
                    { opacity: 0, transform: 'translateY(-12px)' },
                    { opacity: 1, transform: 'translateY(2px)', offset: 0.7 },
                    { opacity: 1, transform: 'none' }
                ], { duration: 480, delay: 80 + i * 45, easing: 'ease-out', fill: 'backwards' });
            }
        });
    }

    /* Anima el reacomodo de los widgets (tecnica FLIP) alrededor de una mutacion del DOM. */
    function animarCambio(mutar) {
        var antes = new Map();
        visibles().forEach(function (w) { antes.set(w, w.getBoundingClientRect()); });
        mutar();
        if (window.matchMedia('(prefers-reduced-motion: reduce)').matches) { return; }
        visibles().forEach(function (w) {
            var previo = antes.get(w);
            if (!previo || w.classList.contains('is-dragging')) { return; }
            var ahora = w.getBoundingClientRect();
            var dx = previo.left - ahora.left;
            var dy = previo.top - ahora.top;
            if (Math.abs(dx) < 1 && Math.abs(dy) < 1) { return; }
            w.animate(
                [{ transform: 'translate(' + dx + 'px,' + dy + 'px)' }, { transform: 'none' }],
                { duration: 240, easing: 'cubic-bezier(0.3, 0.7, 0.2, 1)' }
            );
        });
    }

    /* ---------------------------- Persistencia -------------------------- */
    function guardar() {
        var estado = {
            v: 2,
            items: visibles().map(function (w) { return { id: w.dataset.widget, span: w.dataset.span }; }),
            ocultos: ocultos().map(function (w) { return w.dataset.widget; }),
            graficos: config
        };
        try { localStorage.setItem(CLAVE, JSON.stringify(estado)); } catch (err) { /* sin almacenamiento */ }
    }

    function aplicarGuardado() {
        var crudo = null;
        try { crudo = localStorage.getItem(CLAVE); } catch (err) { return; }
        if (!crudo) { return; }
        var estado;
        try { estado = JSON.parse(crudo); } catch (err) { return; }
        if (!estado || estado.v !== 2 || !Array.isArray(estado.items)) { return; }

        var conocidos = {};
        estado.items.forEach(function (it) {
            var w = porId(it.id);
            if (!w) { return; }
            conocidos[it.id] = true;
            if (spansDe(w).indexOf(String(it.span)) !== -1) { w.dataset.span = String(it.span); }
            grid.appendChild(w);
        });
        (estado.ocultos || []).forEach(function (id) {
            var w = porId(id);
            if (!w) { return; }
            conocidos[id] = true;
            store.appendChild(w);
        });
        /* Widgets nuevos que el usuario no conocia (ej. Ventas): se agregan al final del panel. */
        visibles().forEach(function (w) {
            if (!conocidos[w.dataset.widget]) { grid.appendChild(w); }
        });
        if (estado.graficos) {
            Object.keys(estado.graficos).forEach(function (k) {
                if (config[k] && datos.metricas[estado.graficos[k].metrica]) { config[k] = estado.graficos[k]; }
            });
        }
    }

    /* ------------------------ Barra de edicion -------------------------- */
    function decorar(w) {
        var barra = document.createElement('div');
        barra.className = 'widget-edit-bar';

        var botonesAncho = spansDe(w).map(function (s) {
            return '<button type="button" data-span="' + s + '" title="Ancho ' + ETIQUETAS_ANCHO[s] + '">' + ETIQUETAS_ANCHO[s] + '</button>';
        }).join('');

        barra.innerHTML =
            '<i class="bi bi-grip-vertical grip" aria-hidden="true"></i>' +
            '<span class="wtitle"></span>' +
            '<button type="button" class="icon-btn" data-mover="-1" aria-label="Mover antes" title="Mover antes"><i class="bi bi-chevron-left"></i></button>' +
            '<button type="button" class="icon-btn" data-mover="1" aria-label="Mover despues" title="Mover despues"><i class="bi bi-chevron-right"></i></button>' +
            '<span class="size-seg" role="group" aria-label="Ancho del widget">' + botonesAncho + '</span>' +
            '<button type="button" class="icon-btn danger" data-quitar aria-label="Quitar widget" title="Quitar del panel"><i class="bi bi-x-lg"></i></button>';
        barra.querySelector('.wtitle').textContent = w.dataset.title;
        w.insertBefore(barra, w.firstChild);
        marcarAncho(w);
    }

    function marcarAncho(w) {
        w.querySelectorAll('.size-seg button').forEach(function (b) {
            b.classList.toggle('on', b.dataset.span === w.dataset.span);
        });
    }

    function cambiarAncho(w, span) {
        animarCambio(function () { w.dataset.span = span; });
        marcarAncho(w);
        guardar();
    }

    function mover(w, delta) {
        var lista = visibles();
        var i = lista.indexOf(w);
        var j = i + delta;
        if (j < 0 || j >= lista.length) { return; }
        animarCambio(function () {
            if (delta < 0) { grid.insertBefore(w, lista[j]); }
            else { grid.insertBefore(w, lista[j].nextSibling); }
        });
        guardar();
    }

    function quitar(w) {
        function mover() {
            animarCambio(function () { store.appendChild(w); });
            pintarBandeja();
            guardar();
            refrescarCharts();
        }
        if (!anima()) { mover(); return; }
        var salida = w.animate([
            { opacity: 1, transform: 'scale(1)' },
            { opacity: 1, transform: 'scale(1.04)', offset: 0.25 },
            { opacity: 0, transform: 'scale(0.7)' }
        ], { duration: 320, easing: 'ease-in', fill: 'forwards' });
        salida.onfinish = function () { mover(); salida.cancel(); };
    }

    function agregar(w, abrirConfig) {
        animarCambio(function () { grid.appendChild(w); });
        aparecer(w);
        pintarBandeja();
        guardar();
        w.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
        if (abrirConfig && w.dataset.chart) { alternarConfig(w, true); }
        refrescarCharts();
    }

    /* ----------------------------- Bandeja ------------------------------ */
    function pintarBandeja() {
        tray.innerHTML = '';
        var lista = ocultos();
        if (!lista.length) {
            tray.innerHTML = '<span class="tray-empty">Todos los widgets ya estan en el panel.</span>';
            return;
        }
        lista.forEach(function (w, i) {
            var chip = document.createElement('button');
            chip.type = 'button';
            chip.className = 'tray-chip';
            chip.style.setProperty('--k', i);
            chip.dataset.id = w.dataset.widget;
            chip.innerHTML = '<i class="bi ' + w.dataset.icon + '"></i><span></span><i class="bi bi-plus-lg"></i>';
            chip.querySelector('span').textContent = w.dataset.title;
            tray.appendChild(chip);
        });
    }

    /* ----------------------- Arrastrar y soltar ------------------------- */
    var arrastre = null;

    function crearFantasma(w) {
        var g = document.createElement('div');
        g.className = 'drag-ghost';
        g.innerHTML = '<i class="bi ' + w.dataset.icon + '"></i><span></span>';
        g.querySelector('span').textContent = w.dataset.title;
        document.body.appendChild(g);
        return g;
    }

    function iniciarArrastre(w, ev, desdeBandeja) {
        w.classList.add('is-revealed');
        arrastre = {
            w: w,
            id: ev.pointerId,
            x0: ev.clientX,
            y0: ev.clientY,
            activo: false,
            desdeBandeja: desdeBandeja,
            fantasma: null,
            origen: null
        };
    }

    function rectGrid() { return grid.getBoundingClientRect(); }

    function dentroDeGrid(x, y) {
        var r = rectGrid();
        var margen = 40;
        return x >= r.left - margen && x <= r.right + margen && y >= r.top - margen && y <= r.bottom + 140;
    }

    function reubicar(x, y) {
        var w = arrastre.w;
        var lista = visibles().filter(function (o) { return o !== w; });

        if (w.parentNode !== grid) {
            animarCambio(function () { grid.appendChild(w); });
            w.classList.add('is-dragging');
        }
        if (!lista.length) { return; }

        var objetivo = null;
        for (var i = 0; i < lista.length; i++) {
            var r = lista[i].getBoundingClientRect();
            if (x >= r.left && x <= r.right && y >= r.top && y <= r.bottom) { objetivo = lista[i]; break; }
        }

        var ref;       /* nodo antes del cual insertar (null = al final) */
        if (objetivo) {
            var rr = objetivo.getBoundingClientRect();
            var ancho = rr.width < rectGrid().width * 0.9;
            var antes = ancho ? (x < rr.left + rr.width / 2) : (y < rr.top + rr.height / 2);
            ref = antes ? objetivo : objetivo.nextSibling;
        } else {
            /* Zona vacia: bajo el ultimo widget -> al final; si no, tras el mas cercano por arriba. */
            var ultimo = lista[lista.length - 1].getBoundingClientRect();
            if (y > ultimo.bottom) { ref = null; }
            else { return; }
        }

        if (ref === w || (ref === w.nextSibling && w.parentNode === grid)) { return; }
        animarCambio(function () { grid.insertBefore(w, ref); });
    }

    document.addEventListener('pointermove', function (ev) {
        if (!arrastre || ev.pointerId !== arrastre.id) { return; }

        if (!arrastre.activo) {
            if (Math.hypot(ev.clientX - arrastre.x0, ev.clientY - arrastre.y0) < 6) { return; }
            arrastre.activo = true;
            arrastre.origen = arrastre.w.parentNode;
            arrastre.fantasma = crearFantasma(arrastre.w);
            dash.classList.add('is-dragging-active');
            if (!arrastre.desdeBandeja) { arrastre.w.classList.add('is-dragging'); }
        }

        arrastre.fantasma.style.left = ev.clientX + 'px';
        arrastre.fantasma.style.top = ev.clientY + 'px';

        if (dentroDeGrid(ev.clientX, ev.clientY)) {
            reubicar(ev.clientX, ev.clientY);
        } else if (arrastre.desdeBandeja && arrastre.w.parentNode === grid) {
            animarCambio(function () { store.appendChild(arrastre.w); });
            arrastre.w.classList.remove('is-dragging');
        }

        /* Desplazamiento automatico cerca de los bordes de la ventana. */
        if (ev.clientY < 90) { window.scrollBy(0, -14); }
        else if (ev.clientY > window.innerHeight - 90) { window.scrollBy(0, 14); }
    });

    function terminarArrastre(ev, cancelado) {
        if (!arrastre || ev.pointerId !== arrastre.id) { return; }
        var a = arrastre;
        arrastre = null;
        if (!a.activo) {
            /* Fue un clic, no un arrastre. */
            if (a.desdeBandeja) { agregar(a.w, true); }
            return;
        }
        if (a.fantasma) { a.fantasma.remove(); }
        dash.classList.remove('is-dragging-active');
        a.w.classList.remove('is-dragging');

        if (cancelado && a.desdeBandeja && a.w.parentNode === grid) { store.appendChild(a.w); }
        pintarBandeja();
        guardar();
        refrescarCharts();
        if (a.desdeBandeja && a.w.parentNode === grid) {
            aparecer(a.w);
            if (a.w.dataset.chart) { alternarConfig(a.w, true); }
        }
    }
    document.addEventListener('pointerup', function (ev) { terminarArrastre(ev, false); });
    document.addEventListener('pointercancel', function (ev) { terminarArrastre(ev, true); });

    /* Evita que el navegador inicie su propio arrastre/seleccion mientras se mueve un widget. */
    document.addEventListener('dragstart', function (ev) { if (arrastre) { ev.preventDefault(); } });

    /* ----------------------- Eventos del editor ------------------------- */
    grid.addEventListener('pointerdown', function (ev) {
        if (!editando || ev.button > 0) { return; }
        var barra = ev.target.closest('.widget-edit-bar');
        if (!barra || ev.target.closest('button')) { return; }
        var w = barra.closest('.widget');
        iniciarArrastre(w, ev, false);
        ev.preventDefault();
    });

    tray.addEventListener('pointerdown', function (ev) {
        if (ev.button > 0) { return; }
        var chip = ev.target.closest('.tray-chip');
        if (!chip) { return; }
        var w = porId(chip.dataset.id);
        if (!w) { return; }
        iniciarArrastre(w, ev, true);
        ev.preventDefault();
    });

    /* Acceso con teclado a los chips de la bandeja. */
    tray.addEventListener('keydown', function (ev) {
        if (ev.key !== 'Enter' && ev.key !== ' ') { return; }
        var chip = ev.target.closest('.tray-chip');
        if (!chip) { return; }
        ev.preventDefault();
        var w = porId(chip.dataset.id);
        if (w) { agregar(w, true); }
    });

    grid.addEventListener('click', function (ev) {
        var w = ev.target.closest('.widget');
        if (!w) { return; }

        var btn = ev.target.closest('.widget-edit-bar button');
        if (btn) {
            if (btn.hasAttribute('data-quitar')) { quitar(w); }
            else if (btn.dataset.mover) { mover(w, parseInt(btn.dataset.mover, 10)); }
            else if (btn.dataset.span) { cambiarAncho(w, btn.dataset.span); }
            return;
        }
        if (ev.target.closest('.chart-cfg-btn')) { alternarConfig(w); }
    });

    var btnEditar = document.getElementById('btnEditarPanel');
    function fijarEdicion(valor) {
        editando = valor;
        dash.classList.toggle('is-editing', valor);
        btnEditar.setAttribute('aria-pressed', valor ? 'true' : 'false');
        btnEditar.querySelector('span').textContent = valor ? 'Editando...' : 'Editar panel';
        rebotarEdicion(valor);
        if (valor) { pintarBandeja(); }
        else { document.querySelectorAll('.chart-config.is-open').forEach(function (c) { c.classList.remove('is-open'); }); }
        refrescarCharts();
    }
    btnEditar.addEventListener('click', function () { fijarEdicion(!editando); });
    document.getElementById('btnListo').addEventListener('click', function () { fijarEdicion(false); btnEditar.focus(); });
    document.getElementById('btnRestablecer').addEventListener('click', function () {
        if (!window.confirm('Restablecer el panel a su distribucion original?')) { return; }
        try { localStorage.removeItem(CLAVE); } catch (err) { /* nada */ }
        window.location.reload();
    });

    /* ------------------------ Graficos configurables -------------------- */
    function metricasValidas(tipo) {
        return Object.keys(datos.metricas).filter(function (k) {
            return !(tipo === 'doughnut' && datos.metricas[k].multi);
        });
    }

    function construirConfig(w) {
        var id = w.dataset.widget;
        var panel = w.querySelector('.chart-config');
        panel.innerHTML =
            '<div><label class="form-label" for="tipo-' + id + '">Tipo de grafico</label><select class="form-select" id="tipo-' + id + '"></select></div>' +
            '<div><label class="form-label" for="met-' + id + '">Estadistica</label><select class="form-select" id="met-' + id + '"></select></div>';
        var selTipo = panel.querySelector('select[id^="tipo-"]');
        var selMet = panel.querySelector('select[id^="met-"]');

        TIPOS.forEach(function (t) {
            var o = document.createElement('option');
            o.value = t.id; o.textContent = t.texto;
            selTipo.appendChild(o);
        });
        function llenarMetricas() {
            var actual = config[id].metrica;
            selMet.innerHTML = '';
            metricasValidas(config[id].tipo).forEach(function (k) {
                var o = document.createElement('option');
                o.value = k; o.textContent = datos.metricas[k].titulo;
                selMet.appendChild(o);
            });
            if (!datos.metricas[actual] || (config[id].tipo === 'doughnut' && datos.metricas[actual].multi)) {
                actual = selMet.options[0].value;
                config[id].metrica = actual;
            }
            selMet.value = actual;
        }
        selTipo.value = config[id].tipo;
        llenarMetricas();

        selTipo.addEventListener('change', function () {
            config[id].tipo = selTipo.value;
            llenarMetricas();
            dibujar(w); guardar();
        });
        selMet.addEventListener('change', function () {
            config[id].metrica = selMet.value;
            dibujar(w); guardar();
        });
    }

    function alternarConfig(w, forzar) {
        var panel = w.querySelector('.chart-config');
        var abrir = typeof forzar === 'boolean' ? forzar : !panel.classList.contains('is-open');
        panel.classList.toggle('is-open', abrir);
        w.querySelector('.chart-cfg-btn').setAttribute('aria-expanded', abrir ? 'true' : 'false');
        if (abrir) { var s = panel.querySelector('select'); if (s) { s.focus({ preventScroll: true }); } }
    }

    function paleta() {
        return [css('--accent'), css('--steel'), css('--ok'), css('--warn'), css('--danger'), '#8b7bb8', '#5aa6a0', '#b08968'];
    }

    function formato(valor, tipo) {
        if (tipo === 'money') { return 'S/ ' + Number(valor).toLocaleString('es-PE', { minimumFractionDigits: 2, maximumFractionDigits: 2 }); }
        return Number(valor).toLocaleString('es-PE');
    }

    function dibujar(w) {
        var id = w.dataset.widget;
        var cfg = config[id];
        var m = datos.metricas[cfg.metrica];
        if (!m) { return; }
        w.querySelector('.chart-title').textContent = m.titulo;
        w.querySelector('.chart-note').textContent = m.nota;

        var caja = w.querySelector('.chart-box');
        var canvas = caja.querySelector('canvas');
        if (charts[id]) { charts[id].destroy(); delete charts[id]; }

        var vacio = caja.querySelector('.chart-empty');
        if (vacio) { vacio.remove(); }
        var hayDatos = m.labels.length && m.series.some(function (s) { return s.datos.some(function (d) { return d > 0; }); });
        canvas.style.display = hayDatos ? '' : 'none';
        if (!hayDatos) {
            var v = document.createElement('div');
            v.className = 'chart-empty';
            v.textContent = 'Aun no hay datos para mostrar.';
            caja.appendChild(v);
            return;
        }

        var colores = paleta();
        var texto = css('--text-soft');
        var linea = css('--line');
        var esCircular = cfg.tipo === 'doughnut';
        var horizontal = cfg.tipo === 'barh';
        var tipoChart = esCircular ? 'doughnut' : (cfg.tipo === 'line' ? 'line' : 'bar');

        var datasets = m.series.map(function (s, i) {
            var color = m.series.length > 1 ? (i === 0 ? css('--steel') : css('--accent')) : colores[0];
            var base = { label: s.nombre, data: s.datos };
            if (esCircular) {
                base.backgroundColor = colores.slice(0, s.datos.length);
                base.borderColor = css('--surface-strong');
                base.borderWidth = 2;
                base.hoverOffset = 6;
            } else if (tipoChart === 'line') {
                base.borderColor = color;
                base.backgroundColor = color;
                base.tension = 0.35;
                base.pointRadius = 3;
                base.borderWidth = 2;
            } else {
                base.backgroundColor = color;
                base.borderRadius = 6;
                base.borderSkipped = false;
                base.maxBarThickness = 38;
            }
            return base;
        });

        Chart.defaults.font.family = "'Instrument Sans', system-ui, sans-serif";
        Chart.defaults.color = texto;

        var opciones = {
            responsive: true,
            maintainAspectRatio: false,
            indexAxis: horizontal ? 'y' : 'x',
            animation: { duration: 900, easing: 'easeOutBack' },
            plugins: {
                legend: {
                    display: esCircular || m.series.length > 1,
                    position: esCircular ? 'right' : 'bottom',
                    labels: { usePointStyle: true, boxWidth: 8, color: texto }
                },
                tooltip: {
                    backgroundColor: css('--surface-strong'),
                    titleColor: css('--text'),
                    bodyColor: css('--text-soft'),
                    borderColor: css('--line-strong'),
                    borderWidth: 1,
                    padding: 10,
                    callbacks: {
                        label: function (c) {
                            var v = esCircular ? c.parsed : (horizontal ? c.parsed.x : c.parsed.y);
                            return ' ' + c.dataset.label + ': ' + formato(v, m.formato);
                        }
                    }
                }
            }
        };
        if (!esCircular) {
            opciones.scales = {
                x: { grid: { display: horizontal, color: linea }, border: { display: false }, ticks: { color: texto } },
                y: { beginAtZero: true, grid: { display: !horizontal, color: linea }, border: { display: false }, ticks: { color: texto, precision: 0 } }
            };
        } else {
            opciones.cutout = '62%';
        }

        charts[id] = new Chart(canvas, { type: tipoChart, data: { labels: m.labels, datasets: datasets }, options: opciones });
    }

    function refrescarCharts() {
        visibles().forEach(function (w) {
            if (w.dataset.chart && !charts[w.dataset.widget]) { dibujar(w); }
        });
        Object.keys(charts).forEach(function (id) {
            var w = porId(id);
            if (!w || w.parentNode !== grid) { charts[id].destroy(); delete charts[id]; }
        });
    }

    document.addEventListener('temacambiado', function () {
        Object.keys(charts).forEach(function (id) { charts[id].destroy(); delete charts[id]; });
        visibles().forEach(function (w) { if (w.dataset.chart) { dibujar(w); } });
    });
    document.addEventListener('navcambiado', function () {
        Object.keys(charts).forEach(function (id) { charts[id].resize(); });
    });

    /* ------------------------ Widget de ventas -------------------------- */
    /* Cambia el periodo mostrado (hoy, semana, mes, año) con los datos que ya trae el HTML. */
    function llenar(w, selector, texto) {
        var el = w.querySelector(selector);
        if (el) { el.textContent = texto; }
    }

    dash.addEventListener('click', function (ev) {
        var btn = ev.target.closest('.ventas-tabs button');
        if (!btn) { return; }
        var w = btn.closest('.widget');

        w.querySelectorAll('.ventas-tabs button').forEach(function (b) {
            b.classList.toggle('on', b === btn);
        });
        llenar(w, '[data-ventas-total]', btn.dataset.total);
        llenar(w, '[data-ventas-rango]', btn.dataset.rango);
        llenar(w, '[data-ventas-unidades]', btn.dataset.unidades);
        llenar(w, '[data-ventas-salidas]', btn.dataset.salidas);
        llenar(w, '[data-ventas-promedio]', btn.dataset.promedio);

        /* "Ver detalle" abre la pagina de ventas con el mismo periodo. */
        var enlace = w.querySelector('[data-ventas-link]');
        if (enlace) { enlace.href = enlace.dataset.base + '?periodo=' + btn.dataset.periodo; }
    });

    /* ------------------------------ Inicio ------------------------------ */
    aplicarGuardado();
    todos().forEach(function (w) {
        decorar(w);
        if (w.dataset.chart) { construirConfig(w); }
    });
    pintarBandeja();
    visibles().forEach(function (w) { if (w.dataset.chart) { dibujar(w); } });
})();
