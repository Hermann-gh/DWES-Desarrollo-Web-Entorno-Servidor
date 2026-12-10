<?php
require __DIR__ . '/seguridad.php';

// E5: lista blanca de columnas permitidas para ordenar.
const COLUMNAS = ['nombre', 'precio_cent', 'stock'];

// Si la columna no está permitida, ordenamos por nombre.
$orden = in_array($_GET['orden'] ?? '', COLUMNAS, true)
    ? $_GET['orden']
    : 'nombre';

// Solo permitimos los sentidos ASC y DESC.
$dir = strtolower((string) ($_GET['dir'] ?? 'asc')) === 'desc'
    ? 'DESC'
    : 'ASC';

// Validamos el límite de resultados entre 1 y 100.
$limite = filter_var(
    $_GET['limite'] ?? 50,
    FILTER_VALIDATE_INT,
    ['options' => ['min_range' => 1, 'max_range' => 100]]
) ?: 50;

// Ejecutamos la consulta con el límite como parámetro.
$st = pdo()->prepare(
    "SELECT nombre, precio_cent, stock FROM productos ORDER BY $orden $dir LIMIT ?"
);
// Enviamos el límite como un entero para que MariaDB lo interprete correctamente.
$st->bindValue(1, (int) $limite, PDO::PARAM_INT);
$st->execute();
$productos = $st->fetchAll();

header('Content-Type: application/json; charset=utf-8');
echo json_encode($productos, JSON_UNESCAPED_UNICODE);