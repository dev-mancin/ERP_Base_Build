<?php
require_once __DIR__ . '/config/conexion.php';
$tituloPagina = 'Panel de control';
require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/includes/ventas.php';

$esAdmin = es_admin();

// ------------------------- Indicadores -------------------------
$totalProductos     = (int) $pdo->query("SELECT COUNT(*) FROM productos")->fetchColumn();
$stockBajo          = (int) $pdo->query("SELECT COUNT(*) FROM productos WHERE stock_actual <= stock_minimo")->fetchColumn();
$totalMovimientos   = (int) $pdo->query("SELECT COUNT(*) FROM movimientos_inventario")->fetchColumn();
$valorInventario    = (float) $pdo->query("SELECT COALESCE(SUM(stock_actual * precio_unitario), 0) FROM productos")->fetchColumn();
$totalCategorias    = (int) $pdo->query("SELECT COUNT(*) FROM categorias")->fetchColumn();
$totalProveedores   = (int) $pdo->query("SELECT COUNT(*) FROM proveedores")->fetchColumn();
$salidasHoy         = (int) $pdo->query(
    "SELECT COUNT(*) FROM movimientos_inventario
    WHERE DATE(fecha_movimiento) = CURDATE() AND id_tipo IN (SELECT id_tipo FROM tipos_movimiento WHERE efecto_stock = -1)"
)->fetchColumn();
$totalUsuarios      = $esAdmin ? (int) $pdo->query("SELECT COUNT(*) FROM usuarios WHERE activo = 1")->fetchColumn() : 0;

// ------------------------------ Ventas (solo administrador) ------------------------------
// Totales de los 4 periodos rapidos del widget de ventas.
$periodosVentas = [
    'dia'    => 'Hoy',
    'semana' => 'Semana',
    'mes'    => 'Mes',
    'anio'   => 'Año',
];
$ventasPeriodo = [];
if ($esAdmin) {
    foreach ($periodosVentas as $clave => $nombre) {
        $r = rango_ventas($pdo, $clave);
        $ventasPeriodo[$clave] = resumen_ventas($pdo, $r['desde'], $r['hasta']);
        $ventasPeriodo[$clave]['rango'] = texto_rango($r['desde'], $r['hasta']);
    }
}

// --------------------- Ultimos movimientos ---------------------
$ultimosMovimientos = $pdo->query(
    "SELECT m.id_movimiento, m.cantidad, m.fecha_movimiento, m.observacion,
            p.codigo_sku, p.nombre_producto, t.nombre_tipo, t.efecto_stock,
            COALESCE(u.nombre_completo, 'Sistema') AS registrado_por
    FROM movimientos_inventario m
    INNER JOIN productos p ON m.id_producto = p.id_producto
    INNER JOIN tipos_movimiento t ON m.id_tipo = t.id_tipo
    LEFT JOIN usuarios u ON m.id_usuario = u.id_usuario
    ORDER BY m.fecha_movimiento DESC
    LIMIT 5"
)->fetchAll();

// ------------------------ Productos con stock bajo ------------------------
$productosBajoStock = $pdo->query(
    "SELECT p.codigo_sku, p.nombre_producto, p.stock_actual, p.stock_minimo, c.nombre_categoria
    FROM productos p
    INNER JOIN categorias c ON p.id_categoria = c.id_categoria
    WHERE p.stock_actual <= p.stock_minimo
    ORDER BY (p.stock_minimo - p.stock_actual) DESC
    LIMIT 5"
)->fetchAll();

// ------------------- Datos para graficos y resumen semanal -------------------
// Ultimos 7 dias (incluido hoy): unidades que entraron y salieron por dia.
$nombresDia = ['Dom', 'Lun', 'Mar', 'Mie', 'Jue', 'Vie', 'Sab'];
$semana = [];
for ($i = 6; $i >= 0; $i--) {
    $ts = strtotime("-$i day");
    $semana[date('Y-m-d', $ts)] = [
        'fecha'    => date('Y-m-d', $ts),
        'etiqueta' => $nombresDia[(int) date('w', $ts)] . ' ' . date('d', $ts),
        'corto'    => $nombresDia[(int) date('w', $ts)],
        'entradas' => 0,
        'salidas'  => 0,
        'hoy'      => $i === 0,
    ];
}

