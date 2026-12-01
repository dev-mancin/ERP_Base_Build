<?php
require_once __DIR__ . '/../../config/conexion.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/ventas.php';
requiere_admin();
$tituloPagina = 'Ventas';
require_once __DIR__ . '/../../includes/header.php';

// Filtro elegido: dia, semana, mes, anio o fechas personalizadas.
$periodoPedido = (string) ($_GET['periodo'] ?? 'dia');
$rango   = rango_ventas($pdo, $periodoPedido, (string) ($_GET['desde'] ?? ''), (string) ($_GET['hasta'] ?? ''));
$periodo = $rango['periodo'];
$desde   = $rango['desde'];
$hasta   = $rango['hasta'];
$hoy     = fecha_hoy_bd($pdo);

$nombresPeriodo = [
    'dia'           => 'Hoy',
    'semana'        => 'Esta semana',
    'mes'           => 'Este mes',
    'anio'          => 'Este año',
    'personalizado' => 'Elegir fechas',
];
$textoPeriodo = $periodo === 'personalizado' ? 'Fechas elegidas' : $nombresPeriodo[$periodo];

// Detalle de las salidas del rango (cantidad x precio unitario).
$stmt = $pdo->prepare(
    "SELECT m.id_movimiento, m.cantidad, m.fecha_movimiento, m.observacion,
            p.codigo_sku, p.nombre_producto, p.precio_unitario,
            c.nombre_categoria,
            (m.cantidad * p.precio_unitario) AS subtotal,
            COALESCE(u.nombre_completo, 'Sistema') AS registrado_por
     FROM movimientos_inventario m
     INNER JOIN productos p ON m.id_producto = p.id_producto
     INNER JOIN tipos_movimiento t ON m.id_tipo = t.id_tipo
     INNER JOIN categorias c ON p.id_categoria = c.id_categoria
     LEFT JOIN usuarios u ON m.id_usuario = u.id_usuario
     WHERE t.efecto_stock = -1
       AND DATE(m.fecha_movimiento) BETWEEN :desde AND :hasta
     ORDER BY m.fecha_movimiento DESC"
);
$stmt->execute([':desde' => $desde, ':hasta' => $hasta]);
$ventas = $stmt->fetchAll();

// Totales para las tarjetas superiores
$totalVendido   = 0;
$totalUnidades  = 0;
foreach ($ventas as $v) {
    $totalVendido  += (float) $v['subtotal'];
    $totalUnidades += (int) $v['cantidad'];
}
$promedio = count($ventas) > 0 ? $totalVendido / count($ventas) : 0;
?>

<section class="page-head">
    <div>
        <div class="eyebrow"><i class="bi bi-cash-coin"></i> Inventario</div>
        <h1>Ventas</h1>
        <p class="lead-text">Total vendido a partir de las salidas de stock. <?= e($textoPeriodo) ?>: <?= e(texto_rango($desde, $hasta)) ?>.</p>
    </div>
    <a href="<?= e(url('modulos/movimientos/registrar.php')) ?>" class="btn btn-primary">
        <i class="bi bi-plus-lg me-1"></i> Registrar movimiento
    </a>
</section>

<div class="row g-3 mb-4">
    <div class="col-sm-6 col-xl-3">
        <div class="kpi-card is-rose">
            <div class="kpi-top">
                <span class="kpi-icon"><i class="bi bi-cash-coin"></i></span>
            </div>
            <div class="kpi-label">Total vendido</div>
            <p class="kpi-value">S/ <?= money($totalVendido) ?></p>
        </div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="kpi-card is-teal">
            <div class="kpi-top">
                <span class="kpi-icon"><i class="bi bi-box-arrow-up"></i></span>
            </div>
            <div class="kpi-label">Unidades vendidas</div>
            <p class="kpi-value"><?= $totalUnidades ?></p>
        </div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="kpi-card">
            <div class="kpi-top">
                <span class="kpi-icon"><i class="bi bi-list-check"></i></span>
            </div>
            <div class="kpi-label">Salidas registradas</div>
            <p class="kpi-value"><?= count($ventas) ?></p>
        </div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="kpi-card is-amber">
            <div class="kpi-top">
                <span class="kpi-icon"><i class="bi bi-receipt"></i></span>
            </div>
            <div class="kpi-label">Promedio por salida</div>
            <p class="kpi-value">S/ <?= money($promedio) ?></p>
        </div>
    </div>
