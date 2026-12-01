<?php
require_once __DIR__ . '/config/conexion.php';
require_once __DIR__ . '/includes/auth.php';

if (esta_logueado()) {
    redirigir(url('index.php'));
}

$error   = '';
$usuario = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $usuario = trim($_POST['usuario'] ?? '');
    $clave   = (string) ($_POST['clave'] ?? '');

    if ($usuario === '' || $clave === '') {
        $error = 'Ingresa tu usuario y tu contrasena.';
    } else {
        try {
            $stmt = $pdo->prepare(
                "SELECT id_usuario, nombre_completo, usuario, password_hash, rol, activo
                FROM usuarios
                WHERE usuario = :usuario
                LIMIT 1"
            );
            $stmt->execute([':usuario' => $usuario]);
            $fila = $stmt->fetch();

            if ($fila && (int) $fila['activo'] === 1 && password_verify($clave, $fila['password_hash'])) {
                iniciar_sesion_usuario($fila);

                $upd = $pdo->prepare("UPDATE usuarios SET ultimo_acceso = NOW() WHERE id_usuario = :id");
                $upd->execute([':id' => $fila['id_usuario']]);

                set_flash('success', 'Bienvenido, ' . $fila['nombre_completo'] . '.');
                redirigir(url('index.php'));
            }

            $error = 'Usuario o contrasena incorrectos, o la cuenta esta inactiva.';
        } catch (PDOException $e) {
            $error = 'No se pudo validar el acceso. Verifica la conexion a la base de datos.';
        }
    }
}

$flash = get_flash();
?>
<!DOCTYPE html>
<html lang="es" data-bs-theme="light">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Iniciar sesion | Base &amp; Build</title>
<?php require __DIR__ . '/includes/head_assets.php'; ?>
</head>
<body class="login-body">
<div class="app-bg" aria-hidden="true">
    <span class="blob blob-1"></span>
    <span class="blob blob-2"></span>
</div>

<button type="button" class="icon-btn theme-toggle login-theme" id="themeToggle" aria-label="Cambiar entre modo claro y oscuro" title="Cambiar tema">
    <i class="bi bi-moon-stars theme-icon-light"></i>
    <i class="bi bi-sun theme-icon-dark"></i>
</button>

<main class="login-wrap">
    <div class="login-card glass-card">
        <div class="login-brand">
            <span class="brand-mark"><i class="bi bi-box-seam"></i></span>
            <span class="brand-text">
                <strong>Base &amp; Build</strong>
                <small>Control de inventario</small>
            </span>
        </div>

        <div class="login-head">
            <div class="eyebrow"><i class="bi bi-shield-lock"></i> Acceso al sistema</div>
            <h1>Iniciar sesion</h1>
            <p>Ingresa con tu cuenta de administrador o vendedor.</p>
        </div>

        <?php if ($flash): ?>
            <div class="alert alert-<?= e($flash['tipo']) ?> glass-alert py-2 px-3 mb-3">
                <i class="bi bi-info-circle me-2"></i><?= e($flash['mensaje']) ?>
            </div>
        <?php endif; ?>

        <?php if ($error !== ''): ?>
            <div class="alert alert-danger glass-alert py-2 px-3 mb-3">
                <i class="bi bi-x-circle me-2"></i><?= e($error) ?>
            </div>
        <?php endif; ?>

        <form method="POST" novalidate>
            <div class="mb-3">
                <label class="form-label" for="usuario">Usuario</label>
                <div class="input-icon-group">
                    <i class="bi bi-person"></i>
                    <input type="text" id="usuario" name="usuario" class="form-control"
                           placeholder="Ej. admin" value="<?= e($usuario) ?>"
                           autocomplete="username" autofocus required>
                </div>
            </div>

            <div class="mb-3">
                <label class="form-label" for="clave">Contrasena</label>
                <div class="input-icon-group input-icon-right">
                    <i class="bi bi-lock"></i>
                    <input type="password" id="clave" name="clave" class="form-control"
                           placeholder="Ingresa tu contrasena" autocomplete="current-password" required>
                    <button type="button" class="btn-reveal" id="btnReveal" aria-label="Mostrar contrasena">
                        <i class="bi bi-eye"></i>
                    </button>
                </div>
            </div>

            <button type="submit" class="btn btn-primary w-100 login-submit">
                <i class="bi bi-box-arrow-in-right me-1"></i> Entrar al sistema
            </button>
        </form>

        <!--
        <div class="demo-box">
            <div class="demo-title"><i class="bi bi-key"></i> Cuentas de prueba</div>
            <div class="demo-row">
                <div>
                    <strong>Administrador</strong>
                    <span>admin / admin123</span>
                </div>
                <button type="button" class="btn btn-sm btn-outline-primary" data-usuario="admin" data-clave="admin123">
                    Usar
                </button>
            </div>
            <div class="demo-row">
                <div>
                    <strong>Vendedor</strong>
                    <span>vendedor / vendedor123</span>
                </div>
                <button type="button" class="btn btn-sm btn-outline-primary" data-usuario="vendedor" data-clave="vendedor123">
                    Usar
                </button>
            </div>
        </div>
        -->

        <p class="login-foot">
            <i class="bi bi-info-circle"></i>
            El administrador puede crear, editar y desactivar cuentas desde el modulo Usuarios.
        </p>
    </div>
</main>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="<?= e(url('assets/js/app.js')) ?>?v=2"></script>
<script>
    (function () {
        var inputUsuario = document.getElementById('usuario');
        var inputClave = document.getElementById('clave');
        var btnReveal = document.getElementById('btnReveal');

        document.querySelectorAll('[data-usuario]').forEach(function (boton) {
            boton.addEventListener('click', function () {
                inputUsuario.value = boton.dataset.usuario;
                inputClave.value = boton.dataset.clave;
                inputClave.focus();
            });
        });

        btnReveal.addEventListener('click', function () {
            var mostrar = inputClave.type === 'password';
            inputClave.type = mostrar ? 'text' : 'password';
            btnReveal.innerHTML = '<i class="bi ' + (mostrar ? 'bi-eye-slash' : 'bi-eye') + '"></i>';
        });
    })();
</script>
</body>
</html>