$filasSemana = $pdo->query(
    "SELECT DATE(m.fecha_movimiento) AS dia, t.efecto_stock AS efecto, SUM(m.cantidad) AS unidades
    FROM movimientos_inventario m
    INNER JOIN tipos_movimiento t ON m.id_tipo = t.id_tipo
    WHERE m.fecha_movimiento >= CURDATE() - INTERVAL 6 DAY
    GROUP BY DATE(m.fecha_movimiento), t.efecto_stock"
)->fetchAll();

foreach ($filasSemana as $f) {
    if (!isset($semana[$f['dia']])) {
        continue;
    }
    if ((int) $f['efecto'] === 1) {
        $semana[$f['dia']]['entradas'] += (int) $f['unidades'];
    } else {
        $semana[$f['dia']]['salidas'] += (int) $f['unidades'];
    }
}
$semana = array_values($semana);

// Indices del dia con mas y menos salidas (solo si hay diferencia).
$salidasSemana = array_column($semana, 'salidas');
$maxSalidas = max($salidasSemana);
$minSalidas = min($salidasSemana);
$idxMax = $maxSalidas > $minSalidas ? array_search($maxSalidas, $salidasSemana, true) : false;
$idxMin = $maxSalidas > $minSalidas ? array_search($minSalidas, $salidasSemana, true) : false;

$porCategoria = $pdo->query(
    "SELECT c.nombre_categoria AS etiqueta,
            COALESCE(SUM(p.stock_actual), 0) AS stock,
            COALESCE(SUM(p.stock_actual * p.precio_unitario), 0) AS valor
    FROM categorias c
    LEFT JOIN productos p ON p.id_categoria = c.id_categoria
    GROUP BY c.id_categoria, c.nombre_categoria
    ORDER BY stock DESC"
)->fetchAll();

$topStock = $pdo->query(
    "SELECT nombre_producto AS etiqueta, stock_actual AS valor
    FROM productos
    ORDER BY stock_actual DESC, nombre_producto
    LIMIT 8"
)->fetchAll();

$porTipo = $pdo->query(
    "SELECT t.nombre_tipo AS etiqueta, COUNT(*) AS valor
    FROM movimientos_inventario m
    INNER JOIN tipos_movimiento t ON m.id_tipo = t.id_tipo
    WHERE m.fecha_movimiento >= CURDATE() - INTERVAL 29 DAY
    GROUP BY t.id_tipo, t.nombre_tipo
    ORDER BY valor DESC"
)->fetchAll();

$metricas = [
    'entradas_salidas' => [
        'titulo'  => 'Entradas y salidas por dia',
        'nota'    => 'Unidades de los ultimos 7 dias',
        'multi'   => true,
        'formato' => 'num',
        'labels'  => array_column($semana, 'etiqueta'),
        'series'  => [
            ['nombre' => 'Entradas', 'datos' => array_map('intval', array_column($semana, 'entradas'))],
            ['nombre' => 'Salidas',  'datos' => array_map('intval', array_column($semana, 'salidas'))],
        ],
    ],
    'salidas_dia' => [
        'titulo'  => 'Salidas por dia',
        'nota'    => 'Unidades de los ultimos 7 dias',
        'multi'   => false,
        'formato' => 'num',
        'labels'  => array_column($semana, 'etiqueta'),
        'series'  => [['nombre' => 'Salidas', 'datos' => array_map('intval', $salidasSemana)]],
    ],
    'stock_categoria' => [
        'titulo'  => 'Stock por categoria',
        'nota'    => 'Unidades en inventario',
        'multi'   => false,
        'formato' => 'num',
        'labels'  => array_column($porCategoria, 'etiqueta'),
        'series'  => [['nombre' => 'Unidades', 'datos' => array_map('intval', array_column($porCategoria, 'stock'))]],
    ],
    'stock_producto' => [
        'titulo'  => 'Productos con mas stock',
        'nota'    => 'Los 8 con mayor existencia',
        'multi'   => false,
        'formato' => 'num',
        'labels'  => array_column($topStock, 'etiqueta'),
        'series'  => [['nombre' => 'Unidades', 'datos' => array_map('intval', array_column($topStock, 'valor'))]],
    ],
    'movimientos_tipo' => [
        'titulo'  => 'Movimientos por tipo',
        'nota'    => 'Registros de los ultimos 30 dias',
        'multi'   => false,
        'formato' => 'num',
        'labels'  => array_column($porTipo, 'etiqueta'),
        'series'  => [['nombre' => 'Movimientos', 'datos' => array_map('intval', array_column($porTipo, 'valor'))]],
    ],
];

