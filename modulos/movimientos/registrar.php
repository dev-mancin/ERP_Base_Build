<?php
require_once __DIR__ . '/../../config/conexion.php';
require_once __DIR__ . '/../../includes/auth.php';
requiere_login();

$esAdmin = es_admin();

$productos = $pdo->query(
    "SELECT id_producto, codigo_sku, nombre_producto, stock_actual
     FROM productos
     ORDER BY nombre_producto"
)->fetchAll();

$sqlTipos = "SELECT id_tipo, nombre_tipo, efecto_stock
             FROM tipos_movimiento";
if (!$esAdmin) {
    $sqlTipos .= " WHERE efecto_stock = -1";
}
$sqlTipos .= " ORDER BY id_tipo";

$tipos = $pdo->query($sqlTipos)->fetchAll();

$errores = [];
$datos = [
    'id_producto' => '',
    'id_tipo'     => $esAdmin ? '' : ($tipos[0]['id_tipo'] ?? ''),
    'cantidad'    => '',
    'observacion' => '',
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $datos['id_producto'] = filter_input(INPUT_POST, 'id_producto', FILTER_VALIDATE_INT) ?: 0;
    $datos['id_tipo']     = filter_input(INPUT_POST, 'id_tipo', FILTER_VALIDATE_INT) ?: 0;
    $datos['cantidad']    = filter_input(INPUT_POST, 'cantidad', FILTER_VALIDATE_INT) ?: 0;
    $datos['observacion'] = trim($_POST['observacion'] ?? '');

    if ($datos['id_producto'] <= 0) {
        $errores[] = 'Selecciona un producto.';
    }
    if ($datos['id_tipo'] <= 0) {
        $errores[] = 'Selecciona el tipo de movimiento.';
    }
    if ($datos['cantidad'] <= 0) {
        $errores[] = 'La cantidad debe ser mayor a 0.';
    }
    if (strlen($datos['observacion']) > 255) {
        $errores[] = 'La observacion no puede superar 255 caracteres.';
    }

    if (empty($errores)) {
        try {
            $pdo->beginTransaction();

            $stmtTipo = $pdo->prepare("SELECT nombre_tipo, efecto_stock FROM tipos_movimiento WHERE id_tipo = :id_tipo");
            $stmtTipo->execute([':id_tipo' => $datos['id_tipo']]);
            $tipo = $stmtTipo->fetch();

            $stmtProd = $pdo->prepare("SELECT stock_actual, nombre_producto FROM productos WHERE id_producto = :id_producto FOR UPDATE");
            $stmtProd->execute([':id_producto' => $datos['id_producto']]);
            $prod = $stmtProd->fetch();

            if (!$tipo || !$prod) {
                throw new RuntimeException('Datos de producto o tipo de movimiento invalidos.');
            }

            if (!$esAdmin && (int) $tipo['efecto_stock'] !== -1) {
                throw new RuntimeException('Tu cuenta de vendedor solo puede registrar salidas de stock.');
            }

            $nuevoStock = (int) $prod['stock_actual'] + ((int) $tipo['efecto_stock'] * $datos['cantidad']);
            if ($nuevoStock < 0) {
                throw new RuntimeException('Stock insuficiente para realizar la salida. Stock disponible: ' . (int) $prod['stock_actual']);
            }

            $stmtIns = $pdo->prepare(
                "INSERT INTO movimientos_inventario (id_producto, id_tipo, id_usuario, cantidad, observacion)
                 VALUES (:id_producto, :id_tipo, :id_usuario, :cantidad, :observacion)"
            );
            $stmtIns->execute([
                ':id_producto' => $datos['id_producto'],
                ':id_tipo'     => $datos['id_tipo'],
                ':id_usuario'  => (int) (usuario_actual()['id_usuario'] ?? 0) ?: null,
                ':cantidad'    => $datos['cantidad'],
                ':observacion' => $datos['observacion'] !== '' ? $datos['observacion'] : null,
            ]);

            $stmtUpd = $pdo->prepare("UPDATE productos SET stock_actual = :stock WHERE id_producto = :id_producto");
            $stmtUpd->execute([
                ':stock'       => $nuevoStock,
                ':id_producto' => $datos['id_producto'],
            ]);

            $pdo->commit();
            set_flash('success', 'Movimiento registrado. Nuevo stock: ' . $nuevoStock . ' unidades.');
            redirigir('index.php');
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            $errores[] = $e->getMessage();
        }
    }
}

