<?php
require_once __DIR__ . '/../../config/conexion.php';
require_once __DIR__ . '/../../includes/auth.php';
requiere_admin();
$tituloPagina = 'Proveedores';
require_once __DIR__ . '/../../includes/header.php';

$buscar = trim($_GET['buscar'] ?? '');

$sql = "SELECT pr.id_proveedor, pr.ruc_dni, pr.razon_social, pr.telefono, pr.contacto,
               COUNT(p.id_producto) AS total_productos
        FROM proveedores pr
        LEFT JOIN productos p ON p.id_proveedor = pr.id_proveedor
        WHERE 1 = 1";
$params = [];

if ($buscar !== '') {
    $sql .= " AND (pr.razon_social LIKE :buscar1 OR pr.ruc_dni LIKE :buscar2)";
    $params[':buscar1'] = '%' . $buscar . '%';
    $params[':buscar2'] = '%' . $buscar . '%';
}

$sql .= " GROUP BY pr.id_proveedor, pr.ruc_dni, pr.razon_social, pr.telefono, pr.contacto
          ORDER BY pr.razon_social ASC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$proveedores = $stmt->fetchAll();
?>

<section class="page-head">
    <div>
        <div class="eyebrow"><i class="bi bi-truck"></i> Catalogos</div>
        <h1>Proveedores</h1>
        <p class="lead-text">Empresas que abastecen el inventario de Base &amp; Build.</p>
    </div>
    <a href="crear.php" class="btn btn-primary">
        <i class="bi bi-plus-lg me-1"></i> Nuevo proveedor
    </a>
</section>

<form method="GET" class="filter-bar">
    <div class="row g-2 align-items-end">
        <div class="col-md-8">
            <label class="form-label" for="buscar">Buscar proveedor</label>
            <div class="input-icon-group">
                <i class="bi bi-search"></i>
                <input type="text" id="buscar" name="buscar" class="form-control"
                       placeholder="Razon social o RUC/DNI..." value="<?= e($buscar) ?>">
            </div>
        </div>
        <div class="col-md-4 d-grid">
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
                    <th>RUC / DNI</th>
                    <th>Razon social</th>
                    <th>Telefono</th>
                    <th>Contacto</th>
                    <th class="text-center">Productos</th>
                    <th class="text-end">Acciones</th>
                </tr>
            </thead>
            <tbody>
            <?php if (empty($proveedores)): ?>
                <tr>
                    <td colspan="6">
                        <div class="empty-state">
                            <i class="bi bi-truck"></i>
                            <p>No se encontraron proveedores.</p>
                        </div>
                    </td>
                </tr>
            <?php else: ?>
                <?php foreach ($proveedores as $prov): ?>
                    <tr>
                        <td><code><?= e($prov['ruc_dni']) ?></code></td>
                        <td class="fw-semibold"><?= e($prov['razon_social']) ?></td>
                        <td class="text-soft"><?= e($prov['telefono'] ?? '') ?></td>
                        <td class="text-soft"><?= e($prov['contacto'] ?? '') ?></td>
                        <td class="text-center">
                            <span class="badge badge-neutral">
                                <i class="bi bi-box me-1"></i><?= (int) $prov['total_productos'] ?>
                            </span>
                        </td>
                        <td class="text-end text-nowrap">
                            <a href="editar.php?id=<?= (int) $prov['id_proveedor'] ?>" class="btn btn-sm btn-outline-primary">
                                <i class="bi bi-pencil"></i>
                            </a>
                            <form method="POST" action="eliminar.php" class="d-inline form-eliminar"
                                  data-nombre="<?= e($prov['razon_social']) ?>">
                                <input type="hidden" name="id_proveedor" value="<?= (int) $prov['id_proveedor'] ?>">
                                <button type="submit" class="btn btn-sm btn-outline-danger">
                                    <i class="bi bi-trash"></i>
                                </button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
