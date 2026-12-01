<?php
require_once __DIR__ . '/../../config/conexion.php';
require_once __DIR__ . '/../../includes/auth.php';
requiere_admin();

$tituloPagina = 'Usuarios';

$buscar = trim($_GET['buscar'] ?? '');

$sql = "SELECT u.id_usuario, u.nombre_completo, u.usuario, u.correo, u.rol, u.activo,
               u.fecha_creacion, u.ultimo_acceso,
               (SELECT COUNT(*) FROM movimientos_inventario m WHERE m.id_usuario = u.id_usuario) AS total_movimientos
        FROM usuarios u
        WHERE 1 = 1";
$params = [];

if ($buscar !== '') {
    $sql .= " AND (u.nombre_completo LIKE :b1 OR u.usuario LIKE :b2 OR u.correo LIKE :b3)";
    $params[':b1'] = '%' . $buscar . '%';
    $params[':b2'] = '%' . $buscar . '%';
    $params[':b3'] = '%' . $buscar . '%';
}

$sql .= " ORDER BY u.rol ASC, u.nombre_completo ASC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$usuarios = $stmt->fetchAll();

$totalCuentas   = (int) $pdo->query("SELECT COUNT(*) FROM usuarios")->fetchColumn();
$totalAdmins    = (int) $pdo->query("SELECT COUNT(*) FROM usuarios WHERE rol = 'administrador'")->fetchColumn();
$totalVendedores = (int) $pdo->query("SELECT COUNT(*) FROM usuarios WHERE rol = 'vendedor'")->fetchColumn();
$totalInactivas = (int) $pdo->query("SELECT COUNT(*) FROM usuarios WHERE activo = 0")->fetchColumn();

require_once __DIR__ . '/../../includes/header.php';
?>

<section class="page-head">
    <div>
        <div class="eyebrow"><i class="bi bi-people"></i> Seguridad</div>
        <h1>Usuarios del sistema</h1>
        <p class="lead-text">Crea cuentas de administrador y vendedor, y controla su acceso.</p>
    </div>
    <a href="crear.php" class="btn btn-primary">
        <i class="bi bi-person-plus me-1"></i> Nueva cuenta
    </a>
</section>

<div class="row g-3 mb-4">
    <div class="col-sm-6 col-xl-3">
        <div class="kpi-card">
            <div class="kpi-top">
                <span class="kpi-icon"><i class="bi bi-people"></i></span>
                <span class="badge badge-neutral">Total</span>
            </div>
            <div class="kpi-label">Cuentas registradas</div>
            <p class="kpi-value"><?= $totalCuentas ?></p>
        </div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="kpi-card is-teal">
            <div class="kpi-top">
                <span class="kpi-icon"><i class="bi bi-shield-check"></i></span>
                <span class="badge badge-neutral">Acceso total</span>
            </div>
            <div class="kpi-label">Administradores</div>
            <p class="kpi-value"><?= $totalAdmins ?></p>
        </div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="kpi-card is-amber">
            <div class="kpi-top">
                <span class="kpi-icon"><i class="bi bi-person-badge"></i></span>
                <span class="badge badge-neutral">Acceso limitado</span>
            </div>
            <div class="kpi-label">Vendedores</div>
            <p class="kpi-value"><?= $totalVendedores ?></p>
        </div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="kpi-card is-rose">
            <div class="kpi-top">
                <span class="kpi-icon"><i class="bi bi-person-dash"></i></span>
                <span class="badge badge-neutral">Bloqueadas</span>
            </div>
            <div class="kpi-label">Cuentas inactivas</div>
            <p class="kpi-value"><?= $totalInactivas ?></p>
        </div>
    </div>
</div>

<form method="GET" class="filter-bar">
    <div class="row g-2 align-items-end">
        <div class="col-md-8">
            <label class="form-label" for="buscar">Buscar cuenta</label>
            <div class="input-icon-group">
                <i class="bi bi-search"></i>
                <input type="text" id="buscar" name="buscar" class="form-control"
                       placeholder="Nombre, usuario o correo..." value="<?= e($buscar) ?>">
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
                    <th>Usuario</th>
                    <th>Correo</th>
                    <th>Rol</th>
                    <th class="text-center">Estado</th>
                    <th class="text-center">Movimientos</th>
                    <th>Ultimo acceso</th>
                    <th class="text-end">Acciones</th>
                </tr>
            </thead>
            <tbody>
            <?php if (empty($usuarios)): ?>
                <tr>
                    <td colspan="7">
                        <div class="empty-state">
                            <i class="bi bi-people"></i>
                            <p>No se encontraron cuentas con esos criterios.</p>
                        </div>
                    </td>
                </tr>
            <?php else: ?>
                <?php foreach ($usuarios as $u): ?>
                    <?php
                    $esMiCuenta = (int) $u['id_usuario'] === (int) ($usuarioActual['id_usuario'] ?? 0);
                    $esAdministrador = $u['rol'] === ROL_ADMIN;
                    ?>
                    <tr>
                        <td>
                            <div class="d-flex align-items-center gap-2">
                                <span class="user-avatar user-avatar-sm"><?= e(iniciales_usuario($u['nombre_completo'])) ?></span>
                                <div>
                                    <div class="fw-semibold">
                                        <?= e($u['nombre_completo']) ?>
                                        <?php if ($esMiCuenta): ?>
                                            <span class="badge badge-neutral ms-1">Tu</span>
                                        <?php endif; ?>
                                    </div>
                                    <small class="text-dim">@<?= e($u['usuario']) ?></small>
                                </div>
                            </div>
                        </td>
                        <td class="text-soft"><?= e($u['correo'] ?? '') ?></td>
                        <td>
                            <span class="badge <?= $esAdministrador ? 'badge-rol-admin' : 'badge-rol-vendedor' ?>">
                                <i class="bi <?= $esAdministrador ? 'bi-shield-check' : 'bi-person-badge' ?> me-1"></i>
                                <?= e(nombre_rol($u['rol'])) ?>
                            </span>
                        </td>
                        <td class="text-center">
                            <span class="badge <?= (int) $u['activo'] === 1 ? 'badge-estado-activo' : 'badge-estado-inactivo' ?>">
                                <?= (int) $u['activo'] === 1 ? 'Activa' : 'Inactiva' ?>
                            </span>
                        </td>
                        <td class="text-center text-soft"><?= (int) $u['total_movimientos'] ?></td>
                        <td class="text-soft text-nowrap">
                            <?= $u['ultimo_acceso'] ? e(fecha_legible($u['ultimo_acceso'])) : 'Sin ingreso' ?>
                        </td>
                        <td class="text-end text-nowrap">
                            <a href="editar.php?id=<?= (int) $u['id_usuario'] ?>" class="btn btn-sm btn-outline-primary">
                                <i class="bi bi-pencil"></i>
                            </a>
                            <?php if (!$esMiCuenta): ?>
                                <form method="POST" action="eliminar.php" class="d-inline form-eliminar"
                                      data-nombre="<?= e($u['nombre_completo']) ?>">
                                    <input type="hidden" name="id_usuario" value="<?= (int) $u['id_usuario'] ?>">
                                    <button type="submit" class="btn btn-sm btn-outline-danger">
                                        <i class="bi bi-trash"></i>
                                    </button>
                                </form>
                            <?php endif; ?>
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
        <i class="bi bi-shield-lock mt-1" style="color:var(--accent);"></i>
        <span>
            Las contrasenas se almacenan cifradas con <code>password_hash()</code>.
            No se puede eliminar la propia cuenta ni dejar el sistema sin administradores activos.
        </span>
    </div>
</div>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