</div>

<form method="GET" class="filter-bar">
    <div class="row g-2 align-items-end">
        <div class="col-lg-3 col-md-6">
            <label class="form-label" for="periodo">Periodo</label>
            <select name="periodo" id="periodo" class="form-select">
                <?php foreach ($nombresPeriodo as $clave => $texto): ?>
                    <option value="<?= e($clave) ?>" <?= $periodo === $clave ? 'selected' : '' ?>><?= e($texto) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-lg-3 col-md-6">
            <label class="form-label" for="desde">Desde</label>
            <input type="date" id="desde" name="desde" class="form-control" max="<?= e($hoy) ?>" value="<?= e($desde) ?>">
        </div>
        <div class="col-lg-3 col-md-6">
            <label class="form-label" for="hasta">Hasta</label>
            <input type="date" id="hasta" name="hasta" class="form-control" max="<?= e($hoy) ?>" value="<?= e($hasta) ?>">
        </div>
        <div class="col-lg-3 col-md-6 d-grid">
            <button type="submit" class="btn btn-primary">
                <i class="bi bi-funnel me-1"></i> Filtrar
            </button>
        </div>
    </div>
    <div class="form-text mt-2">Para ver un solo dia, elige "Elegir fechas" y pon la misma fecha en Desde y Hasta.</div>
</form>

<div class="table-shell">
    <div class="table-responsive">
        <table class="table">
            <thead>
                <tr>
                    <th>Fecha</th>
                    <th>Producto</th>
                    <th>Categoria</th>
                    <th class="text-center">Cantidad</th>
                    <th class="text-end">Precio unit. (S/)</th>
                    <th class="text-end">Subtotal (S/)</th>
                    <th>Registrado por</th>
                    <th>Observacion</th>
                </tr>
            </thead>
            <tbody>
            <?php if (empty($ventas)): ?>
                <tr>
                    <td colspan="8">
                        <div class="empty-state">
                            <i class="bi bi-cash-coin"></i>
                            <p>No hay ventas en el periodo elegido.</p>
                        </div>
                    </td>
                </tr>
            <?php else: ?>
                <?php foreach ($ventas as $v): ?>
                    <tr>
                        <td class="text-soft text-nowrap"><?= e(fecha_legible($v['fecha_movimiento'])) ?></td>
                        <td>
                            <div class="fw-semibold"><?= e($v['nombre_producto']) ?></div>
                            <code><?= e($v['codigo_sku']) ?></code>
                        </td>
                        <td class="text-soft"><?= e($v['nombre_categoria']) ?></td>
                        <td class="text-center fw-semibold"><?= (int) $v['cantidad'] ?></td>
                        <td class="text-end"><?= money((float) $v['precio_unitario']) ?></td>
                        <td class="text-end fw-semibold"><?= money((float) $v['subtotal']) ?></td>
                        <td class="text-soft text-nowrap"><i class="bi bi-person me-1"></i><?= e($v['registrado_por']) ?></td>
                        <td class="text-soft"><?= e($v['observacion'] ?? '') ?></td>
                    </tr>
                <?php endforeach; ?>
            <?php endif; ?>
            </tbody>
            <?php if (!empty($ventas)): ?>
            <tfoot>
                <tr>
                    <th colspan="3" class="text-end">Total</th>
                    <th class="text-center"><?= $totalUnidades ?></th>
                    <th></th>
                    <th class="text-end">S/ <?= money($totalVendido) ?></th>
                    <th colspan="2"></th>
                </tr>
            </tfoot>
            <?php endif; ?>
        </table>
    </div>
</div>
<p class="text-dim mt-2" style="font-size:.8rem;">
    <i class="bi bi-info-circle me-1"></i> El monto se calcula con el precio unitario actual de cada producto.
</p>

<?php
$scriptsPagina = [url('assets/js/ventas.js')];
require_once __DIR__ . '/../../includes/footer.php';
?>