if ($esAdmin) {
    $metricas['valor_categoria'] = [
        'titulo'  => 'Valor por categoria',
        'nota'    => 'Stock por precio unitario (S/)',
        'multi'   => false,
        'formato' => 'money',
        'labels'  => array_column($porCategoria, 'etiqueta'),
        'series'  => [['nombre' => 'Valor (S/)', 'datos' => array_map('floatval', array_column($porCategoria, 'valor'))]],
    ];
}

$datosPanel = [
    'usuario'  => (int) ($usuarioActual['id_usuario'] ?? 0),
    'metricas' => $metricas,
    'graficos' => [
        'chart-1' => ['tipo' => 'bar',      'metrica' => 'entradas_salidas'],
        'chart-2' => ['tipo' => 'doughnut', 'metrica' => 'stock_categoria'],
    ],
];

// ---------------------------- Widgets ----------------------------
// Cada widget se genera como HTML independiente; el orden por defecto se define abajo.
$widgets = [];

/** Abre un widget con sus metadatos para el editor del panel. */
function widget_abrir(string $id, string $titulo, string $icono, string $spans, int $span, string $extra = ''): string
{
    return '<section class="widget" data-widget="' . e($id) . '" data-title="' . e($titulo) . '" data-icon="' . e($icono)
        . '" data-spans="' . e($spans) . '" data-span="' . $span . '" ' . $extra . '>';
}

// --- KPI: productos ---
$widgets['kpi-productos'] = widget_abrir('kpi-productos', 'Productos', 'bi-box', '3,4,6', 3) . '
    <div class="kpi-card">
        <div class="kpi-top">
            <span class="kpi-icon"><i class="bi bi-box"></i></span>
            <span class="badge badge-neutral">Productos</span>
        </div>
        <div class="kpi-label">Total en catalogo</div>
        <p class="kpi-value">' . $totalProductos . '</p>
        <div class="kpi-foot"><i class="bi bi-tags"></i> ' . $totalCategorias . ' categorias registradas</div>
    </div></section>';

// --- KPI: stock bajo ---
$widgets['kpi-stock'] = widget_abrir('kpi-stock', 'Alerta de stock', 'bi-exclamation-triangle', '3,4,6', 3) . '
    <div class="kpi-card is-amber">
        <div class="kpi-top">
            <span class="kpi-icon"><i class="bi bi-exclamation-triangle"></i></span>
            <span class="badge badge-neutral">Alerta</span>
        </div>
        <div class="kpi-label">Productos con stock bajo</div>
        <p class="kpi-value">' . $stockBajo . '</p>
        <div class="kpi-foot"><i class="bi bi-arrow-down-circle"></i> Requieren reposicion</div>
    </div></section>';

// --- KPI: movimientos ---
$widgets['kpi-movimientos'] = widget_abrir('kpi-movimientos', 'Movimientos', 'bi-arrow-left-right', '3,4,6', 3) . '
    <div class="kpi-card is-teal">
        <div class="kpi-top">
            <span class="kpi-icon"><i class="bi bi-arrow-left-right"></i></span>
            <span class="badge badge-neutral">Kardex</span>
        </div>
        <div class="kpi-label">Movimientos registrados</div>
        <p class="kpi-value">' . $totalMovimientos . '</p>
        <div class="kpi-foot"><i class="bi bi-truck"></i> ' . $totalProveedores . ' proveedores activos</div>
    </div></section>';

