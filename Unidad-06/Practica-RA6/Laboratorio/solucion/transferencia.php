<?php
require __DIR__ . '/seguridad.php';

// E6: protegemos la transferencia mediante una transacción.
// Así, si cualquier operación falla, se deshacen todos los cambios.

$origen  = (int) ($_POST['origen'] ?? 1);
$destino = (int) ($_POST['destino'] ?? 2);
$importe = (int) ($_POST['importe'] ?? 0); // Importe expresado en céntimos.

$conexion = pdo();

try {
    // Iniciamos la transacción: las operaciones se confirman todas juntas.
    $conexion->beginTransaction();

    // Descontamos el dinero solo si la cuenta tiene saldo suficiente.
    $resta = $conexion->prepare(
        'UPDATE cuentas SET saldo_cent = saldo_cent - ? WHERE id = ? AND saldo_cent >= ?'
    );
    $resta->execute([$importe, $origen, $importe]);

    // Si no se ha actualizado exactamente una cuenta, cancelamos la operación.
    if ($resta->rowCount() !== 1) {
        $conexion->rollBack();
        http_response_code(409);
        exit('Saldo insuficiente');
    }

    // Simulamos un fallo para comprobar que la transacción deshace el descuento.
    if (!empty($_POST['simular_fallo'])) {
        throw new RuntimeException('Fallo simulado a mitad de operación');
    }

    // Ingresamos el dinero en la cuenta de destino.
    $ingreso = $conexion->prepare(
        'UPDATE cuentas SET saldo_cent = saldo_cent + ? WHERE id = ?'
    );
    $ingreso->execute([$importe, $destino]);

    // Confirmamos los cambios cuando todas las operaciones han terminado.
    $conexion->commit();

    echo 'Transferencia hecha';
} catch (Throwable $ex) {
    // Si algo falla, deshacemos los cambios pendientes.
    if ($conexion->inTransaction()) {
        $conexion->rollBack();
    }

    // Guardamos el detalle técnico en el registro de errores.
    error_log($ex->getMessage());

    http_response_code(500);
    echo 'No se pudo completar la transferencia. No se ha movido dinero.';
}