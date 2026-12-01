<?php
require_once __DIR__ . '/../../config/conexion.php';
require_once __DIR__ . '/../../includes/auth.php';
requiere_admin();

$idUsuario = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT) ?: 0;

if ($idUsuario <= 0) {
    set_flash('danger', 'Identificador de usuario no valido.');
    redirigir('index.php');
}

$stmt = $pdo->prepare("SELECT * FROM usuarios WHERE id_usuario = :id");
$stmt->execute([':id' => $idUsuario]);
$usuarioEdit = $stmt->fetch();

if (!$usuarioEdit) {
    set_flash('danger', 'La cuenta no existe.');
    redirigir('index.php');
}

$esMiCuenta = $idUsuario === (int) (usuario_actual()['id_usuario'] ?? 0);

$errores = [];
$datos = [
    'nombre_completo' => $usuarioEdit['nombre_completo'],
    'usuario'         => $usuarioEdit['usuario'],
    'correo'          => $usuarioEdit['correo'] ?? '',
    'rol'             => $usuarioEdit['rol'],
    'activo'          => (int) $usuarioEdit['activo'],
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $datos['nombre_completo'] = trim($_POST['nombre_completo'] ?? '');
    $datos['usuario']         = trim($_POST['usuario'] ?? '');
    $datos['correo']          = trim($_POST['correo'] ?? '');
    $datos['rol']             = $_POST['rol'] ?? $usuarioEdit['rol'];
    $datos['activo']          = isset($_POST['activo']) ? 1 : 0;

    $clave       = (string) ($_POST['clave'] ?? '');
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
    if ($clave !== '' && strlen($clave) < 6) {
        $errores[] = 'La nueva contrasena debe tener al menos 6 caracteres.';
    }
    if ($clave !== $claveRepeat) {
        $errores[] = 'Las contrasenas no coinciden.';
    }

    if ($esMiCuenta && $datos['rol'] !== ROL_ADMIN) {
        $errores[] = 'No puedes quitarte a ti mismo el rol de administrador.';
    }
    if ($esMiCuenta && (int) $datos['activo'] === 0) {
        $errores[] = 'No puedes desactivar tu propia cuenta.';
    }

    // Evitar que el sistema quede sin administradores activos
    $eraAdminActivo = $usuarioEdit['rol'] === ROL_ADMIN && (int) $usuarioEdit['activo'] === 1;
    $sigueAdminActivo = $datos['rol'] === ROL_ADMIN && (int) $datos['activo'] === 1;

    if ($eraAdminActivo && !$sigueAdminActivo) {
        $stmtOtros = $pdo->prepare(
            "SELECT COUNT(*) FROM usuarios
             WHERE rol = 'administrador' AND activo = 1 AND id_usuario <> :id"
        );
        $stmtOtros->execute([':id' => $idUsuario]);

        if ((int) $stmtOtros->fetchColumn() === 0) {
            $errores[] = 'Debe existir al menos un administrador activo en el sistema.';
        }
    }

    if (empty($errores)) {
        try {
            $sql = "UPDATE usuarios
                       SET nombre_completo = :nombre,
                           usuario = :usuario,
                           correo = :correo,
                           rol = :rol,
                           activo = :activo";
            $params = [
                ':nombre'  => $datos['nombre_completo'],
                ':usuario' => $datos['usuario'],
                ':correo'  => $datos['correo'] !== '' ? $datos['correo'] : null,
                ':rol'     => $datos['rol'],
                ':activo'  => $datos['activo'],
                ':id'      => $idUsuario,
            ];

            if ($clave !== '') {
                $sql .= ", password_hash = :hash";
                $params[':hash'] = password_hash($clave, PASSWORD_DEFAULT);
            }

            $sql .= " WHERE id_usuario = :id";

            $stmt = $pdo->prepare($sql);
            $stmt->execute($params);

            if ($esMiCuenta) {
                $_SESSION['usuario']['nombre_completo'] = $datos['nombre_completo'];
            }

            set_flash('success', 'Cuenta actualizada correctamente.');
            redirigir('index.php');
        } catch (PDOException $e) {
            if ($e->getCode() === '23000') {
                $errores[] = 'Ya existe otra cuenta con ese nombre de usuario.';
            } else {
                $errores[] = 'Error al actualizar la cuenta.';
            }
        }
    }
}

$tituloPagina = 'Editar cuenta';
require_once __DIR__ . '/../../includes/header.php';
?>

<section class="page-head">
    <div>
        <div class="eyebrow"><i class="bi bi-person-gear"></i> Usuarios</div>
        <h1>Editar cuenta</h1>
        <p class="lead-text">
            <?= $esMiCuenta ? 'Estas editando tu propia cuenta de administrador.' : 'Actualiza los datos, el rol o el estado de la cuenta.' ?>
        </p>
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
                       maxlength="100" value="<?= e($datos['nombre_completo']) ?>" required>
            </div>
            <div class="col-md-3">
                <label class="form-label" for="usuario">Usuario *</label>
                <input type="text" id="usuario" name="usuario" class="form-control"
                       maxlength="50" value="<?= e($datos['usuario']) ?>" required>
            </div>
            <div class="col-md-3">
                <label class="form-label" for="correo">Correo</label>
                <input type="email" id="correo" name="correo" class="form-control"
                       maxlength="120" value="<?= e($datos['correo']) ?>">
            </div>

            <div class="col-md-6">
                <label class="form-label" for="clave">Nueva contrasena</label>
                <input type="password" id="clave" name="clave" class="form-control"
                       minlength="6" placeholder="Dejar vacio para mantener la actual" autocomplete="new-password">
            </div>
            <div class="col-md-6">
                <label class="form-label" for="clave_repetir">Repetir nueva contrasena</label>
                <input type="password" id="clave_repetir" name="clave_repetir" class="form-control"
                       minlength="6" placeholder="Repite la contrasena" autocomplete="new-password">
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

        <?php if ($esMiCuenta): ?>
            <div class="glass-card-soft mt-3 p-3">
                <div class="d-flex align-items-start gap-2 text-soft" style="font-size:.85rem;">
                    <i class="bi bi-info-circle mt-1" style="color:var(--accent);"></i>
                    <span>Como administrador, no puedes cambiarte el rol ni desactivar tu propia cuenta.</span>
                </div>
            </div>
        <?php endif; ?>

        <div class="role-hint mt-3">
            <div class="role-hint-item">
                <i class="bi bi-clock-history"></i>
                <div>
                    <strong>Datos de acceso</strong>
                    <span>Creada el <?= e(fecha_legible($usuarioEdit['fecha_creacion'])) ?>.
                    Ultimo acceso: <?= $usuarioEdit['ultimo_acceso'] ? e(fecha_legible($usuarioEdit['ultimo_acceso'])) : 'sin ingreso' ?>.</span>
                </div>
            </div>
        </div>

        <hr class="divider-soft">

        <div class="d-flex flex-wrap gap-2">
            <button type="submit" class="btn btn-primary">
                <i class="bi bi-check2 me-1"></i> Guardar cambios
            </button>
            <a href="index.php" class="btn btn-secondary">Cancelar</a>
        </div>
    </form>
</div>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
