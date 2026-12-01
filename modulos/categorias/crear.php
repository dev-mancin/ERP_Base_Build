<?php
require_once __DIR__ . '/../../config/conexion.php';
require_once __DIR__ . '/../../includes/auth.php';
requiere_admin();

$errores = [];
$datos = [
    'nombre_categoria' => '',
    'descripcion'      => '',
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
            $sql = "INSERT INTO categorias (nombre_categoria, descripcion)
                    VALUES (:nombre, :descripcion)";
            $stmt = $pdo->prepare($sql);
            $stmt->execute([
                ':nombre'      => $datos['nombre_categoria'],
                ':descripcion' => $datos['descripcion'] !== '' ? $datos['descripcion'] : null,
            ]);

            set_flash('success', 'Categoria registrada correctamente.');
            redirigir('index.php');
        } catch (PDOException $e) {
            if ($e->getCode() === '23000') {
                $errores[] = 'Ya existe una categoria con ese nombre.';
            } else {
                $errores[] = 'Error al guardar la categoria.';
            }
        }
    }
}

$tituloPagina = 'Nueva categoria';
require_once __DIR__ . '/../../includes/header.php';
?>

<section class="page-head">
    <div>
        <div class="eyebrow"><i class="bi bi-tags"></i> Categorias</div>
        <h1>Registrar nueva categoria</h1>
        <p class="lead-text">Agrupa los productos por linea de negocio.</p>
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
                       maxlength="80" placeholder="Ej. Plomeria"
                       value="<?= e($datos['nombre_categoria']) ?>" required>
            </div>
            <div class="col-12">
                <label class="form-label" for="descripcion">Descripcion</label>
                <textarea id="descripcion" name="descripcion" class="form-control" rows="3"
                          maxlength="255" placeholder="Breve descripcion de la categoria"><?= e($datos['descripcion']) ?></textarea>
            </div>
        </div>

        <hr class="divider-soft">

        <div class="d-flex flex-wrap gap-2">
            <button type="submit" class="btn btn-primary">
                <i class="bi bi-check2 me-1"></i> Guardar categoria
            </button>
            <a href="index.php" class="btn btn-secondary">Cancelar</a>
        </div>
    </form>
</div>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
