<?php
require __DIR__ . '/seguridad.php';
// E3b: validación de los datos recibidos en el servidor.
$errores = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // E4: verificamos el token antes de procesar el alta del producto.
    csrf_verificar();

    // Recogemos y limpiamos los datos enviados.
    $nombre = trim($_POST['nombre'] ?? '');
    $precio = str_replace(',', '.', trim($_POST['precio'] ?? ''));
    $stock = $_POST['stock'] ?? '';

    // Validamos que el nombre tenga entre 1 y 60 caracteres.
    if (mb_strlen($nombre) < 1 || mb_strlen($nombre) > 60) {
        $errores['nombre'] = 'El nombre debe tener entre 1 y 60 caracteres.';
    }

    // Validamos el formato y el rango del precio.
    if (!preg_match('/^\d{1,4}(\.\d{1,2})?$/', $precio)) {
        $errores['precio'] = 'El precio debe estar entre 0,01 y 9999,99.';
    } else {
        // Convertimos el precio a céntimos sin utilizar números decimales.
        $partes = explode('.', $precio);
        $euros = (int) $partes[0];
        $centimos = (int) str_pad($partes[1] ?? '', 2, '0');

        $precioCentimos = ($euros * 100) + $centimos;

        if ($precioCentimos < 1 || $precioCentimos > 999999) {
            $errores['precio'] = 'El precio debe estar entre 0,01 y 9999,99.';
        }
    }

    // Validamos que el stock sea un número entero entre 0 y 999.
    $stockValidado = filter_var($stock, FILTER_VALIDATE_INT);

    if ($stockValidado === false || $stockValidado < 0 || $stockValidado > 999) {
        $errores['stock'] = 'El stock debe ser un número entero entre 0 y 999.';
    }

    // Solo guardamos el producto si todas las validaciones son correctas.
    if (!$errores) {
        $st = pdo()->prepare(
            'INSERT INTO productos (nombre, precio_cent, stock) VALUES (?, ?, ?)'
        );
        $st->execute([$nombre, $precioCentimos, $stockValidado]);

        exit('Producto creado');
    }

    // Indicamos que los datos enviados no superan la validación.
    http_response_code(422);
}
?>
<!doctype html>
<meta charset="utf-8">
<title>Alta de producto</title>

<?php foreach ($errores as $err): ?>
  <p role="alert"><?= e($err) ?></p>
<?php endforeach; ?>

<form method="post">
  <?= csrf_campo() ?>
  <input name="nombre" required maxlength="60" placeholder="Nombre del producto">
  <input name="precio" type="text" required placeholder="Precio">
  <input name="stock" type="number" required min="0" max="999" placeholder="Stock">
  <button>Crear</button>
</form>
