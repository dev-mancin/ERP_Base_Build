<?php
require_once __DIR__ . '/../../config/conexion.php';
require_once __DIR__ . '/../../includes/auth.php';
requiere_admin();

$idCategoria = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT) ?: 0;

if ($idCategoria <= 0) {
    set_flash('danger', 'Identificador de categoria no valido.');
    redirigir('index.php');
}

$stmt = $pdo->prepare("SELECT * FROM categorias WHERE id_categoria = :id");
$stmt->execute([':id' => $idCategoria]);
$categoria = $stmt->fetch();

if (!$categoria) {
    set_flash('danger', 'Categoria no encontrada.');
    redirigir('index.php');
}

$errores = [];
$datos = [
    'nombre_categoria' => $categoria['nombre_categoria'],
    'descripcion'      => $categoria['descripcion'] ?? '',
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $datos['nombre_categoria'] = trim($_POST['nombre_categoria'] ?? '');
    $datos['descripcion']      = trim($_POST['descripcion'] ?? '');

    if ($datos['nombre_categoria'] === '' || strlen($datos['nombre_categoria']) > 80) {
        $errores[] = 'El nombre de la categoria es obligatorio y debe tener maximo 80 caracteres.';
    }
    if (strlen($datos['descripcion']) > 255) {
        $errores[] = 'La descripcion no puede superar 255 caracteres.';
    }

    if (empty($errores)) {
        try {
            $sql = "UPDATE categorias
                       SET nombre_categoria = :nombre,
                           descripcion = :descripcion
                     WHERE id_categoria = :id";
            $stmt = $pdo->prepare($sql);
            $stmt->execute([
                ':nombre'      => $datos['nombre_categoria'],
                ':descripcion' => $datos['descripcion'] !== '' ? $datos['descripcion'] : null,
                ':id'          => $idCategoria,
            ]);

            set_flash('success', 'Categoria actualizada correctamente.');
            redirigir('index.php');
        } catch (PDOException $e) {
            if ($e->getCode() === '23000') {
                $errores[] = 'Ya existe otra categoria con ese nombre.';
            } else {
                $errores[] = 'Error al actualizar la categoria.';
            }
        }
    }
}

$tituloPagina = 'Editar categoria';
require_once __DIR__ . '/../../includes/header.php';
?>

<section class="page-head">
    <div>
        <div class="eyebrow"><i class="bi bi-pencil-square"></i> Categorias</div>
        <h1>Editar categoria</h1>
        <p class="lead-text">Modifica el nombre o la descripcion de la categoria.</p>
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
            <div class="col-md-6">
                <label class="form-label" for="nombre_categoria">Nombre de la categoria *</label>
                <input type="text" id="nombre_categoria" name="nombre_categoria" class="form-control"
                       maxlength="80" value="<?= e($datos['nombre_categoria']) ?>" required>
            </div>
            <div class="col-12">
                <label class="form-label" for="descripcion">Descripcion</label>
                <textarea id="descripcion" name="descripcion" class="form-control" rows="3"
                          maxlength="255"><?= e($datos['descripcion']) ?></textarea>
            </div>
        </div>

        <hr class="divider-soft">

        <div class="d-flex flex-wrap gap-2">
            <button type="submit" class="btn btn-primary">
                <i class="bi bi-check2 me-1"></i> Actualizar categoria
            </button>
            <a href="index.php" class="btn btn-secondary">Cancelar</a>
        </div>
    </form>
</div>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
