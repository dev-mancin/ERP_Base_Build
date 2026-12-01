<?php
/**
 * includes/auth.php
 * Sesion, autenticacion y control de roles.
 *
 * Roles del sistema:
 *   administrador -> acceso total (catalogos, productos, movimientos y usuarios)
 *   vendedor      -> consulta de productos y registro de salidas de stock
 */

require_once __DIR__ . '/helpers.php';

const ROL_ADMIN    = 'administrador';
const ROL_VENDEDOR = 'vendedor';
const SESION_TIMEOUT = 7200; // 2 horas de inactividad

/** Datos del usuario logueado o null. */
function usuario_actual(): ?array
{
    return $_SESSION['usuario'] ?? null;
}

/** Indica si hay una sesion activa. */
function esta_logueado(): bool
{
    return isset($_SESSION['usuario']['id_usuario']);
}

/** Indica si el usuario logueado es administrador. */
function es_admin(): bool
{
    return esta_logueado() && ($_SESSION['usuario']['rol'] ?? '') === ROL_ADMIN;
}

/** Rol del usuario logueado. */
function rol_actual(): string
{
    return $_SESSION['usuario']['rol'] ?? '';
}

/** Nombre visible del rol. */
function nombre_rol(string $rol): string
{
    return $rol === ROL_ADMIN ? 'Administrador' : 'Vendedor';
}

/** Iniciales del nombre para el avatar del menu. */
function iniciales_usuario(string $nombre): string
{
    $partes = preg_split('/\s+/', trim($nombre)) ?: [];
    $iniciales = '';

    foreach (array_slice($partes, 0, 2) as $parte) {
        $iniciales .= mb_strtoupper(mb_substr($parte, 0, 1));
    }

    return $iniciales !== '' ? $iniciales : 'US';
}

/** Guarda los datos del usuario en la sesion y regenera el ID. */
function iniciar_sesion_usuario(array $usuario): void
{
    session_regenerate_id(true);

    $_SESSION['usuario'] = [
        'id_usuario'      => (int) $usuario['id_usuario'],
        'nombre_completo' => $usuario['nombre_completo'],
        'usuario'         => $usuario['usuario'],
        'rol'             => $usuario['rol'],
    ];
    $_SESSION['ultima_actividad'] = time();
}

/** Destruye la sesion actual. */
function cerrar_sesion_usuario(bool $conservarSesion = false): void
{
    $_SESSION = [];

    if ($conservarSesion) {
        // Mantiene la sesion vacia (solo para el mensaje flash) con un ID nuevo.
        session_regenerate_id(true);
        return;
    }

    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();
        setcookie(
            session_name(),
            '',
            time() - 42000,
            $params['path'],
            $params['domain'],
            $params['secure'],
            $params['httponly']
        );
    }

    session_destroy();
}

/**
 * Exige sesion activa y controla el tiempo de inactividad.
 * Debe llamarse antes de enviar cualquier salida HTML.
 */
function requiere_login(): void
{
    if (!esta_logueado()) {
        set_flash('warning', 'Debes iniciar sesion para acceder al sistema.');
        redirigir(url('login.php'));
    }

    if (isset($_SESSION['ultima_actividad'])
        && (time() - (int) $_SESSION['ultima_actividad']) > SESION_TIMEOUT) {
        cerrar_sesion_usuario(true);
        set_flash('warning', 'Tu sesion expiro por inactividad. Vuelve a iniciar sesion.');
        redirigir(url('login.php'));
    }

    $_SESSION['ultima_actividad'] = time();
}

/** Exige rol administrador. */
function requiere_admin(): void
{
    requiere_login();

    if (!es_admin()) {
        set_flash('danger', 'Tu cuenta de vendedor no tiene permisos para acceder a esa seccion.');
        redirigir(url('index.php'));
    }
}
