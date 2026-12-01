<?php
require_once __DIR__ . '/../../config/conexion.php';
$tituloPagina = 'Movimientos';
require_once __DIR__ . '/../../includes/header.php';

$idTipo = filter_input(INPUT_GET, 'id_tipo', FILTER_VALIDATE_INT) ?: 0;
$idProducto = filter_input(INPUT_GET, 'id_producto', FILTER_VALIDATE_INT) ?: 0;
$buscar = trim($_GET['buscar'] ?? '');

$tipos = $pdo->query("SELECT id_tipo, nombre_tipo FROM tipos_movimiento ORDER BY id_tipo")->fetchAll();
$productos = $pdo->query("SELECT id_producto, codigo_sku, nombre_producto FROM productos ORDER BY nombre_producto")->fetchAll();

$sql = "SELECT m.id_movimiento, m.cantidad, m.fecha_movimiento, m.observacion,
               p.codigo_sku, p.nombre_producto,
               t.nombre_tipo, t.efecto_stock,
               c.nombre_categoria,
               COALESCE(u.nombre_completo, 'Sistema') AS registrado_por
        FROM movimientos_inventario m
        INNER JOIN productos p ON m.id_producto = p.id_producto
        INNER JOIN tipos_movimiento t ON m.id_tipo = t.id_tipo
        INNER JOIN categorias c ON p.id_categoria = c.id_categoria
        LEFT JOIN usuarios u ON m.id_usuario = u.id_usuario
        WHERE 1 = 1";

$params = [];

if ($idTipo > 0) {
    $sql .= " AND m.id_tipo = :id_tipo";
    $params[':id_tipo'] = $idTipo;
}

if ($idProducto > 0) {
    $sql .= " AND m.id_producto = :id_producto";
    $params[':id_producto'] = $idProducto;
}

if ($buscar !== '') {
    $sql .= " AND (p.nombre_producto LIKE :buscar1 OR p.codigo_sku LIKE :buscar2 OR m.observacion LIKE :buscar3)";
    $params[':buscar1'] = '%' . $buscar . '%';
    $params[':buscar2'] = '%' . $buscar . '%';
    $params[':buscar3'] = '%' . $buscar . '%';
}

$sql .= " ORDER BY m.fecha_movimiento DESC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$movimientos = $stmt->fetchAll();

// Totales para el resumen superior
$totalEntradas = 0;
$totalSalidas = 0;
foreach ($movimientos as $m) {
    if ((int) $m['efecto_stock'] === 1) {
        $totalEntradas += (int) $m['cantidad'];
    } else {
        $totalSalidas += (int) $m['cantidad'];
    }
}
?>

<section class="page-head">
    <div>
        <div class="eyebrow"><i class="bi bi-arrow-left-right"></i> Inventario</div>
        <h1>Movimientos de inventario</h1>
        <p class="lead-text">Kardex de entradas y salidas con producto, categoria y tipo de movimiento.</p>
    </div>
    <a href="registrar.php" class="btn btn-primary">
        <i class="bi bi-plus-lg me-1"></i>
        <?= es_admin() ? 'Registrar movimiento' : 'Registrar salida' ?>
    </a>
</section>

<div class="row g-3 mb-4">
    <div class="col-sm-6 col-xl-3">
        <div class="kpi-card is-teal">
            <div class="kpi-top">
                <span class="kpi-icon"><i class="bi bi-box-arrow-in-down"></i></span>
            </div>
            <div class="kpi-label">Unidades ingresadas</div>
            <p class="kpi-value"><?= $totalEntradas ?></p>
        </div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="kpi-card is-rose">
            <div class="kpi-top">
                <span class="kpi-icon"><i class="bi bi-box-arrow-up"></i></span>
            </div>
            <div class="kpi-label">Unidades despachadas</div>
            <p class="kpi-value"><?= $totalSalidas ?></p>
        </div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="kpi-card">
            <div class="kpi-top">
                <span class="kpi-icon"><i class="bi bi-list-check"></i></span>
            </div>
            <div class="kpi-label">Movimientos listados</div>
            <p class="kpi-value"><?= count($movimientos) ?></p>
        </div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="kpi-card is-amber">
            <div class="kpi-top">
                <span class="kpi-icon"><i class="bi bi-activity"></i></span>
            </div>
            <div class="kpi-label">Balance neto</div>
            <p class="kpi-value"><?= $totalEntradas - $totalSalidas ?></p>
        </div>
    </div>
</div>