// --- KPI: salidas de hoy ---
$widgets['kpi-salidas'] = widget_abrir('kpi-salidas', 'Salidas de hoy', 'bi-box-arrow-up', '3,4,6', 3) . '
    <div class="kpi-card is-rose">
        <div class="kpi-top">
            <span class="kpi-icon"><i class="bi bi-box-arrow-up"></i></span>
            <span class="badge badge-neutral">Hoy</span>
        </div>
        <div class="kpi-label">Salidas registradas hoy</div>
        <p class="kpi-value">' . $salidasHoy . '</p>
        <div class="kpi-foot"><i class="bi bi-clock-history"></i> Movimientos del dia</div>
    </div></section>';

// --- KPI: valor del inventario (solo administrador) ---
if ($esAdmin) {
    $widgets['kpi-valor'] = widget_abrir('kpi-valor', 'Valor del inventario', 'bi-cash-stack', '3,4,6', 3) . '
        <div class="kpi-card is-rose">
            <div class="kpi-top">
                <span class="kpi-icon"><i class="bi bi-cash-stack"></i></span>
                <span class="badge badge-neutral">Valorizado</span>
            </div>
            <div class="kpi-label">Valor del inventario</div>
            <p class="kpi-value">S/ ' . money($valorInventario) . '</p>
            <div class="kpi-foot"><i class="bi bi-graph-up-arrow"></i> Stock por precio unitario</div>
        </div></section>';
}

// --- Graficos configurables ---
foreach ([1 => ['8', 8], 2 => ['6', 6]] as $n => $_) {
    $idGrafico = 'chart-' . $n;
    $widgets[$idGrafico] = widget_abrir($idGrafico, 'Grafico ' . $n, 'bi-bar-chart-line', '4,6,8,12', $n === 1 ? 8 : 6, 'data-chart="1"') . '
        <div class="widget-head">
            <div>
                <h3 class="chart-title">Grafico</h3>
                <small class="chart-note"></small>
            </div>
            <button type="button" class="icon-btn chart-cfg-btn" aria-label="Configurar grafico" aria-expanded="false" title="Configurar grafico">
                <i class="bi bi-sliders"></i>
            </button>
        </div>
        <div class="chart-config"></div>
        <div class="widget-body">
            <div class="chart-box"><canvas aria-label="Grafico de datos del inventario" role="img"></canvas></div>
        </div></section>';
}

// --- Resumen de la semana ---
ob_start();
?>
<?= widget_abrir('semana', 'Resumen de la semana', 'bi-calendar-week', '4,6,8,12', 4) ?>
<div class="widget-head">
    <div>
        <h3>Salidas de la semana</h3>
        <small>Unidades por dia, ultimos 7 dias</small>
    </div>
</div>
<div class="widget-body">
    <div class="week" role="img" aria-label="Unidades que salieron del inventario cada dia de la semana">
        <?php foreach ($semana as $i => $dia): ?>
            <?php
            $altura = $maxSalidas > 0 ? max(3, (int) round(($dia['salidas'] / $maxSalidas) * 100)) : 3;
            $clase  = $i === $idxMax ? ' is-max' : ($i === $idxMin ? ' is-min' : '');
            $clase .= $dia['hoy'] ? ' is-today' : '';
            ?>
            <div class="week-col<?= $clase ?>" title="<?= e($dia['etiqueta']) ?>: <?= (int) $dia['salidas'] ?> unidades">
                <span class="week-val"><?= (int) $dia['salidas'] ?></span>
                <div class="week-bar-wrap">
                    <div class="week-bar" style="height: <?= $altura ?>%"></div>
                </div>
                <span class="week-day"><?= e($dia['corto']) ?></span>
            </div>
        <?php endforeach; ?>
    </div>
    <div class="week-legend">
        <?php if ($idxMax !== false): ?>
            <span class="ok"><i class="bi bi-circle-fill"></i>Mas salidas: <?= e($semana[$idxMax]['etiqueta']) ?> (<?= (int) $maxSalidas ?>)</span>
            <span class="bad"><i class="bi bi-circle-fill"></i>Menos salidas: <?= e($semana[$idxMin]['etiqueta']) ?> (<?= (int) $minSalidas ?>)</span>
        <?php else: ?>
            <span>Aun no hay diferencias entre los dias de la semana.</span>
        <?php endif; ?>
    </div>
</div>
</section>
<?php
$widgets['semana'] = ob_get_clean();

