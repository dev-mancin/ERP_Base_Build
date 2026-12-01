<?php
/**
 * config/seguridad.php
 * Clave de eliminacion de movimientos (solo la conoce el administrador).
 *
 * Se guarda CIFRADA (hash), nunca en texto plano. La clave inicial es la de
 * ejemplo indicada en el README; cambiala antes de entregar o publicar.
 *
 * Para generar un hash nuevo (en la carpeta del proyecto):
 *   php -r "echo password_hash('TuNuevaClave', PASSWORD_DEFAULT);"
 * y pegar el resultado en la constante de abajo (entre comillas simples).
 */
const CLAVE_ELIMINAR_MOVIMIENTOS_HASH = '$2y$10$XPeQTUx1eiymIWQc3BIjBuXWW8VaIrF6R/jPYV8Pk4PqUvmqvlyUu';