<form method="GET" class="filter-bar">
    <div class="row g-2 align-items-end">
        <div class="col-lg-4 col-md-6">
            <label class="form-label" for="buscar">Buscar</label>
            <div class="input-icon-group">
                <i class="bi bi-search"></i>
                <input type="text" id="buscar" name="buscar" class="form-control"
                       placeholder="Producto, SKU u observacion..." value="<?= e($buscar) ?>">
            </div>
        </div>
        <div class="col-lg-3 col-md-6">
            <label class="form-label" for="id_tipo">Tipo</label>
            <select name="id_tipo" id="id_tipo" class="form-select">
                <option value="">Todos los tipos</option>
                <?php foreach ($tipos as $t): ?>
                    <option value="<?= (int) $t['id_tipo'] ?>" <?= $idTipo === (int) $t['id_tipo'] ? 'selected' : '' ?>>
                        <?= e($t['nombre_tipo']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-lg-3 col-md-6">
            <label class="form-label" for="id_producto">Producto</label>
            <select name="id_producto" id="id_producto" class="form-select">
                <option value="">Todos los productos</option>
                <?php foreach ($productos as $p): ?>
                    <option value="<?= (int) $p['id_producto'] ?>" <?= $idProducto === (int) $p['id_producto'] ? 'selected' : '' ?>>
                        <?= e($p['codigo_sku']) ?> - <?= e($p['nombre_producto']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-lg-2 d-grid">
            <button type="submit" class="btn btn-primary">
                <i class="bi bi-funnel me-1"></i> Filtrar
            </button>
        </div>
    </div>
</form>

<div class="table-shell">
    <div class="table-responsive">
        <table class="table">
            <thead>
                <tr>
                    <th>Fecha</th>
                    <th>Producto</th>
                    <th>Categoria</th>
                    <th>Tipo</th>
                    <th class="text-center">Cantidad</th>
                    <th>Registrado por</th>
                    <th>Observacion</th>
                    <?php if ($esAdmin): ?>
                        <th class="text-end">Acciones</th>
                    <?php endif; ?>
                </tr>
            </thead>
            <tbody>
            <?php if (empty($movimientos)): ?>
                <tr>
                    <td colspan="<?= $esAdmin ? 8 : 7 ?>">
                        <div class="empty-state">
                            <i class="bi bi-arrow-left-right"></i>
                            <p>No hay movimientos que coincidan con los filtros.</p>
                        </div>
                    </td>
                </tr>
            <?php else: ?>
                <?php foreach ($movimientos as $mov): ?>
                    <?php $esEntrada = (int) $mov['efecto_stock'] === 1; ?>
                    <tr>
                        <td class="text-soft text-nowrap"><?= e(fecha_legible($mov['fecha_movimiento'])) ?></td>
                        <td>
                            <div class="fw-semibold"><?= e($mov['nombre_producto']) ?></div>
                            <code><?= e($mov['codigo_sku']) ?></code>
                        </td>
                        <td class="text-soft"><?= e($mov['nombre_categoria']) ?></td>
                        <td>
                            <span class="badge <?= $esEntrada ? 'badge-tipo-entrada' : 'badge-tipo-salida' ?>">
                                <i class="bi <?= $esEntrada ? 'bi-box-arrow-in-down' : 'bi-box-arrow-up' ?> me-1"></i>
                                <?= e($mov['nombre_tipo']) ?>
                            </span>
                        </td>
                        <td class="text-center fw-semibold"><?= (int) $mov['cantidad'] ?></td>
                        <td class="text-soft text-nowrap">
                            <i class="bi bi-person me-1"></i><?= e($mov['registrado_por']) ?>
                        </td>
                        <td class="text-soft"><?= e($mov['observacion'] ?? '') ?></td>
                        <?php if ($esAdmin): ?>
                            <td class="text-end text-nowrap">
                                <button type="button" class="btn btn-sm btn-outline-danger"
                                        data-bs-toggle="modal" data-bs-target="#modalEliminarMov"
                                        data-id="<?= (int) $mov['id_movimiento'] ?>"
                                        data-resumen="<?= e($mov['nombre_tipo'] . ' de ' . (int) $mov['cantidad'] . ' u. - ' . $mov['nombre_producto']) ?>"
                                        title="Eliminar movimiento" aria-label="Eliminar movimiento">
                                    <i class="bi bi-trash"></i>
                                </button>
                            </td>
                        <?php endif; ?>
                    </tr>
                <?php endforeach; ?>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php if ($esAdmin): ?>
<!-- Ventana de confirmacion: solo existe para el administrador -->
<div class="modal fade" id="modalEliminarMov" tabindex="-1" aria-labelledby="modalEliminarMovTitulo" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <form method="POST" action="eliminar.php" class="modal-content" autocomplete="off">
            <div class="modal-header">
                <h2 class="modal-title fs-5" id="modalEliminarMovTitulo">
                    <i class="bi bi-shield-lock me-2"></i>Eliminar movimiento
                </h2>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
            </div>
            <div class="modal-body">
                <p class="mb-3">Vas a eliminar: <strong data-mov-resumen></strong></p>
                <div class="alert alert-warning glass-alert py-2 px-3 mb-3">
                    <i class="bi bi-exclamation-triangle me-2"></i>
                    Se deshara su efecto en el stock del producto. Esta accion no se puede deshacer.
                </div>

                <input type="hidden" name="id_movimiento" value="" data-mov-id>
                <input type="hidden" name="volver" value="<?= e($_SERVER['QUERY_STRING'] ?? '') ?>">

                <label class="form-label" for="claveEliminacion">Clave de eliminacion</label>
                <div class="input-icon-group input-icon-right">
                    <i class="bi bi-key"></i>
                    <input type="password" id="claveEliminacion" name="clave_eliminacion" class="form-control"
                           placeholder="Ingresa la clave del administrador" autocomplete="new-password" required>
                    <button type="button" class="btn-reveal" data-reveal-clave aria-label="Mostrar clave">
                        <i class="bi bi-eye"></i>
                    </button>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                <button type="submit" class="btn btn-danger">
                    <i class="bi bi-trash me-1"></i> Eliminar movimiento
                </button>
            </div>
        </form>
    </div>
</div>
<?php endif; ?>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