$tituloPagina = 'Registrar movimiento';
require_once __DIR__ . '/../../includes/header.php';
?>

<section class="page-head">
    <div>
        <div class="eyebrow"><i class="bi bi-arrow-left-right"></i> Movimientos</div>
        <h1><?= $esAdmin ? 'Registrar movimiento de stock' : 'Registrar salida de stock' ?></h1>
        <p class="lead-text">
            <?php if ($esAdmin): ?>
                La entrada suma stock y la salida resta stock. Todo se guarda en una sola transaccion.
            <?php else: ?>
                Tu cuenta de vendedor puede registrar salidas. El stock se descuenta de forma automatica.
            <?php endif; ?>
        </p>
    </div>
    <a href="index.php" class="btn btn-secondary">
        <i class="bi bi-arrow-left me-1"></i> Volver al kardex
    </a>
</section>

<?php if (!empty($errores)): ?>
    <div class="alert alert-danger glass-alert">
        <div class="d-flex align-items-start gap-2">
            <i class="bi bi-x-circle mt-1"></i>
            <ul class="mb-0">
                <?php foreach ($errores as $err): ?>
                    <li><?= e($err) ?></li>
                <?php endforeach; ?>
            </ul>
        </div>
    </div>
<?php endif; ?>

<div class="glass-card form-card">
    <form method="POST" novalidate>
        <div class="row g-3 g-lg-4">
            <div class="col-md-6">
                <label class="form-label" for="id_producto">Producto *</label>
                <select id="id_producto" name="id_producto" class="form-select" required>
                    <option value="">Seleccione un producto...</option>
                    <?php foreach ($productos as $p): ?>
                        <option value="<?= (int) $p['id_producto'] ?>"
                            <?= (int) $datos['id_producto'] === (int) $p['id_producto'] ? 'selected' : '' ?>>
                            <?= e($p['codigo_sku']) ?> - <?= e($p['nombre_producto']) ?> (Stock: <?= (int) $p['stock_actual'] ?>)
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-3">
                <label class="form-label" for="id_tipo">Tipo *</label>
                <select id="id_tipo" name="id_tipo" class="form-select" required>
                    <?php if ($esAdmin): ?>
                        <option value="">Seleccione...</option>
                    <?php endif; ?>
                    <?php foreach ($tipos as $t): ?>
                        <option value="<?= (int) $t['id_tipo'] ?>"
                            <?= (int) $datos['id_tipo'] === (int) $t['id_tipo'] ? 'selected' : '' ?>>
                            <?= e($t['nombre_tipo']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
                <?php if (!$esAdmin): ?>
                    <div class="form-text">Los vendedores solo registran salidas.</div>
                <?php endif; ?>
            </div>
            <div class="col-md-3">
                <label class="form-label" for="cantidad">Cantidad *</label>
                <input type="number" min="1" id="cantidad" name="cantidad" class="form-control"
                       placeholder="0" value="<?= e((string) $datos['cantidad']) ?>" required>
            </div>

            <div class="col-12">
                <label class="form-label" for="observacion">Observacion / documento</label>
                <input type="text" id="observacion" name="observacion" class="form-control"
                       maxlength="255" placeholder="Ej. Venta Boleta B001-280 o Compra Factura F001-120"
                       value="<?= e($datos['observacion']) ?>">
                <div class="form-text">Referencia del documento que respalda el movimiento.</div>
            </div>
        </div>

        <hr class="divider-soft">

        <div class="d-flex flex-wrap gap-2 align-items-center">
            <button type="submit" class="btn btn-success">
                <i class="bi bi-check2-circle me-1"></i>
                <?= $esAdmin ? 'Registrar movimiento' : 'Registrar salida' ?>
            </button>
            <a href="index.php" class="btn btn-secondary">Cancelar</a>
            <span class="text-dim ms-auto" style="font-size:.8rem;">
                <i class="bi bi-shield-check me-1"></i> Operacion protegida con transaccion SQL
            </span>
        </div>
    </form>
</div>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
