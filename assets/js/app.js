/* Comportamiento general: tema claro/oscuro, menu lateral y confirmacion al eliminar. */
(function () {
    'use strict';

    var raiz = document.documentElement;

    function guardar(clave, valor) {
        try { localStorage.setItem(clave, valor); } catch (err) { /* sin almacenamiento */ }
    }

    /* Giro con rebote en botones de icono */
    function girar(btn) {
        btn.classList.remove('spin');
        void btn.offsetWidth;
        btn.classList.add('spin');
        setTimeout(function () { btn.classList.remove('spin'); }, 700);
    }

    /* ---------------------------- Tema ---------------------------- */
    var btnTema = document.getElementById('themeToggle');
    if (btnTema) {
        btnTema.addEventListener('click', function () {
            var nuevo = raiz.getAttribute('data-bs-theme') === 'dark' ? 'light' : 'dark';
            raiz.setAttribute('data-bs-theme', nuevo);
            guardar('ferre:tema', nuevo);
            girar(btnTema);
            document.dispatchEvent(new CustomEvent('temacambiado', { detail: nuevo }));
        });
    }

    /* ----------------------- Menu lateral ------------------------- */
    var btnPin = document.getElementById('navPin');
    function pintarPin() {
        if (!btnPin) { return; }
        var fijo = raiz.classList.contains('nav-pinned');
        btnPin.setAttribute('aria-pressed', fijo ? 'true' : 'false');
        btnPin.querySelector('i').className = 'bi ' + (fijo ? 'bi-pin-angle-fill' : 'bi-pin-angle');
    }
    if (btnPin) {
        pintarPin();
        btnPin.addEventListener('click', function () {
            var fijo = raiz.classList.toggle('nav-pinned');
            guardar('ferre:nav', fijo ? 'fijo' : 'auto');
            pintarPin();
            girar(btnPin);
            btnPin.blur();
            document.dispatchEvent(new CustomEvent('navcambiado'));
        });
    }

    var btnAbrir = document.getElementById('navToggle');
    var scrim = document.getElementById('navScrim');
    function cerrarNav() {
        raiz.classList.remove('nav-open');
        if (btnAbrir) { btnAbrir.setAttribute('aria-expanded', 'false'); }
    }
    if (btnAbrir) {
        btnAbrir.addEventListener('click', function () {
            var abierto = raiz.classList.toggle('nav-open');
            btnAbrir.setAttribute('aria-expanded', abierto ? 'true' : 'false');
        });
    }
    if (scrim) { scrim.addEventListener('click', cerrarNav); }
    document.addEventListener('keydown', function (ev) {
        if (ev.key === 'Escape') { cerrarNav(); }
    });

    /* ------------------- Confirmar eliminacion -------------------- */
    document.querySelectorAll('.form-eliminar').forEach(function (form) {
        form.addEventListener('submit', function (event) {
            var nombre = form.dataset.nombre || 'este registro';
            var ok = window.confirm('Seguro que deseas eliminar "' + nombre + '"? Esta accion no se puede deshacer.');
            if (!ok) {
                event.preventDefault();
            }
        });
    });

    /* ----------- Ventana para eliminar movimientos (admin) ----------- */
    var modalMov = document.getElementById('modalEliminarMov');
    if (modalMov) {
        var campoClave = modalMov.querySelector('#claveEliminacion');
        var btnVer = modalMov.querySelector('[data-reveal-clave]');

        function ocultarClave() {
            campoClave.type = 'password';
            btnVer.innerHTML = '<i class="bi bi-eye"></i>';
        }

        modalMov.addEventListener('show.bs.modal', function (ev) {
            var origen = ev.relatedTarget;
            if (origen) {
                modalMov.querySelector('[data-mov-id]').value = origen.dataset.id || '';
                modalMov.querySelector('[data-mov-resumen]').textContent = origen.dataset.resumen || '';
            }
            campoClave.value = '';
            ocultarClave();
        });
        modalMov.addEventListener('shown.bs.modal', function () { campoClave.focus(); });
        modalMov.addEventListener('hidden.bs.modal', function () { campoClave.value = ''; ocultarClave(); });

        btnVer.addEventListener('click', function () {
            var mostrar = campoClave.type === 'password';
            campoClave.type = mostrar ? 'text' : 'password';
            btnVer.innerHTML = '<i class="bi ' + (mostrar ? 'bi-eye-slash' : 'bi-eye') + '"></i>';
        });
    }

    /* ===================================================================
       ANIMACIONES: entrada con rebote al hacer scroll, contadores,
       barras que crecen, parallax y transicion entre paginas.
       Se omiten si el usuario pidio reducir el movimiento.
       =================================================================== */
    var reducir = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    var puedeAnimar = !reducir && typeof Element.prototype.animate === 'function' && 'IntersectionObserver' in window;
    window.ferreAnim = { activo: puedeAnimar };

    var REBOTE = 'cubic-bezier(0.34, 1.56, 0.64, 1)';

    /* Misma lista que el selector de app.css (html.js-anim :is(...)) */
    var OBJETIVOS = [
        '.page-head', '.widget', '.kpi-card', '.module-card', '.filter-bar', '.table-shell', '.form-card',
        '.login-card', '.glass-card-soft', '.role-hint-item', '.demo-box', '.quick-link', '.app-footer',
        '.table tbody tr', '.form-card [class*="col-"]'
    ].join(',');

    function entrada(el, retraso) {
        el.animate([
            { opacity: 0, transform: 'translateY(42px) scale(0.94)', offset: 0 },
            { opacity: 1, transform: 'translateY(-9px) scale(1.012)', offset: 0.6 },
            { opacity: 1, transform: 'translateY(3px) scale(0.997)', offset: 0.8 },
            { opacity: 1, transform: 'none', offset: 1 }
        ], { duration: 750, delay: retraso, easing: 'ease-out', fill: 'backwards' });
    }

    function contar(el) {
        var texto = el.textContent.trim();
        var m = texto.match(/^(\D*)([\d.,]+)(.*)$/);
        if (!m) { return; }
        var bruto = m[2];
        var decimales = (bruto.match(/\.(\d+)$/) || [, ''])[1].length;
        var meta = parseFloat(bruto.replace(/,/g, ''));
        if (!isFinite(meta) || meta === 0) { return; }
        var inicio = null, dur = 1000;
        function formatear(v) {
            return v.toLocaleString('en-US', { minimumFractionDigits: decimales, maximumFractionDigits: decimales });
        }
        function paso(t) {
            if (inicio === null) { inicio = t; }
            var k = Math.min(1, (t - inicio) / dur);
            var suave = 1 - Math.pow(1 - k, 3);
            el.textContent = m[1] + formatear(meta * suave) + m[3];
            if (k < 1) { requestAnimationFrame(paso); } else { el.textContent = texto; }
        }
        el.textContent = m[1] + formatear(0) + m[3];
        requestAnimationFrame(paso);
    }

    function extras(el, retraso) {
        el.querySelectorAll('.kpi-value').forEach(contar);
        if (el.matches('.kpi-value')) { contar(el); }
        el.querySelectorAll('.week-bar').forEach(function (barra, i) {
            barra.animate(
                [{ transform: 'scaleY(0)' }, { transform: 'scaleY(1)' }],
                { duration: 900, delay: retraso + 250 + i * 70, easing: REBOTE, fill: 'backwards' }
            );
        });
    }

    function iniciarEntradas() {
        var objetivos = Array.prototype.slice.call(document.querySelectorAll(OBJETIVOS)).filter(function (el) {
            /* Los KPI y modulos dentro de un widget entran junto con su widget. */
            return !(el.parentElement && el.parentElement.classList.contains('widget'));
        });
        var obs = new IntersectionObserver(function (entradas) {
            var visibles = entradas.filter(function (e) { return e.isIntersecting; });
            visibles.sort(function (a, b) {
                var ra = a.boundingClientRect, rb = b.boundingClientRect;
                return (ra.top - rb.top) || (ra.left - rb.left);
            });
            visibles.forEach(function (e, i) {
                var el = e.target;
                obs.unobserve(el);
                if (el.classList.contains('is-revealed')) { return; }
                var retraso = Math.min(i, 8) * 70;
                el.classList.add('is-revealed');
                entrada(el, retraso);
                extras(el, retraso);
            });
        }, { threshold: 0.12, rootMargin: '0px 0px -5% 0px' });
        objetivos.forEach(function (el) { obs.observe(el); });
        window.ferreAnim.observar = function (el) { obs.observe(el); };
    }

    function iniciarScroll() {
        var raiz = document.documentElement;
        var barra = document.querySelector('.topbar');
        var progreso = document.querySelector('.scroll-progress');
        var pendiente = false;
        function actualizar() {
            pendiente = false;
            var y = window.scrollY || 0;
            var max = Math.max(1, raiz.scrollHeight - window.innerHeight);
            raiz.style.setProperty('--sy', y);
            if (progreso) { progreso.style.setProperty('--progress', Math.min(1, y / max)); }
            if (barra) { barra.classList.toggle('is-scrolled', y > 6); }
        }
        window.addEventListener('scroll', function () {
            if (!pendiente) { pendiente = true; requestAnimationFrame(actualizar); }
        }, { passive: true });
        actualizar();
    }

    /* Navegacion interna: al pulsar un enlace o enviar un formulario del sistema se deja una marca.
       Asi la entrada animada del menu lateral solo ocurre al abrir o refrescar la pagina,
       y no cada vez que se cambia de opcion (el contenido si se anima siempre). */
    var MARCA_NAV = 'ferre:navInterno';

    function marcarNavegacionInterna() {
        try { sessionStorage.setItem(MARCA_NAV, '1'); } catch (err) { /* sin almacenamiento */ }
    }

    function llegoPorNavegacionInterna() {
        try {
            var marca = sessionStorage.getItem(MARCA_NAV) === '1';
            sessionStorage.removeItem(MARCA_NAV);
            return marca;
        } catch (err) {
            return false;
        }
    }

    var navInterna = llegoPorNavegacionInterna();

    function entradaInicial() {
        /* Menu lateral (solo escritorio): los iconos aparecen escalonados con rebote.
           Se omite si se llego cambiando de opcion dentro del sistema. */
        if (!navInterna && window.innerWidth >= 992) {
            document.querySelectorAll('.sidebar .nav-item-link, .sidebar .brand, .sidebar-user').forEach(function (el, i) {
                el.animate([
                    { opacity: 0, transform: 'translateX(-26px) scale(0.8)' },
                    { opacity: 1, transform: 'translateX(5px) scale(1.04)', offset: 0.65 },
                    { opacity: 1, transform: 'none' }
                ], { duration: 650, delay: 60 + i * 55, easing: 'ease-out', fill: 'backwards' });
            });
        }
        var barra = document.querySelector('.topbar');
        if (barra) {
            barra.animate([{ transform: 'translateY(-100%)' }, { transform: 'translateY(4px)', offset: 0.7 }, { transform: 'none' }],
                { duration: 600, easing: 'ease-out' });
        }
    }

    function transicionEntrePaginas() {
        var main = document.querySelector('.app-main');
        if (!main) { return; }
        window.addEventListener('pageshow', function (ev) { if (ev.persisted) { main.classList.remove('is-leaving'); } });
        document.addEventListener('click', function (ev) {
            var a = ev.target.closest('a[href]');
            if (!a || ev.defaultPrevented || ev.button !== 0 || ev.metaKey || ev.ctrlKey || ev.shiftKey || ev.altKey) { return; }
            if (a.target === '_blank' || a.hasAttribute('download') || a.hasAttribute('data-bs-toggle')) { return; }
            var destino;
            try { destino = new URL(a.href, window.location.href); } catch (err) { return; }
            if (destino.origin !== window.location.origin) { return; }
            if (destino.pathname === window.location.pathname && destino.search === window.location.search) { return; }
            ev.preventDefault();
            marcarNavegacionInterna();
            main.classList.add('is-leaving');
            setTimeout(function () { window.location.href = destino.href; }, 170);
        });
    }

    document.addEventListener('submit', function (ev) {
        var form = ev.target;
        if (ev.defaultPrevented || document.body.classList.contains('login-body')) { return; }
        if ((form.getAttribute('action') || '').indexOf('logout') !== -1) { return; }
        marcarNavegacionInterna();
    });

    document.documentElement.classList.add('anim-ready');
    if (puedeAnimar) {
        try {
            iniciarEntradas();
            iniciarScroll();
            entradaInicial();
            transicionEntrePaginas();
        } catch (err) {
            /* Si algo falla, el contenido nunca queda oculto. */
            document.documentElement.classList.remove('js-anim');
        }
    } else {
        document.documentElement.classList.remove('js-anim');
    }
})();