// --- Ventas (solo administrador) ---
if ($esAdmin) {
    $ventasInicio = $ventasPeriodo['dia'];
    $promedioInicio = $ventasInicio['salidas'] > 0 ? $ventasInicio['total'] / $ventasInicio['salidas'] : 0;

    ob_start();
    ?>
<?= widget_abrir('ventas', 'Ventas', 'bi-cash-coin', '4,6,8,12', 12) ?>
<div class="widget-head">
    <div>
        <h3>Ventas</h3><small>Salidas de stock por su precio unitario</small>
    </div>
    <a class="btn btn-sm btn-secondary" data-ventas-link data-base="<?= e(url('modulos/ventas/index.php')) ?>"
       href="<?= e(url('modulos/ventas/index.php?periodo=dia')) ?>">Ver detalle</a>
</div>
<div class="widget-body">
    <div class="ventas-tabs" role="group" aria-label="Periodo de ventas">
        <?php foreach ($periodosVentas as $clave => $nombre): ?>
            <?php
            $dv = $ventasPeriodo[$clave];
            $prom = $dv['salidas'] > 0 ? $dv['total'] / $dv['salidas'] : 0;
            ?>
            <button type="button" class="<?= $clave === 'dia' ? 'on' : '' ?>"
                    data-periodo="<?= e($clave) ?>"
                    data-total="S/ <?= e(money($dv['total'])) ?>"
                    data-unidades="<?= (int) $dv['unidades'] ?>"
                    data-salidas="<?= (int) $dv['salidas'] ?>"
                    data-promedio="S/ <?= e(money($prom)) ?>"
                    data-rango="<?= e($dv['rango']) ?>"><?= e($nombre) ?></button>
        <?php endforeach; ?>
    </div>

    <div class="ventas-main">
        <div>
            <div class="kpi-label" data-ventas-rango><?= e($ventasInicio['rango']) ?></div>
            <p class="kpi-value" data-ventas-total>S/ <?= money($ventasInicio['total']) ?></p>
        </div>
        <div class="ventas-stats">
            <div class="ventas-stat"><strong data-ventas-unidades><?= (int) $ventasInicio['unidades'] ?></strong><span>Unidades vendidas</span></div>
            <div class="ventas-stat"><strong data-ventas-salidas><?= (int) $ventasInicio['salidas'] ?></strong><span>Salidas registradas</span></div>
            <div class="ventas-stat"><strong data-ventas-promedio>S/ <?= money($promedioInicio) ?></strong><span>Promedio por salida</span></div>
        </div>
    </div>

    <form method="GET" action="<?= e(url('modulos/ventas/index.php')) ?>" class="ventas-fecha">
        <input type="hidden" name="periodo" value="personalizado">
        <label class="form-label mb-0" for="ventasFecha"><i class="bi bi-calendar-event me-1"></i> Ver otra fecha</label>
        <input type="date" id="ventasFecha" name="desde" class="form-control form-control-sm" max="<?= e(fecha_hoy_bd($pdo)) ?>" required>
        <button type="submit" class="btn btn-sm btn-primary">Ver</button>
    </form>
</div>
</section>
<?php
    $widgets['ventas'] = ob_get_clean();
}

// --- Ultimos movimientos ---
ob_start();
?>
<?= widget_abrir('movimientos', 'Ultimos movimientos', 'bi-clock-history', '6,8,12', 8) ?>
<div class="widget-head">
    <div>
        <h3>Ultimos movimientos</h3><small>Los 5 registros mas recientes</small>
    </div>
    <a class="btn btn-sm btn-secondary" href="<?= e(url('modulos/movimientos/index.php')) ?>">Ver todos</a>
