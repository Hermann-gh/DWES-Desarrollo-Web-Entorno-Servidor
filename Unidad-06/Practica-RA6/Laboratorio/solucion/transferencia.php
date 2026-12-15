<?php
require __DIR__ . '/seguridad.php';

// E7: comprobamos la identidad del usuario desde la base de datos.
$u = requiere_login();

// Solo permitimos realizar transferencias mediante POST.
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit('Método no permitido');
}

// Verificamos el token para evitar ataques CSRF.
csrf_verificar();

// Recogemos los datos de la transferencia.
$origen  = (int) ($_POST['origen'] ?? 0);
$destino = (int) ($_POST['destino'] ?? 0);
$importe = (int) ($_POST['importe'] ?? 0);

// Comprobamos que los datos sean válidos.
if ($origen < 1 || $destino < 1 || $origen === $destino || $importe < 1) {
    http_response_code(422);
    exit('Datos de transferencia no válidos');
}

$conexion = pdo();

try {
    // Iniciamos la transacción: las operaciones se confirman todas juntas.
    $conexion->beginTransaction();

    // Comprobamos que la cuenta de origen pertenece al usuario autenticado.
    $st = $conexion->prepare(
        'SELECT titular FROM cuentas WHERE id = ?'
    );
    $st->execute([$origen]);
    $titular = $st->fetchColumn();

    if ($titular === false || (int) $titular !== (int) $u['id']) {
        $conexion->rollBack();
        http_response_code(403);
        exit('No tienes permiso para utilizar esta cuenta');
    }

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

    // E9: registramos la transferencia únicamente después de confirmarla.
    registrar_evento('info', 'transferencia_correcta', [
        'origen' => $origen,
        'destino' => $destino,
        'importe_cent' => $importe
    ]);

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