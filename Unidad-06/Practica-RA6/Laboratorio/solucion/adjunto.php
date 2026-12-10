<?php
require __DIR__ . '/seguridad.php';

// E5b: protección de la descarga de adjuntos frente a la travesía de directorios.

// Comprobamos que el usuario haya iniciado sesión.
// En E8 sustituiremos esta comprobación por requiere_login().
if (!isset($_SESSION['usuario_id'])) {
    http_response_code(401);
    exit('Inicia sesión');
}

// Obtenemos la ruta real de la carpeta de adjuntos.
$directorio = realpath(__DIR__ . '/../adjuntos');

if ($directorio === false) {
    http_response_code(404);
    exit('No encontrado');
}

$base = $directorio . DIRECTORY_SEPARATOR;

// Obtenemos únicamente el nombre del archivo solicitado.
$nombre = basename((string) ($_GET['f'] ?? ''));

// Comprobamos la ruta real del archivo.
$ruta = realpath($base . $nombre);

// Verificamos que exista, sea un archivo y permanezca dentro de adjuntos.
if (
    $ruta === false ||
    !is_file($ruta) ||
    !str_starts_with($ruta, $base)
) {
    http_response_code(404);
    exit('No encontrado');
}

// Indicamos al navegador que descargue el archivo como adjunto.
header('Content-Type: application/octet-stream');
header('Content-Disposition: attachment; filename="' . basename($nombre) . '"');

readfile($ruta);