</div>
<div class="widget-body flush">
    <div class="table-responsive">
        <table class="table">
            <thead>
                <tr>
                    <th>Fecha</th>
                    <th>Producto</th>
                    <th>Tipo</th>
                    <th class="text-center">Cantidad</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($ultimosMovimientos)): ?>
                    <tr>
                        <td colspan="4">
                            <div class="empty-state">
                                <i class="bi bi-inbox"></i>
                                <p>Sin movimientos registrados.</p>
                            </div>
                        </td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($ultimosMovimientos as $mov): ?>
                        <?php $esEntrada = (int) $mov['efecto_stock'] === 1; ?>
                        <tr>
                            <td class="text-soft text-nowrap"><?= e(fecha_legible($mov['fecha_movimiento'])) ?></td>
                            <td>
                                <div class="fw-semibold"><?= e($mov['nombre_producto']) ?></div>
                                <small class="text-dim">
                                    <code><?= e($mov['codigo_sku']) ?></code>
                                    &middot; <i class="bi bi-person"></i> <?= e($mov['registrado_por']) ?>
                                </small>
                            </td>
                            <td>
                                <span class="badge <?= $esEntrada ? 'badge-tipo-entrada' : 'badge-tipo-salida' ?>">
                                    <i class="bi <?= $esEntrada ? 'bi-box-arrow-in-down' : 'bi-box-arrow-up' ?> me-1"></i>
                                    <?= e($mov['nombre_tipo']) ?>
                                </span>
                            </td>
                            <td class="text-center fw-semibold">
                                <?= $esEntrada ? '+' : '-' ?><?= (int) $mov['cantidad'] ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
</section>
<?php
$widgets['movimientos'] = ob_get_clean();

// --- Stock bajo ---
ob_start();
?>
<?= widget_abrir('stock-bajo', 'Stock bajo', 'bi-exclamation-diamond', '4,6,8,12', 4) ?>
<div class="widget-head">
    <div>
        <h3>Stock bajo</h3><small>Productos por debajo del minimo</small>
    </div>
    <a class="btn btn-sm btn-secondary" href="<?= e(url('modulos/productos/index.php?bajo_stock=1')) ?>">Ver todos</a>
</div>
<div class="widget-body flush">
    <div class="table-responsive">
        <table class="table">
            <thead>
                <tr>
                    <th>Producto</th>
                    <th class="text-center">Stock</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($productosBajoStock)): ?>
                    <tr>
                        <td colspan="2">
                            <div class="empty-state">
                                <i class="bi bi-check2-circle"></i>
                                <p>Todos los productos tienen stock suficiente.</p>
                            </div>
                        </td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($productosBajoStock as $p): ?>
                        <tr>
                            <td>
                                <div class="fw-semibold"><?= e($p['nombre_producto']) ?></div>
                                <small class="text-dim"><?= e($p['nombre_categoria']) ?></small>
                            </td>
                            <td class="text-center">
                                <span class="badge badge-stock-low">
                                    <?= (int) $p['stock_actual'] ?> / min <?= (int) $p['stock_minimo'] ?>
                                </span>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
</section>
<?php
$widgets['stock-bajo'] = ob_get_clean();

// --- Accesos rapidos ---
ob_start();
?>
<?= widget_abrir('accesos', 'Accesos rapidos', 'bi-lightning-charge', '6,8,12', 12) ?>
<div class="widget-head">
    <div>
        <h3>Accesos rapidos</h3><small><?= $esAdmin ? 'Modulos del sistema' : 'Modulos disponibles para tu cuenta' ?></small>
    </div>
</div>
<div class="widget-body">
    <div class="quick-list">
        <a class="quick-link" href="<?= e(url('modulos/productos/index.php')) ?>">
            <span class="module-icon"><i class="bi bi-box"></i></span>
            <span><strong>Productos</strong><span class="sub">Catalogo, filtros y stock</span></span>
        </a>
        <a class="quick-link" href="<?= e(url('modulos/movimientos/index.php')) ?>">
            <span class="module-icon"><i class="bi bi-arrow-left-right"></i></span>
            <span><strong>Movimientos</strong><span class="sub">Kardex de entradas y salidas</span></span>
        </a>
        <?php if ($esAdmin): ?>
            <a class="quick-link" href="<?= e(url('modulos/categorias/index.php')) ?>">
                <span class="module-icon"><i class="bi bi-tags"></i></span>
                <span><strong>Categorias</strong><span class="sub">Lineas de productos</span></span>
            </a>
            <a class="quick-link" href="<?= e(url('modulos/proveedores/index.php')) ?>">
                <span class="module-icon"><i class="bi bi-truck"></i></span>
                <span><strong>Proveedores</strong><span class="sub">RUC, telefono y contacto</span></span>
            </a>
            <a class="quick-link" href="<?= e(url('modulos/usuarios/index.php')) ?>">
                <span class="module-icon"><i class="bi bi-people"></i></span>
                <span><strong>Usuarios</strong><span class="sub"><?= $totalUsuarios ?> cuentas activas</span></span>
            </a>
        <?php endif; ?>
    </div>
