<?php
require_once __DIR__ . '/config/conexion.php';
require_once __DIR__ . '/includes/auth.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirigir(url('index.php'));
}

cerrar_sesion_usuario(true);
set_flash('success', 'Sesion cerrada correctamente.');

redirigir(url('login.php'));
