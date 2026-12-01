<?php
require_once __DIR__ . '/../../config/conexion.php';
require_once __DIR__ . '/../../includes/auth.php';
requiere_admin();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirigir('index.php');
}

$idProducto = filter_input(INPUT_POST, 'id_producto', FILTER_VALIDATE_INT) ?: 0;

if ($idProducto <= 0) {
    set_flash('danger', 'Identificador de producto no valido.');
    redirigir('index.php');
}

try {
    $stmt = $pdo->prepare("DELETE FROM productos WHERE id_producto = :id");
    $stmt->execute([':id' => $idProducto]);

    if ($stmt->rowCount() > 0) {
        set_flash('success', 'Producto eliminado correctamente.');
    } else {
        set_flash('warning', 'El producto no existia o ya fue eliminado.');
    }
} catch (PDOException $e) {
    if ($e->getCode() === '23000') {
        set_flash('danger', 'No se puede eliminar el producto porque tiene movimientos de inventario asociados.');
    } else {
        set_flash('danger', 'Ocurrio un error al intentar eliminar el producto.');
    }
}

redirigir('index.php');
