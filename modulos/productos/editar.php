<?php
require_once __DIR__ . '/../../config/conexion.php';
require_once __DIR__ . '/../../includes/auth.php';
requiere_admin();

$idProducto = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT) ?: 0;

if ($idProducto <= 0) {
    set_flash('danger', 'Identificador de producto no valido.');
    redirigir('index.php');
}

$stmt = $pdo->prepare("SELECT * FROM productos WHERE id_producto = :id");
$stmt->execute([':id' => $idProducto]);
$producto = $stmt->fetch();

if (!$producto) {
    set_flash('danger', 'Producto no encontrado.');
    redirigir('index.php');
}

$categorias = $pdo->query("SELECT id_categoria, nombre_categoria FROM categorias ORDER BY nombre_categoria")->fetchAll();
$proveedores = $pdo->query("SELECT id_proveedor, razon_social FROM proveedores ORDER BY razon_social")->fetchAll();

$errores = [];
$datos = [
    'codigo_sku'      => $producto['codigo_sku'],
    'nombre_producto' => $producto['nombre_producto'],
    'id_categoria'    => $producto['id_categoria'],
    'id_proveedor'    => $producto['id_proveedor'],
    'precio_unitario' => $producto['precio_unitario'],
    'stock_actual'    => $producto['stock_actual'],
    'stock_minimo'    => $producto['stock_minimo'],
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $datos['codigo_sku']      = strtoupper(trim($_POST['codigo_sku'] ?? ''));
    $datos['nombre_producto'] = trim($_POST['nombre_producto'] ?? '');
    $datos['id_categoria']    = filter_input(INPUT_POST, 'id_categoria', FILTER_VALIDATE_INT) ?: 0;
    $datos['id_proveedor']    = filter_input(INPUT_POST, 'id_proveedor', FILTER_VALIDATE_INT) ?: 0;
    $datos['precio_unitario'] = filter_input(INPUT_POST, 'precio_unitario', FILTER_VALIDATE_FLOAT);
    $datos['stock_actual']    = filter_input(INPUT_POST, 'stock_actual', FILTER_VALIDATE_INT);
    $datos['stock_minimo']    = filter_input(INPUT_POST, 'stock_minimo', FILTER_VALIDATE_INT);

    if ($datos['codigo_sku'] === '' || strlen($datos['codigo_sku']) > 30) {
        $errores[] = 'El codigo SKU es obligatorio y debe tener maximo 30 caracteres.';
    }
    if ($datos['nombre_producto'] === '' || strlen($datos['nombre_producto']) > 120) {
        $errores[] = 'El nombre del producto es obligatorio y debe tener maximo 120 caracteres.';
    }
    if ($datos['id_categoria'] <= 0) {
        $errores[] = 'Debes seleccionar una categoria valida.';
    }
    if ($datos['id_proveedor'] <= 0) {
        $errores[] = 'Debes seleccionar un proveedor valido.';
    }
    if ($datos['precio_unitario'] === false || $datos['precio_unitario'] === null || $datos['precio_unitario'] <= 0) {
        $errores[] = 'El precio unitario debe ser un numero mayor a 0.';
    }
    if ($datos['stock_actual'] === false || $datos['stock_actual'] === null || $datos['stock_actual'] < 0) {
        $errores[] = 'El stock actual no puede ser negativo.';
    }
    if ($datos['stock_minimo'] === false || $datos['stock_minimo'] === null || $datos['stock_minimo'] < 0) {
        $errores[] = 'El stock minimo no puede ser negativo.';
    }

    if (empty($errores)) {
        try {
            $sql = "UPDATE productos
                       SET id_categoria = :id_categoria,
                           id_proveedor = :id_proveedor,
                           codigo_sku = :codigo_sku,
                           nombre_producto = :nombre_producto,
                           precio_unitario = :precio_unitario,
                           stock_actual = :stock_actual,
                           stock_minimo = :stock_minimo
                     WHERE id_producto = :id_producto";
            $stmt = $pdo->prepare($sql);
            $stmt->execute([
                ':id_categoria'    => $datos['id_categoria'],
                ':id_proveedor'    => $datos['id_proveedor'],
                ':codigo_sku'      => $datos['codigo_sku'],
                ':nombre_producto' => $datos['nombre_producto'],
                ':precio_unitario' => $datos['precio_unitario'],
                ':stock_actual'    => $datos['stock_actual'],
                ':stock_minimo'    => $datos['stock_minimo'],
                ':id_producto'     => $idProducto,
            ]);

            set_flash('success', 'Producto actualizado correctamente.');
            redirigir('index.php');
        } catch (PDOException $e) {
            if ($e->getCode() === '23000') {
                $errores[] = 'Ya existe otro producto con ese codigo SKU.';
            } else {
                $errores[] = 'Error al actualizar el producto.';
            }
        }
    }
}

