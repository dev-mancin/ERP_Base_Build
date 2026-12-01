<?php
/**
 * Eliminar un movimiento del kardex.
 * - Solo administrador.
 * - Exige la clave de eliminacion (config/seguridad.php).
 * - Revierte el efecto del movimiento en el stock del producto, dentro de una
 *   transaccion: o se elimina y se ajusta el stock, o no se hace nada.
 */
require_once __DIR__ . '/../../config/conexion.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../config/seguridad.php';

requiere_admin();

const ELIM_MAX_INTENTOS = 5;
const ELIM_BLOQUEO_SEG  = 300; // 5 minutos

// Vuelve al listado conservando los filtros que tenia el administrador.
$destino = 'index.php';
$volver  = (string) ($_POST['volver'] ?? '');
if ($volver !== '' && preg_match('/^[A-Za-z0-9_=&%.+\-]{1,300}$/', $volver)) {
    $destino .= '?' . $volver;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirigir('index.php');
}

// Bloqueo temporal tras demasiados intentos con clave incorrecta.
$ahora = time();
$bloqueadoHasta = (int) ($_SESSION['elim_mov_bloqueo'] ?? 0);
if ($bloqueadoHasta > $ahora) {
    $minutos = (int) ceil(($bloqueadoHasta - $ahora) / 60);
    set_flash('danger', 'Demasiados intentos con clave incorrecta. Vuelve a intentarlo en ' . $minutos . ' min.');
    redirigir($destino);
}

$idMovimiento = filter_input(INPUT_POST, 'id_movimiento', FILTER_VALIDATE_INT) ?: 0;
if ($idMovimiento <= 0) {
    set_flash('danger', 'Identificador de movimiento no valido.');
    redirigir($destino);
}

// Verificacion de la clave de eliminacion.
$clave = (string) ($_POST['clave_eliminacion'] ?? '');
if ($clave === '' || !password_verify($clave, CLAVE_ELIMINAR_MOVIMIENTOS_HASH)) {
    $intentos = (int) ($_SESSION['elim_mov_intentos'] ?? 0) + 1;

    if ($intentos >= ELIM_MAX_INTENTOS) {
        $_SESSION['elim_mov_intentos'] = 0;
        $_SESSION['elim_mov_bloqueo']  = $ahora + ELIM_BLOQUEO_SEG;
        set_flash('danger', 'Clave incorrecta. Se bloqueo la eliminacion por 5 minutos.');
    } else {
        $_SESSION['elim_mov_intentos'] = $intentos;
        $restantes = ELIM_MAX_INTENTOS - $intentos;
        set_flash('danger', 'Clave de eliminacion incorrecta. No se elimino el movimiento. Intentos restantes: ' . $restantes . '.');
    }
    redirigir($destino);
}

$_SESSION['elim_mov_intentos'] = 0;

try {
    $pdo->beginTransaction();

    $stmt = $pdo->prepare(
        "SELECT m.id_movimiento, m.id_producto, m.cantidad,
                t.efecto_stock, t.nombre_tipo,
                p.nombre_producto, p.stock_actual
         FROM movimientos_inventario m
         INNER JOIN tipos_movimiento t ON m.id_tipo = t.id_tipo
         INNER JOIN productos p ON m.id_producto = p.id_producto
         WHERE m.id_movimiento = :id
         FOR UPDATE"
    );
    $stmt->execute([':id' => $idMovimiento]);
    $mov = $stmt->fetch();

    if (!$mov) {
        $pdo->rollBack();
        set_flash('warning', 'El movimiento no existia o ya fue eliminado.');
        redirigir($destino);
    }

    // Al eliminar el movimiento se deshace su efecto en el stock.
    $nuevoStock = (int) $mov['stock_actual'] - ((int) $mov['efecto_stock'] * (int) $mov['cantidad']);
    if ($nuevoStock < 0) {
        throw new RuntimeException(
            'No se puede eliminar: al deshacer este movimiento el stock de "' . $mov['nombre_producto']
            . '" quedaria negativo (stock actual: ' . (int) $mov['stock_actual'] . ').'
        );
    }

    $del = $pdo->prepare("DELETE FROM movimientos_inventario WHERE id_movimiento = :id");
    $del->execute([':id' => $idMovimiento]);

    $upd = $pdo->prepare("UPDATE productos SET stock_actual = :stock WHERE id_producto = :id_producto");
    $upd->execute([
        ':stock'       => $nuevoStock,
        ':id_producto' => (int) $mov['id_producto'],
    ]);

    $pdo->commit();

    set_flash(
        'success',
        'Movimiento eliminado. El stock de "' . $mov['nombre_producto'] . '" quedo en ' . $nuevoStock . ' unidades.'
    );
} catch (RuntimeException $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    set_flash('danger', $e->getMessage());
} catch (Throwable $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    set_flash('danger', 'Ocurrio un error al intentar eliminar el movimiento.');
}

redirigir($destino);
