<?php
/**
 * includes/head_assets.php
 * Fuentes, Bootstrap, iconos, hoja de estilos y aplicacion temprana del tema
 * (claro/oscuro) para evitar parpadeos. Lo usan header.php y login.php.
 */
?>
    <script>
        (function () {
            try {
                var tema = localStorage.getItem('ferre:tema');
                if (tema !== 'light' && tema !== 'dark') {
                    tema = window.matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light';
                }
                document.documentElement.setAttribute('data-bs-theme', tema);
                if (localStorage.getItem('ferre:nav') === 'fijo') {
                    document.documentElement.classList.add('nav-pinned');
                }
            } catch (err) { /* sin almacenamiento: se usa el tema por defecto */ }

            /* Animaciones: se activan salvo que el sistema pida reducir el movimiento.
               Si app.js no llega a marcar 'anim-ready', se desactivan para no ocultar contenido. */
            var raiz = document.documentElement;
            if (!window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
                raiz.classList.add('js-anim');
                setTimeout(function () {
                    if (!raiz.classList.contains('anim-ready')) { raiz.classList.remove('js-anim'); }
                }, 4000);
            }
        })();
    </script>
    <link rel="icon" type="image/png" href="<?= e(url('assets/img/favicon.png')) ?>?v=1">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Instrument+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="<?= e(url('assets/css/app.css')) ?>?v=2" rel="stylesheet">
