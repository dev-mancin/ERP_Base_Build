<?php
require_once __DIR__ . '/auth.php';
requiere_login();

$tituloPagina  = $tituloPagina ?? 'Control de Inventario';
$usuarioActual = usuario_actual();
$esAdmin       = es_admin();

$enModulo = strpos(str_replace('\\', '/', $_SERVER['PHP_SELF'] ?? ''), '/modulos/') !== false;

// Opciones del menu lateral. 'admin' => solo visible para administradores.
$menuGrupos = [
    [
        'items' => [
            ['icono' => 'bi-grid-1x2',        'texto' => 'Panel',       'ruta' => 'index.php',                        'activo' => $enModulo ? '' : 'active', 'admin' => false],
            ['icono' => 'bi-box',             'texto' => 'Productos',   'ruta' => 'modulos/productos/index.php',      'activo' => nav_activo('productos'),   'admin' => false],
            ['icono' => 'bi-arrow-left-right', 'texto' => 'Movimientos', 'ruta' => 'modulos/movimientos/index.php',    'activo' => nav_activo('movimientos'), 'admin' => false],
            ['icono' => 'bi-cash-coin',       'texto' => 'Ventas',      'ruta' => 'modulos/ventas/index.php',         'activo' => nav_activo('ventas'),      'admin' => true],
        ],
    ],
    [
        'items' => [
            ['icono' => 'bi-tags',   'texto' => 'Categorias',  'ruta' => 'modulos/categorias/index.php',  'activo' => nav_activo('categorias'),  'admin' => true],
            ['icono' => 'bi-truck',  'texto' => 'Proveedores', 'ruta' => 'modulos/proveedores/index.php', 'activo' => nav_activo('proveedores'), 'admin' => true],
            ['icono' => 'bi-people', 'texto' => 'Usuarios',    'ruta' => 'modulos/usuarios/index.php',    'activo' => nav_activo('usuarios'),    'admin' => true],
        ],
    ],
];
?>
<!DOCTYPE html>
<html lang="es" data-bs-theme="light">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($tituloPagina) ?> | Base &amp; Build</title>
<?php require __DIR__ . '/head_assets.php'; ?>
</head>
<body>
<div class="app-bg" aria-hidden="true">
    <span class="blob blob-1"></span>
    <span class="blob blob-2"></span>
</div>

<aside class="sidebar" id="sidebar" aria-label="Menu principal">
    <div class="sidebar-head">
        <a class="brand" href="<?= e(url('index.php')) ?>" title="Ir al panel">
            <span class="brand-mark"><i class="bi bi-box-seam"></i></span>
            <span class="brand-text">
                <strong>Base &amp; Build</strong>
                <small>Control de inventario</small>
            </span>
        </a>
        <button type="button" class="icon-btn nav-pin" id="navPin" aria-label="Mantener menu abierto" aria-pressed="false" title="Mantener menu abierto">
            <i class="bi bi-pin-angle"></i>
        </button>
    </div>

    <nav class="sidebar-nav">
        <?php foreach ($menuGrupos as $indice => $grupo): ?>
            <?php
            $visibles = array_filter($grupo['items'], static function ($it) use ($esAdmin) {
                return !$it['admin'] || $esAdmin;
            });
            if (empty($visibles)) {
                continue;
            }
            ?>
            <?php if ($indice > 0): ?><div class="nav-divider" role="presentation"></div><?php endif; ?>
            <ul class="nav-list">
                <?php foreach ($visibles as $it): ?>
                    <li>
                        <a class="nav-item-link <?= e($it['activo']) ?>" href="<?= e(url($it['ruta'])) ?>" title="<?= e($it['texto']) ?>"
                           <?= $it['activo'] === 'active' ? 'aria-current="page"' : '' ?>>
                            <span class="nav-icon"><i class="bi <?= e($it['icono']) ?>"></i></span>
                            <span class="nav-label"><?= e($it['texto']) ?></span>
                        </a>
                    </li>
                <?php endforeach; ?>
            </ul>
        <?php endforeach; ?>
    </nav>

    <div class="sidebar-user">
        <span class="user-avatar" title="<?= e($usuarioActual['nombre_completo'] ?? '') ?>"><?= e(iniciales_usuario($usuarioActual['nombre_completo'] ?? '')) ?></span>
        <span class="user-data">
            <span class="user-name"><?= e($usuarioActual['nombre_completo'] ?? '') ?></span>
            <span class="user-role">
                <i class="bi <?= $esAdmin ? 'bi-shield-check' : 'bi-person-badge' ?>"></i>
                <?= e(nombre_rol($usuarioActual['rol'] ?? '')) ?>
            </span>
        </span>
        <form method="POST" action="<?= e(url('logout.php')) ?>" class="user-logout">
            <button type="submit" class="icon-btn" aria-label="Cerrar sesion" title="Cerrar sesion">
                <i class="bi bi-box-arrow-right"></i>
            </button>
        </form>
    </div>
</aside>
<div class="nav-scrim" id="navScrim" aria-hidden="true"></div>

<div class="app-main">
    <header class="topbar">
        <button type="button" class="icon-btn nav-toggle" id="navToggle" aria-label="Abrir menu" aria-controls="sidebar">
            <i class="bi bi-list"></i>
        </button>
        <span class="topbar-title"><?= e($tituloPagina) ?></span>
        <div class="topbar-actions">
            <button type="button" class="icon-btn theme-toggle" id="themeToggle" aria-label="Cambiar entre modo claro y oscuro" title="Cambiar tema">
                <i class="bi bi-moon-stars theme-icon-light"></i>
                <i class="bi bi-sun theme-icon-dark"></i>
            </button>
        </div>
        <span class="scroll-progress" aria-hidden="true"></span>
    </header>

    <main class="content">
<?php $flash = get_flash(); ?>
<?php if ($flash): ?>
    <div class="alert alert-<?= e($flash['tipo']) ?> alert-dismissible fade show glass-alert" role="alert">
        <i class="bi <?= $flash['tipo'] === 'success' ? 'bi-check-circle' : ($flash['tipo'] === 'warning' ? 'bi-exclamation-triangle' : 'bi-x-circle') ?> me-2"></i>
        <?= e($flash['mensaje']) ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Cerrar"></button>
    </div>
<?php endif; ?>
