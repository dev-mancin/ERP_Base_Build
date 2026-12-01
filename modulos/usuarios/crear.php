<?php
require_once __DIR__ . '/../../config/conexion.php';
require_once __DIR__ . '/../../includes/auth.php';
requiere_admin();

$errores = [];
$datos = [
    'nombre_completo' => '',
    'usuario'         => '',
    'correo'          => '',
    'rol'             => ROL_VENDEDOR,
    'activo'          => 1,
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $datos['nombre_completo'] = trim($_POST['nombre_completo'] ?? '');
    $datos['usuario']         = trim($_POST['usuario'] ?? '');
    $datos['correo']          = trim($_POST['correo'] ?? '');
    $datos['rol']             = $_POST['rol'] ?? ROL_VENDEDOR;
    $datos['activo']          = isset($_POST['activo']) ? 1 : 0;

    $clave      = (string) ($_POST['clave'] ?? '');
    $claveRepeat = (string) ($_POST['clave_repetir'] ?? '');

    if (mb_strlen($datos['nombre_completo']) < 3 || mb_strlen($datos['nombre_completo']) > 100) {
        $errores[] = 'El nombre completo debe tener entre 3 y 100 caracteres.';
    }
    if (!preg_match('/^[A-Za-z0-9._-]{3,50}$/', $datos['usuario'])) {
        $errores[] = 'El usuario debe tener entre 3 y 50 caracteres (letras, numeros, punto, guion o guion bajo).';
    }
    if ($datos['correo'] !== '' && !filter_var($datos['correo'], FILTER_VALIDATE_EMAIL)) {
        $errores[] = 'El correo electronico no tiene un formato valido.';
    }
    if (!in_array($datos['rol'], [ROL_ADMIN, ROL_VENDEDOR], true)) {
        $errores[] = 'Selecciona un rol valido.';
    }
    if (strlen($clave) < 6) {
        $errores[] = 'La contrasena debe tener al menos 6 caracteres.';
    }
    if ($clave !== $claveRepeat) {
        $errores[] = 'Las contrasenas no coinciden.';
    }

    if (empty($errores)) {
        try {
            $stmt = $pdo->prepare(
                "INSERT INTO usuarios (nombre_completo, usuario, correo, password_hash, rol, activo)
                 VALUES (:nombre, :usuario, :correo, :hash, :rol, :activo)"
            );
            $stmt->execute([
                ':nombre'  => $datos['nombre_completo'],
                ':usuario' => $datos['usuario'],
                ':correo'  => $datos['correo'] !== '' ? $datos['correo'] : null,
                ':hash'    => password_hash($clave, PASSWORD_DEFAULT),
                ':rol'     => $datos['rol'],
                ':activo'  => $datos['activo'],
            ]);

            set_flash('success', 'Cuenta creada correctamente. El usuario ya puede iniciar sesion.');
            redirigir('index.php');
        } catch (PDOException $e) {
            if ($e->getCode() === '23000') {
                $errores[] = 'Ya existe una cuenta con ese nombre de usuario.';
            } else {
                $errores[] = 'Error al guardar la cuenta.';
            }
        }
    }
}

$tituloPagina = 'Nueva cuenta';
require_once __DIR__ . '/../../includes/header.php';
?>

<section class="page-head">
    <div>
        <div class="eyebrow"><i class="bi bi-person-plus"></i> Usuarios</div>
        <h1>Crear nueva cuenta</h1>
        <p class="lead-text">Define el rol y la contrasena con la que la persona accedera al sistema.</p>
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
                <label class="form-label" for="nombre_completo">Nombre completo *</label>
                <input type="text" id="nombre_completo" name="nombre_completo" class="form-control"
                       maxlength="100" placeholder="Ej. Ana Torres Rivas"
                       value="<?= e($datos['nombre_completo']) ?>" required>
            </div>
            <div class="col-md-3">
                <label class="form-label" for="usuario">Usuario *</label>
                <input type="text" id="usuario" name="usuario" class="form-control"
                       maxlength="50" placeholder="Ej. atorres"
                       value="<?= e($datos['usuario']) ?>" required>
                <div class="form-text">Se usa para iniciar sesion.</div>
            </div>
            <div class="col-md-3">
                <label class="form-label" for="correo">Correo</label>
                <input type="email" id="correo" name="correo" class="form-control"
                       maxlength="120" placeholder="correo@basebuild.local"
                       value="<?= e($datos['correo']) ?>">
            </div>

            <div class="col-md-6">
                <label class="form-label" for="clave">Contrasena *</label>
                <input type="password" id="clave" name="clave" class="form-control"
                       minlength="6" placeholder="Minimo 6 caracteres" required autocomplete="new-password">
            </div>
            <div class="col-md-6">
                <label class="form-label" for="clave_repetir">Repetir contrasena *</label>
                <input type="password" id="clave_repetir" name="clave_repetir" class="form-control"
                       minlength="6" placeholder="Repite la contrasena" required autocomplete="new-password">
            </div>

            <div class="col-md-4">
                <label class="form-label" for="rol">Rol *</label>
                <select id="rol" name="rol" class="form-select" required>
                    <option value="<?= ROL_VENDEDOR ?>" <?= $datos['rol'] === ROL_VENDEDOR ? 'selected' : '' ?>>
                        Vendedor - consulta y salidas
                    </option>
                    <option value="<?= ROL_ADMIN ?>" <?= $datos['rol'] === ROL_ADMIN ? 'selected' : '' ?>>
                        Administrador - acceso total
                    </option>
                </select>
            </div>
            <div class="col-md-8 d-flex align-items-end">
                <div class="form-check mb-2">
                    <input class="form-check-input" type="checkbox" id="activo" name="activo" value="1"
                           <?= (int) $datos['activo'] === 1 ? 'checked' : '' ?>>
                    <label class="form-check-label" for="activo">Cuenta activa (puede iniciar sesion)</label>
                </div>
            </div>
        </div>

        <div class="role-hint mt-3">
            <div class="role-hint-item">
                <i class="bi bi-shield-check"></i>
                <div>
                    <strong>Administrador</strong>
                    <span>Productos, categorias, proveedores, movimientos y usuarios.</span>
                </div>
            </div>
            <div class="role-hint-item">
                <i class="bi bi-person-badge"></i>
                <div>
                    <strong>Vendedor</strong>
                    <span>Consulta de productos y registro de salidas de stock.</span>
                </div>
            </div>
        </div>

        <hr class="divider-soft">

        <div class="d-flex flex-wrap gap-2">
            <button type="submit" class="btn btn-primary">
                <i class="bi bi-check2 me-1"></i> Crear cuenta
            </button>
            <a href="index.php" class="btn btn-secondary">Cancelar</a>
        </div>
    </form>
</div>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