</div>
</section>
<?php
$widgets['accesos'] = ob_get_clean();

// Orden por defecto y widgets que arrancan guardados en la bandeja.
$ordenVisible = [
    'kpi-productos',
    'kpi-stock',
    'kpi-movimientos',
    $esAdmin ? 'kpi-valor' : 'kpi-salidas',
    'chart-1',
    'semana',
    'movimientos',
    'stock-bajo',
    'accesos'
];
if ($esAdmin) {
    // El widget de ventas va justo despues del resumen de la semana.
    array_splice($ordenVisible, array_search('semana', $ordenVisible, true) + 1, 0, 'ventas');
}
$ordenOculto  = $esAdmin ? ['kpi-salidas', 'chart-2'] : ['chart-2'];
?>

<div class="dash" id="dash" data-usuario="<?= (int) ($usuarioActual['id_usuario'] ?? 0) ?>">
    <section class="page-head">
        <div>
            <div class="eyebrow"><i class="bi bi-grid-1x2"></i> Resumen general</div>
            <h1>Panel de control</h1>
            <p class="lead-text">
                Bienvenido, <?= e($usuarioActual['nombre_completo'] ?? '') ?>.
                <?= $esAdmin ? 'Tienes acceso completo al sistema.' : 'Tu cuenta puede consultar productos y registrar salidas.' ?>
            </p>
        </div>
        <div class="d-flex flex-wrap gap-2">
            <button type="button" class="btn btn-secondary" id="btnEditarPanel" aria-pressed="false">
                <i class="bi bi-layout-text-window-reverse me-1"></i> <span>Editar panel</span>
            </button>
            <a href="<?= e(url('modulos/movimientos/registrar.php')) ?>" class="btn btn-primary">
                <i class="bi bi-arrow-left-right me-1"></i>
                <?= $esAdmin ? 'Registrar movimiento' : 'Registrar salida' ?>
            </a>
            <?php if ($esAdmin): ?>
                <a href="<?= e(url('modulos/productos/crear.php')) ?>" class="btn btn-secondary">
                    <i class="bi bi-box-seam me-1"></i> Nuevo producto
                </a>
            <?php endif; ?>
        </div>
    </section>

    <div class="dash-toolbar" role="region" aria-label="Edicion del panel">
        <span><i class="bi bi-hand-index-thumb me-1"></i> Arrastra los widgets para reordenarlos, cambia su ancho o quitalos.</span>
        <span class="spacer"></span>
        <button type="button" class="btn btn-sm btn-secondary" id="btnRestablecer"><i class="bi bi-arrow-counterclockwise me-1"></i> Restablecer</button>
        <button type="button" class="btn btn-sm btn-primary" id="btnListo"><i class="bi bi-check2 me-1"></i> Listo</button>
    </div>

    <div class="widget-tray" id="widgetTray" aria-live="polite">
        <p class="tray-title">Widgets disponibles <span class="text-dim fw-normal">- arrastralos al panel o haz clic para agregarlos</span></p>
        <div class="tray-list" id="trayList"></div>
    </div>

    <div class="dash-grid" id="dashGrid">
        <?php foreach ($ordenVisible as $idW): ?>
            <?= $widgets[$idW] ?>
        <?php endforeach; ?>
    </div>

    <div id="widgetStore" hidden>
        <?php foreach ($ordenOculto as $idW): ?>
            <?= $widgets[$idW] ?>
        <?php endforeach; ?>
    </div>
</div>

<script type="application/json" id="dashData">
    <?= json_encode($datosPanel, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>
</script>

<?php
$scriptsPagina = [
    'https://cdn.jsdelivr.net/npm/chart.js@4.4.3/dist/chart.umd.js',
    url('assets/js/dashboard.js') . '?v=2',
];
require_once __DIR__ . '/includes/footer.php';
?>