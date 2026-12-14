<?php
require __DIR__ . '/seguridad.php';

// E8: autorización por objeto para evitar accesos IDOR.

// Comprobamos que el usuario ha iniciado sesión.
$u = requiere_login();

// Validamos que el identificador de la factura sea un entero positivo.
$id = filter_var(
    $_GET['id'] ?? null,
    FILTER_VALIDATE_INT,
    ['options' => ['min_range' => 1]]
);

// Recuperamos la factura solicitada.
$st = pdo()->prepare(
    'SELECT id, usuario_id, concepto, total_cent, fichero
     FROM facturas
     WHERE id = ?'
);
$st->execute([$id === false ? 0 : $id]);
$factura = $st->fetch();

// Comprobamos que la factura existe.
if (!$factura) {
    http_response_code(404);
    exit('No encontrada');
}

// Verificamos que pertenece al usuario o que este sea administrador.
if (
    (int) $factura['usuario_id'] !== (int) $u['id']
    && $u['rol'] !== 'admin'
) {
    http_response_code(403);
    exit('No autorizado');
}

// Mostramos los datos de la factura.
header('Content-Type: application/json; charset=utf-8');
echo json_encode($factura);