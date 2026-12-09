<?php
require __DIR__ . '/seguridad.php';
// ESPEJO E1b + E2b: buscador de productos.
// ❌ E1b: el texto buscado se concatena en el LIKE (inyección SQL)
// ❌ E2b: el texto buscado y los nombres se imprimen sin escapar (XSS reflejado y almacenado)
// Limitamos el texto de búsqueda a 60 caracteres.
$q = mb_substr($_GET['q'] ?? '', 0, 60);

// Escapamos los comodines para que se busquen como caracteres normales.
$q = strtr($q, [
    '!' => '!!',
    '%' => '!%',
    '_' => '!_'
]);

// Protección contra inyección SQL mediante consulta preparada.
$sql = "SELECT nombre, precio_cent FROM productos WHERE nombre LIKE ? ESCAPE '!' LIMIT 50";
$st = pdo()->prepare($sql);
$st->execute(['%' . $q . '%']);
$productos = $st->fetchAll();
?>
<!doctype html><meta charset="utf-8"><title>Buscar</title>
<form><input name="q" value="<?= e($q) ?>"><button>Buscar</button></form>
<?php if (!$productos): ?>
  <p>No hay resultados para «<?= e($q) ?>»</p>
<?php endif; ?>
<ul><?php foreach ($productos as $p): ?><li><?= e($p['nombre']) ?> · <?= $p['precio_cent'] / 100 ?> €</li><?php endforeach; ?></ul>
