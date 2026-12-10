<?php
require __DIR__ . '/seguridad.php';

// E6: actualización atómica del stock para evitar compras simultáneas
// que puedan provocar que se venda más unidades de las disponibles.

$id = (int) ($_POST['id'] ?? 0);

try {
    // Descontamos una unidad únicamente si todavía hay existencias.
    $st = pdo()->prepare(
        'UPDATE productos SET stock = stock - 1 WHERE id = ? AND stock > 0'
    );
    $st->execute([$id]);

    // Si no se ha actualizado ningún producto, no quedan unidades.
    if ($st->rowCount() !== 1) {
        http_response_code(409);
        exit('Sin existencias');
    }

    echo 'Comprado';
} catch (Throwable $ex) {
    // Registramos el error técnico sin mostrar detalles internos al usuario.
    error_log($ex->getMessage());

    http_response_code(500);
    exit('No se pudo completar la compra.');
}