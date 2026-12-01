<?php
require_once __DIR__ . '/../../config/conexion.php';
require_once __DIR__ . '/../../includes/auth.php';
requiere_admin();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirigir('index.php');
}

$idUsuario = filter_input(INPUT_POST, 'id_usuario', FILTER_VALIDATE_INT) ?: 0;

if ($idUsuario <= 0) {
    set_flash('danger', 'Identificador de usuario no valido.');
    redirigir('index.php');
}

if ($idUsuario === (int) (usuario_actual()['id_usuario'] ?? 0)) {
    set_flash('danger', 'No puedes eliminar tu propia cuenta.');
    redirigir('index.php');
}

try {
    $stmt = $pdo->prepare("SELECT nombre_completo, rol, activo FROM usuarios WHERE id_usuario = :id");
    $stmt->execute([':id' => $idUsuario]);
    $objetivo = $stmt->fetch();

    if (!$objetivo) {
        set_flash('warning', 'La cuenta no existia o ya fue eliminada.');
        redirigir('index.php');
    }

    if ($objetivo['rol'] === ROL_ADMIN && (int) $objetivo['activo'] === 1) {
        $stmtOtros = $pdo->prepare(
            "SELECT COUNT(*) FROM usuarios
             WHERE rol = 'administrador' AND activo = 1 AND id_usuario <> :id"
        );
        $stmtOtros->execute([':id' => $idUsuario]);

        if ((int) $stmtOtros->fetchColumn() === 0) {
            set_flash('danger', 'No se puede eliminar al unico administrador activo del sistema.');
            redirigir('index.php');
        }
    }

    $stmtDel = $pdo->prepare("DELETE FROM usuarios WHERE id_usuario = :id");
    $stmtDel->execute([':id' => $idUsuario]);

    set_flash('success', 'La cuenta de ' . $objetivo['nombre_completo'] . ' fue eliminada. Sus movimientos se conservan en el kardex.');
} catch (PDOException $e) {
    set_flash('danger', 'Ocurrio un error al intentar eliminar la cuenta.');
}

redirigir('index.php');
