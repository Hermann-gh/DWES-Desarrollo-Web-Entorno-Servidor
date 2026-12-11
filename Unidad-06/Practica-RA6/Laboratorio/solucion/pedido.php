<?php
require __DIR__ . '/seguridad.php';

// E6b: creamos el pedido dentro de una transacción para evitar
// pedidos incompletos y descuentos de stock sin una compra válida.

// Comprobamos que se haya iniciado sesión.
if (!isset($_SESSION['usuario_id'])) {
    http_response_code(401);
    exit('Inicia sesión');
}

// Verificamos el token CSRF para impedir peticiones externas no autorizadas.
csrf_verificar();

// Recogemos y validamos los datos recibidos.
$producto = (int) ($_POST['producto_id'] ?? 0);
$cantidad = (int) ($_POST['cantidad'] ?? 1);

if ($producto < 1 || $cantidad < 1 || $cantidad > 20) {
    http_response_code(422);
    exit('Datos del pedido no válidos');
}

$conexion = pdo();

try {
    // Iniciamos la transacción para agrupar todas las operaciones.
    $conexion->beginTransaction();

    // Descontamos el stock solo si hay unidades suficientes.
    $st = $conexion->prepare(
        'UPDATE productos SET stock = stock - ? WHERE id = ? AND stock >= ?'
    );
    $st->execute([$cantidad, $producto, $cantidad]);

    // Si no se ha actualizado el producto, no hay stock suficiente.
    if ($st->rowCount() !== 1) {
        $conexion->rollBack();
        http_response_code(409);
        exit('Sin existencias suficientes');
    }

    // Creamos el pedido del usuario.
    $st = $conexion->prepare(
        'INSERT INTO pedidos (usuario_id) VALUES (?)'
    );
    $st->execute([$_SESSION['usuario_id']]);

    $pedido = (int) $conexion->lastInsertId();

    // Simulamos un fallo para comprobar que se deshacen los cambios.
    if (!empty($_POST['simular_fallo'])) {
        throw new RuntimeException('Fallo simulado a mitad del pedido');
    }

    // Registramos la línea del pedido con el precio actual del producto.
    $st = $conexion->prepare(
        'INSERT INTO lineas_pedido (pedido_id, producto_id, cantidad, precio_cent)
         SELECT ?, id, ?, precio_cent FROM productos WHERE id = ?'
    );
    $st->execute([$pedido, $cantidad, $producto]);

    // Confirmamos todas las operaciones.
    $conexion->commit();

    echo "Pedido $pedido creado";
} catch (Throwable $ex) {
    // Si ocurre un error, deshacemos todas las operaciones pendientes.
    if ($conexion->inTransaction()) {
        $conexion->rollBack();
    }

    // Registramos el error técnico sin mostrar detalles internos.
    error_log($ex->getMessage());

    http_response_code(500);
    exit('No se pudo completar el pedido.');
}