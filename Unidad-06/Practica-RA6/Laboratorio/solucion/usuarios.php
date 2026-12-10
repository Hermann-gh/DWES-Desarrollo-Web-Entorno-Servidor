<?php
require __DIR__ . '/seguridad.php';

// E5b: lista blanca para ordenar usuarios y acceso exclusivo de administradores.

// Comprobamos que el usuario tenga permisos de administrador.
if (($_SESSION['rol'] ?? '') !== 'admin') {
    http_response_code(403);
    exit('Acceso denegado');
}

// Solo permitimos ordenar por email o rol.
const COLUMNAS = ['email', 'rol'];

$orden = in_array($_GET['orden'] ?? '', COLUMNAS, true)
    ? $_GET['orden']
    : 'email';

// Solo permitimos los sentidos ASC y DESC.
$dir = strtolower((string) ($_GET['dir'] ?? 'asc')) === 'desc'
    ? 'DESC'
    : 'ASC';

// Ejecutamos la consulta con los identificadores previamente validados.
header('Content-Type: application/json; charset=utf-8');
echo json_encode(
    pdo()->query("SELECT email, rol FROM usuarios ORDER BY $orden $dir")->fetchAll(),
    JSON_UNESCAPED_UNICODE
);