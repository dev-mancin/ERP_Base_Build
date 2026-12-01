<?php
require_once __DIR__ . '/../../config/conexion.php';
require_once __DIR__ . '/../../includes/auth.php';
requiere_admin();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirigir('index.php');
}

$idCategoria = filter_input(INPUT_POST, 'id_categoria', FILTER_VALIDATE_INT) ?: 0;

if ($idCategoria <= 0) {
    set_flash('danger', 'Identificador de categoria no valido.');
    redirigir('index.php');
}

try {
    $stmt = $pdo->prepare("DELETE FROM categorias WHERE id_categoria = :id");
    $stmt->execute([':id' => $idCategoria]);

    if ($stmt->rowCount() > 0) {
        set_flash('success', 'Categoria eliminada correctamente.');
    } else {
        set_flash('warning', 'La categoria no existia o ya fue eliminada.');
    }
} catch (PDOException $e) {
    if ($e->getCode() === '23000') {
        set_flash('danger', 'No se puede eliminar la categoria porque tiene productos asociados.');
    } else {
        set_flash('danger', 'Ocurrio un error al intentar eliminar la categoria.');
    }
}

redirigir('index.php');
