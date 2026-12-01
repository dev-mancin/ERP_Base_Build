<?php
/**
 * includes/helpers.php
 * Funciones de apoyo: escape HTML, mensajes flash y redirecciones.
 */

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

/** Escapa cualquier texto antes de mostrarlo en HTML. */
function e(?string $valor): string
{
    return htmlspecialchars($valor ?? '', ENT_QUOTES, 'UTF-8');
}

/** Guarda un mensaje flash en sesion. tipo: success | danger | warning | info */
function set_flash(string $tipo, string $mensaje): void
{
    $_SESSION['flash'] = [
        'tipo'    => $tipo,
        'mensaje' => $mensaje,
    ];
}

/** Devuelve y elimina el mensaje flash pendiente. */
function get_flash(): ?array
{
    if (!isset($_SESSION['flash'])) {
        return null;
    }
    $flash = $_SESSION['flash'];
    unset($_SESSION['flash']);
    return $flash;
}

/** Redirecciona y detiene la ejecucion. */
function redirigir(string $url): void
{
    header('Location: ' . $url);
    exit;
}

/** Construye una URL absoluta de la aplicacion. */
function url(string $ruta = ''): string
{
    $base = defined('BASE_URL') ? BASE_URL : '/';
    return $base . ltrim($ruta, '/');
}

/** Marca "active" si la pagina actual pertenece al modulo indicado. */
function nav_activo(string $modulo): string
{
    $script = str_replace('\\', '/', $_SERVER['PHP_SELF'] ?? '');
    return strpos($script, '/modulos/' . $modulo . '/') !== false ? 'active' : '';
}

/** Formatea un numero como moneda con dos decimales. */
function money(float $valor): string
{
    return number_format($valor, 2, '.', ',');
}

/** Devuelve la fecha en formato legible: 23/11/2026 10:30 */
function fecha_legible(?string $fecha): string
{
    if (empty($fecha)) {
        return '';
    }
    $ts = strtotime($fecha);
    return $ts ? date('d/m/Y H:i', $ts) : $fecha;
}
