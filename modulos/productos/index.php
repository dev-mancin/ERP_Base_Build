<?php
require_once __DIR__ . '/../../config/conexion.php';
$tituloPagina = 'Productos';
require_once __DIR__ . '/../../includes/header.php';

$buscar = trim($_GET['buscar'] ?? '');
$idCategoria = filter_input(INPUT_GET, 'id_categoria', FILTER_VALIDATE_INT) ?: 0;
$soloBajoStock = isset($_GET['bajo_stock']) && $_GET['bajo_stock'] === '1';

$categorias = $pdo->query("SELECT id_categoria, nombre_categoria FROM categorias ORDER BY nombre_categoria")->fetchAll();

$sql = "SELECT
            p.id_producto,
            p.codigo_sku,
            p.nombre_producto,
            p.precio_unitario,
            p.stock_actual,
            p.stock_minimo,
            c.nombre_categoria,
            pr.razon_social AS proveedor
        FROM productos p
        INNER JOIN categorias c ON p.id_categoria = c.id_categoria
        INNER JOIN proveedores pr ON p.id_proveedor = pr.id_proveedor
        WHERE 1 = 1";

$params = [];

if ($buscar !== '') {
    $sql .= " AND (p.nombre_producto LIKE :buscar1 OR p.codigo_sku LIKE :buscar2)";
    $params[':buscar1'] = '%' . $buscar . '%';
    $params[':buscar2'] = '%' . $buscar . '%';
}

if ($idCategoria > 0) {
    $sql .= " AND p.id_categoria = :id_categoria";
    $params[':id_categoria'] = $idCategoria;
}

if ($soloBajoStock) {
    $sql .= " AND p.stock_actual <= p.stock_minimo";
}

$sql .= " ORDER BY p.nombre_producto ASC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$productos = $stmt->fetchAll();
?>

<section class="page-head">
    <div>
        <div class="eyebrow"><i class="bi bi-box"></i> Inventario</div>
        <h1>Productos</h1>
        <p class="lead-text">Catalogo con datos relacionados de categoria y proveedor.</p>
    </div>
    <div class="d-flex flex-wrap gap-2">
        <a href="<?= e(url('modulos/movimientos/registrar.php')) ?>" class="btn btn-secondary">
            <i class="bi bi-arrow-left-right me-1"></i> Movimiento
        </a>
        <?php if ($esAdmin): ?>
            <a href="crear.php" class="btn btn-primary">
                <i class="bi bi-plus-lg me-1"></i> Nuevo producto
            </a>
        <?php endif; ?>
    </div>
</section>

<form method="GET" class="filter-bar">
    <div class="row g-2 align-items-end">
        <div class="col-lg-5">
            <label class="form-label" for="buscar">Buscar</label>
            <div class="input-icon-group">
                <i class="bi bi-search"></i>
                <input type="text" id="buscar" name="buscar" class="form-control"
                       placeholder="Nombre o codigo SKU..." value="<?= e($buscar) ?>">
            </div>
        </div>
        <div class="col-lg-3 col-md-6">
            <label class="form-label" for="id_categoria">Categoria</label>
            <select name="id_categoria" id="id_categoria" class="form-select">
                <option value="">Todas las categorias</option>
                <?php foreach ($categorias as $cat): ?>
                    <option value="<?= (int) $cat['id_categoria'] ?>"
                        <?= $idCategoria === (int) $cat['id_categoria'] ? 'selected' : '' ?>>
                        <?= e($cat['nombre_categoria']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-lg-2 col-md-6">
            <div class="form-check mb-2">
                <input class="form-check-input" type="checkbox" name="bajo_stock" value="1"
                       id="bajoStock" <?= $soloBajoStock ? 'checked' : '' ?>>
                <label class="form-check-label" for="bajoStock">Solo stock bajo</label>
            </div>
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
                    <th>SKU</th>
                    <th>Producto</th>
                    <th>Categoria</th>
                    <th>Proveedor</th>
                    <th class="text-end">Precio (S/)</th>
                    <th class="text-center">Stock</th>
                    <?php if ($esAdmin): ?>
                        <th class="text-end">Acciones</th>
                    <?php endif; ?>
                </tr>
            </thead>
            <tbody>
            <?php if (empty($productos)): ?>
                <tr>
                    <td colspan="<?= $esAdmin ? 7 : 6 ?>">
                        <div class="empty-state">
                            <i class="bi bi-search"></i>
                            <p>No se encontraron productos con esos criterios.</p>
                        </div>
                    </td>
                </tr>
            <?php else: ?>
                <?php foreach ($productos as $prod): ?>
                    <?php $esBajo = (int) $prod['stock_actual'] <= (int) $prod['stock_minimo']; ?>
                    <tr>
                        <td><code><?= e($prod['codigo_sku']) ?></code></td>
                        <td class="fw-semibold"><?= e($prod['nombre_producto']) ?></td>
                        <td class="text-soft"><?= e($prod['nombre_categoria']) ?></td>
                        <td class="text-soft"><?= e($prod['proveedor']) ?></td>
                        <td class="text-end"><?= money((float) $prod['precio_unitario']) ?></td>
                        <td class="text-center">
                            <span class="badge <?= $esBajo ? 'badge-stock-low' : 'badge-stock-ok' ?>">
                                <?= (int) $prod['stock_actual'] ?> / min <?= (int) $prod['stock_minimo'] ?>
                            </span>
                        </td>
                        <?php if ($esAdmin): ?>
                            <td class="text-end text-nowrap">
                                <a href="editar.php?id=<?= (int) $prod['id_producto'] ?>" class="btn btn-sm btn-outline-primary">
                                    <i class="bi bi-pencil"></i>
                                </a>
                                <form method="POST" action="eliminar.php" class="d-inline form-eliminar"
                                      data-nombre="<?= e($prod['nombre_producto']) ?>">
                                    <input type="hidden" name="id_producto" value="<?= (int) $prod['id_producto'] ?>">
                                    <button type="submit" class="btn btn-sm btn-outline-danger">
                                        <i class="bi bi-trash"></i>
                                    </button>
                                </form>
                            </td>
                        <?php endif; ?>
                    </tr>
                <?php endforeach; ?>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