$tituloPagina = 'Editar producto';
require_once __DIR__ . '/../../includes/header.php';
?>

<section class="page-head">
    <div>
        <div class="eyebrow"><i class="bi bi-pencil-square"></i> Productos</div>
        <h1>Editar producto</h1>
        <p class="lead-text">Actualiza los datos del articulo y guarda los cambios.</p>
    </div>
    <a href="index.php" class="btn btn-secondary">
        <i class="bi bi-arrow-left me-1"></i> Volver al listado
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
            <div class="col-md-4">
                <label class="form-label" for="codigo_sku">Codigo SKU *</label>
                <input type="text" id="codigo_sku" name="codigo_sku" class="form-control"
                       maxlength="30" value="<?= e((string) $datos['codigo_sku']) ?>" required>
            </div>
            <div class="col-md-8">
                <label class="form-label" for="nombre_producto">Nombre del producto *</label>
                <input type="text" id="nombre_producto" name="nombre_producto" class="form-control"
                       maxlength="120" value="<?= e((string) $datos['nombre_producto']) ?>" required>
            </div>

            <div class="col-md-6">
                <label class="form-label" for="id_categoria">Categoria *</label>
                <select id="id_categoria" name="id_categoria" class="form-select" required>
                    <option value="">Seleccione una categoria...</option>
                    <?php foreach ($categorias as $cat): ?>
                        <option value="<?= (int) $cat['id_categoria'] ?>"
                            <?= (int) $datos['id_categoria'] === (int) $cat['id_categoria'] ? 'selected' : '' ?>>
                            <?= e($cat['nombre_categoria']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-6">
                <label class="form-label" for="id_proveedor">Proveedor *</label>
                <select id="id_proveedor" name="id_proveedor" class="form-select" required>
                    <option value="">Seleccione un proveedor...</option>
                    <?php foreach ($proveedores as $prov): ?>
                        <option value="<?= (int) $prov['id_proveedor'] ?>"
                            <?= (int) $datos['id_proveedor'] === (int) $prov['id_proveedor'] ? 'selected' : '' ?>>
                            <?= e($prov['razon_social']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="col-md-4">
                <label class="form-label" for="precio_unitario">Precio unitario (S/) *</label>
                <input type="number" step="0.01" min="0.01" id="precio_unitario" name="precio_unitario"
                       class="form-control" value="<?= e((string) $datos['precio_unitario']) ?>" required>
            </div>
            <div class="col-md-4">
                <label class="form-label" for="stock_actual">Stock actual *</label>
                <input type="number" min="0" id="stock_actual" name="stock_actual" class="form-control"
                       value="<?= e((string) $datos['stock_actual']) ?>" required>
            </div>
            <div class="col-md-4">
                <label class="form-label" for="stock_minimo">Stock minimo *</label>
                <input type="number" min="0" id="stock_minimo" name="stock_minimo" class="form-control"
                       value="<?= e((string) $datos['stock_minimo']) ?>" required>
            </div>
        </div>

        <hr class="divider-soft">

        <div class="d-flex flex-wrap gap-2">
            <button type="submit" class="btn btn-primary">
                <i class="bi bi-check2 me-1"></i> Actualizar producto
            </button>
            <a href="index.php" class="btn btn-secondary">Cancelar</a>
        </div>
    </form>
</div>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
