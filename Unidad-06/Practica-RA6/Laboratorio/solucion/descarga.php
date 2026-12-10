<?php
require __DIR__ . '/seguridad.php';

// Comprobamos que el usuario haya iniciado sesión.
if (!isset($_SESSION['usuario_id'])) {
    http_response_code(401);
    exit('Inicia sesión');
}

// Obtenemos la ruta real de la carpeta de facturas.
$base = realpath(__DIR__ . '/../facturas') . DIRECTORY_SEPARATOR;

// Nos quedamos únicamente con el nombre del archivo.
$nombre = basename((string) ($_GET['f'] ?? ''));

// Comprobamos la ruta real del archivo solicitado.
$ruta = realpath($base . $nombre);

// Verificamos que el archivo exista y permanezca dentro de facturas.
if ($ruta === false || !str_starts_with($ruta, $base)) {
    http_response_code(404);
    exit('No encontrado');
}

// Buscamos quién es el propietario de la factura.
$st = pdo()->prepare('SELECT usuario_id FROM facturas WHERE fichero = ?');
$st->execute([$nombre]);
$propietario = $st->fetchColumn();

// Solo permitimos descargar facturas propias o si el usuario es administrador.
if (
    $propietario === false ||
    (
        (int) $propietario !== (int) $_SESSION['usuario_id'] &&
        ($_SESSION['rol'] ?? '') !== 'admin'
    )
) {
    http_response_code(404);
    exit('No encontrado');
}

// Indicamos al navegador que descargue el archivo.
header('Content-Type: text/plain; charset=utf-8');
header('Content-Disposition: attachment; filename="' . basename($nombre) . '"');
readfile($ruta);