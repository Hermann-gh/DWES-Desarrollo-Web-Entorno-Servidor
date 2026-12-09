<?php
require __DIR__ . '/seguridad.php';

// E2: protección frente a XSS almacenado mediante escape de las salidas.
// E4: protección CSRF mediante token de sesión en los formularios POST.

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_SESSION['usuario_id'])) {
    // E4: verificamos el token antes de procesar el comentario.
    csrf_verificar();
    // Recogemos el comentario y eliminamos espacios al principio y al final.
    $texto = trim((string) ($_POST['texto'] ?? ''));

    // Validamos que no esté vacío y que no supere los 500 caracteres.
    if ($texto !== '' && mb_strlen($texto) <= 500) {
        // Usamos una consulta preparada para evitar inyecciones SQL.
        pdo()->prepare('INSERT INTO comentarios (usuario_id, texto) VALUES (?, ?)')
             ->execute([$_SESSION['usuario_id'], $texto]);

        // Redirigimos para evitar que el navegador repita el envío.
        header('Location: comentarios.php', true, 303);
        exit;
    }
}
$lista = pdo()->query('SELECT c.texto, u.email FROM comentarios c JOIN usuarios u ON u.id = c.usuario_id ORDER BY c.id DESC')->fetchAll();
?>
<!doctype html><meta charset="utf-8"><title>Comentarios</title>
<h1>Comentarios</h1>
<form method="post">
  <?= csrf_campo() ?>
  <textarea name="texto"></textarea>
  <button>Publicar</button>
</form>
<?php foreach ($lista as $c): ?>
 <article><strong><?= e($c['email']) ?></strong>: <?= e($c['texto']) ?></article>
<?php endforeach; ?>
