<?php
require_once __DIR__ . '/../../config/conexion.php';
require_once __DIR__ . '/../../includes/auth.php';
requiere_admin();

$idProveedor = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT) ?: 0;

if ($idProveedor <= 0) {
    set_flash('danger', 'Identificador de proveedor no valido.');
    redirigir('index.php');
}

$stmt = $pdo->prepare("SELECT * FROM proveedores WHERE id_proveedor = :id");
$stmt->execute([':id' => $idProveedor]);
$proveedor = $stmt->fetch();

if (!$proveedor) {
    set_flash('danger', 'Proveedor no encontrado.');
    redirigir('index.php');
}

$errores = [];
$datos = [
    'ruc_dni'      => $proveedor['ruc_dni'],
    'razon_social' => $proveedor['razon_social'],
    'telefono'     => $proveedor['telefono'] ?? '',
    'contacto'     => $proveedor['contacto'] ?? '',
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $datos['ruc_dni']      = trim($_POST['ruc_dni'] ?? '');
    $datos['razon_social'] = trim($_POST['razon_social'] ?? '');
    $datos['telefono']     = trim($_POST['telefono'] ?? '');
    $datos['contacto']     = trim($_POST['contacto'] ?? '');

    if ($datos['ruc_dni'] === '' || strlen($datos['ruc_dni']) > 20) {
        $errores[] = 'El RUC o DNI es obligatorio y debe tener maximo 20 caracteres.';
    }
    if ($datos['razon_social'] === '' || strlen($datos['razon_social']) > 120) {
        $errores[] = 'La razon social es obligatoria y debe tener maximo 120 caracteres.';
    }
    if ($datos['telefono'] !== '' && strlen($datos['telefono']) > 25) {
        $errores[] = 'El telefono no puede superar 25 caracteres.';
    }
    if ($datos['contacto'] !== '' && strlen($datos['contacto']) > 100) {
        $errores[] = 'El contacto no puede superar 100 caracteres.';
    }

    if (empty($errores)) {
        try {
            $sql = "UPDATE proveedores
                       SET ruc_dni = :ruc,
                           razon_social = :razon,
                           telefono = :telefono,
                           contacto = :contacto
                     WHERE id_proveedor = :id";
            $stmt = $pdo->prepare($sql);
            $stmt->execute([
                ':ruc'      => $datos['ruc_dni'],
                ':razon'    => $datos['razon_social'],
                ':telefono' => $datos['telefono'] !== '' ? $datos['telefono'] : null,
                ':contacto' => $datos['contacto'] !== '' ? $datos['contacto'] : null,
                ':id'       => $idProveedor,
            ]);

            set_flash('success', 'Proveedor actualizado correctamente.');
            redirigir('index.php');
        } catch (PDOException $e) {
            if ($e->getCode() === '23000') {
                $errores[] = 'Ya existe otro proveedor con ese RUC o DNI.';
            } else {
                $errores[] = 'Error al actualizar el proveedor.';
            }
        }
    }
}

$tituloPagina = 'Editar proveedor';
require_once __DIR__ . '/../../includes/header.php';
?>

<section class="page-head">
    <div>
        <div class="eyebrow"><i class="bi bi-pencil-square"></i> Proveedores</div>
        <h1>Editar proveedor</h1>
        <p class="lead-text">Actualiza los datos de contacto del proveedor.</p>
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
                <label class="form-label" for="ruc_dni">RUC / DNI *</label>
                <input type="text" id="ruc_dni" name="ruc_dni" class="form-control"
                       maxlength="20" value="<?= e($datos['ruc_dni']) ?>" required>
            </div>
            <div class="col-md-8">
                <label class="form-label" for="razon_social">Razon social *</label>
                <input type="text" id="razon_social" name="razon_social" class="form-control"
                       maxlength="120" value="<?= e($datos['razon_social']) ?>" required>
            </div>
            <div class="col-md-4">
                <label class="form-label" for="telefono">Telefono</label>
                <input type="text" id="telefono" name="telefono" class="form-control"
                       maxlength="25" value="<?= e($datos['telefono']) ?>">
            </div>
            <div class="col-md-4">
                <label class="form-label" for="contacto">Persona de contacto</label>
                <input type="text" id="contacto" name="contacto" class="form-control"
                       maxlength="100" value="<?= e($datos['contacto']) ?>">
            </div>
        </div>

        <hr class="divider-soft">

        <div class="d-flex flex-wrap gap-2">
            <button type="submit" class="btn btn-primary">
                <i class="bi bi-check2 me-1"></i> Actualizar proveedor
            </button>
            <a href="index.php" class="btn btn-secondary">Cancelar</a>
        </div>
    </form>
</div>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
