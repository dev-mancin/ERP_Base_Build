<?php
/**
 * includes/ventas.php
 * Funciones para calcular las ventas.
 *
 * No hay una tabla de ventas: una venta es una SALIDA de stock
 * (tipos_movimiento.efecto_stock = -1) y su monto es:
 *     cantidad de la salida x precio unitario del producto.
 */

/** Fecha de hoy segun MySQL (la misma hora con la que se guardan los movimientos). */
function fecha_hoy_bd(PDO $pdo): string
{
    return (string) $pdo->query("SELECT CURDATE()")->fetchColumn();
}

/** Valida una fecha tipo 2026-11-30. Devuelve '' si no es valida. */
function fecha_valida(string $fecha): string
{
    $d = DateTime::createFromFormat('Y-m-d', $fecha);
    return ($d && $d->format('Y-m-d') === $fecha) ? $fecha : '';
}

/**
 * Convierte el periodo elegido en un rango de fechas.
 * periodo: dia | semana | mes | anio | personalizado
 * Devuelve ['periodo' => ..., 'desde' => 'Y-m-d', 'hasta' => 'Y-m-d'].
 */
function rango_ventas(PDO $pdo, string $periodo, string $desde = '', string $hasta = ''): array
{
    $hoy = fecha_hoy_bd($pdo);

    if ($periodo === 'semana') {
        $desde = (new DateTime($hoy))->modify('monday this week')->format('Y-m-d');
        $hasta = $hoy;
    } elseif ($periodo === 'mes') {
        $desde = date('Y-m-01', strtotime($hoy));
        $hasta = $hoy;
    } elseif ($periodo === 'anio') {
        $desde = date('Y-01-01', strtotime($hoy));
        $hasta = $hoy;
    } elseif ($periodo === 'personalizado') {
        $desde = fecha_valida($desde);
        $hasta = fecha_valida($hasta);
        if ($desde === '' && $hasta === '') {
            $desde = $hoy;
            $hasta = $hoy;
        } elseif ($desde === '') {
            $desde = $hasta;
        } elseif ($hasta === '') {
            $hasta = $desde;
        }
        if ($desde > $hasta) {
            [$desde, $hasta] = [$hasta, $desde];
        }
    } else {
        $periodo = 'dia';
        $desde = $hoy;
        $hasta = $hoy;
    }

    return ['periodo' => $periodo, 'desde' => $desde, 'hasta' => $hasta];
}

/** Texto del rango: "30/11/2026" o "Del 01/11/2026 al 30/11/2026". */
function texto_rango(string $desde, string $hasta): string
{
    $d = date('d/m/Y', strtotime($desde));
    $h = date('d/m/Y', strtotime($hasta));
    return $desde === $hasta ? $d : 'Del ' . $d . ' al ' . $h;
}

/** Total vendido, unidades y numero de salidas entre dos fechas. */
function resumen_ventas(PDO $pdo, string $desde, string $hasta): array
{
    $stmt = $pdo->prepare(
        "SELECT COALESCE(SUM(m.cantidad * p.precio_unitario), 0) AS total,
                COALESCE(SUM(m.cantidad), 0) AS unidades,
                COUNT(*) AS salidas
         FROM movimientos_inventario m
         INNER JOIN productos p ON m.id_producto = p.id_producto
         INNER JOIN tipos_movimiento t ON m.id_tipo = t.id_tipo
         WHERE t.efecto_stock = -1
           AND DATE(m.fecha_movimiento) BETWEEN :desde AND :hasta"
    );
    $stmt->execute([':desde' => $desde, ':hasta' => $hasta]);
    $fila = $stmt->fetch();

    return [
        'total'    => (float) $fila['total'],
        'unidades' => (int) $fila['unidades'],
        'salidas'  => (int) $fila['salidas'],
    ];
}
