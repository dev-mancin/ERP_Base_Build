<?php

$host     = 'localhost';
$dbname   = 'bd_ferreteria';
$username = 'root';
$password = '';
$charset  = 'utf8mb4';

$dsn = "mysql:host=$host;dbname=$dbname;charset=$charset";

$options = [
    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    PDO::ATTR_EMULATE_PREPARES   => false,
];

try {
    $pdo = new PDO($dsn, $username, $password, $options);
} catch (PDOException $e) {
    exit('Error de conexion a la base de datos. Verifique que MySQL este activo y que exista la base bd_ferreteria.');
}

$appRoot = str_replace('\\', '/', realpath(__DIR__ . '/..'));
$docRoot = str_replace('\\', '/', realpath($_SERVER['DOCUMENT_ROOT'] ?? ''));

$baseUrl = '/';
if ($docRoot !== '' && $appRoot !== false && strpos($appRoot, $docRoot) === 0) {
    $baseUrl = substr($appRoot, strlen($docRoot));
    $baseUrl = $baseUrl === '' ? '/' : rtrim($baseUrl, '/') . '/';
}

define('BASE_URL', $baseUrl);
