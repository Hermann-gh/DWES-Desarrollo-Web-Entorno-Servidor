<?php
require __DIR__ . '/lib.php';
// ESPEJO E7b: cambiar la contraseña.
// ❌ Compara con MD5, guarda la nueva en SHA-1 (rápido, sin sal), no exige longitud y no regenera la sesión.
if (!isset($_SESSION['usuario_id'])) { http_response_code(401); exit('Inicia sesión'); }
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $st = pdo()->prepare('SELECT hash FROM usuarios WHERE id = ?');
    $st->execute([$_SESSION['usuario_id']]);
    if ($st->fetchColumn() !== md5($_POST['actual'] ?? '')) exit('La clave actual no es correcta');
    pdo()->prepare('UPDATE usuarios SET hash = ? WHERE id = ?')->execute([sha1($_POST['nueva']), $_SESSION['usuario_id']]);
    echo 'Clave cambiada';
}

?>
<!doctype html>
<meta charset="utf-8">
<title>Cambiar contraseña</title>

<h1>Cambiar contraseña</h1>

<form method="post">
    <input type="password" name="actual" placeholder="Contraseña actual" required>
    <input type="password" name="nueva" placeholder="Nueva contraseña" required>
    <button type="submit">Cambiar contraseña</button>
</form>