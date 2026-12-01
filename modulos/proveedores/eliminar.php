<?php
require_once __DIR__ . '/../../config/conexion.php';
require_once __DIR__ . '/../../includes/auth.php';
requiere_admin();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirigir('index.php');
}

$idProveedor = filter_input(INPUT_POST, 'id_proveedor', FILTER_VALIDATE_INT) ?: 0;

if ($idProveedor <= 0) {
    set_flash('danger', 'Identificador de proveedor no valido.');
    redirigir('index.php');
}

try {
    $stmt = $pdo->prepare("DELETE FROM proveedores WHERE id_proveedor = :id");
    $stmt->execute([':id' => $idProveedor]);

    if ($stmt->rowCount() > 0) {
        set_flash('success', 'Proveedor eliminado correctamente.');
    } else {
        set_flash('warning', 'El proveedor no existia o ya fue eliminado.');
    }
} catch (PDOException $e) {
    if ($e->getCode() === '23000') {
        set_flash('danger', 'No se puede eliminar el proveedor porque tiene productos asociados.');
    } else {
        set_flash('danger', 'Ocurrio un error al intentar eliminar el proveedor.');
    }
}

redirigir('index.php');
