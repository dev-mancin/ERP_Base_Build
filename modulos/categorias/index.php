<?php
require_once __DIR__ . '/../../config/conexion.php';
require_once __DIR__ . '/../../includes/auth.php';
requiere_admin();
$tituloPagina = 'Categorias';
require_once __DIR__ . '/../../includes/header.php';

$categorias = $pdo->query(
    "SELECT c.id_categoria, c.nombre_categoria, c.descripcion,
            COUNT(p.id_producto) AS total_productos
     FROM categorias c
     LEFT JOIN productos p ON p.id_categoria = c.id_categoria
     GROUP BY c.id_categoria, c.nombre_categoria, c.descripcion
     ORDER BY c.nombre_categoria ASC"
)->fetchAll();
?>

<section class="page-head">
    <div>
        <div class="eyebrow"><i class="bi bi-tags"></i> Catalogos</div>
        <h1>Categorias</h1>
        <p class="lead-text">Clasificacion de los productos de Base &amp; Build.</p>
    </div>
    <a href="crear.php" class="btn btn-primary">
        <i class="bi bi-plus-lg me-1"></i> Nueva categoria
    </a>
</section>

<div class="table-shell">
    <div class="table-responsive">
        <table class="table">
            <thead>
                <tr>
                    <th style="width:90px;">ID</th>
                    <th>Categoria</th>
                    <th>Descripcion</th>
                    <th class="text-center">Productos</th>
                    <th class="text-end">Acciones</th>
                </tr>
            </thead>
            <tbody>
            <?php if (empty($categorias)): ?>
                <tr>
                    <td colspan="5">
                        <div class="empty-state">
                            <i class="bi bi-tags"></i>
                            <p>No hay categorias registradas.</p>
                        </div>
                    </td>
                </tr>
            <?php else: ?>
                <?php foreach ($categorias as $cat): ?>
                    <tr>
                        <td class="text-dim">#<?= (int) $cat['id_categoria'] ?></td>
                        <td class="fw-semibold"><?= e($cat['nombre_categoria']) ?></td>
                        <td class="text-soft"><?= e($cat['descripcion'] ?? '') ?></td>
                        <td class="text-center">
                            <span class="badge badge-neutral">
                                <i class="bi bi-box me-1"></i><?= (int) $cat['total_productos'] ?>
                            </span>
                        </td>
                        <td class="text-end text-nowrap">
                            <a href="editar.php?id=<?= (int) $cat['id_categoria'] ?>" class="btn btn-sm btn-outline-primary">
                                <i class="bi bi-pencil"></i>
                            </a>
                            <form method="POST" action="eliminar.php" class="d-inline form-eliminar"
                                  data-nombre="<?= e($cat['nombre_categoria']) ?>">
                                <input type="hidden" name="id_categoria" value="<?= (int) $cat['id_categoria'] ?>">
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

<div class="glass-card-soft mt-3 p-3">
    <div class="d-flex align-items-start gap-2 text-soft" style="font-size:.85rem;">
        <i class="bi bi-info-circle mt-1" style="color:var(--accent);"></i>
        <span>Una categoria con productos asociados no puede eliminarse. El sistema protege la integridad referencial.</span>
    </div>
</div>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
