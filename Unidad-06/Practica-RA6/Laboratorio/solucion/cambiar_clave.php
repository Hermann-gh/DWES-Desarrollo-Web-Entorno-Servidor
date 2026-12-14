
<?php
require __DIR__ . '/seguridad.php';

// E7b: cambio seguro de contraseña.
// Aceptamos hashes MD5 antiguos y hashes modernos.
// Exigimos una contraseña robusta y regeneramos la sesión.

$u = requiere_login();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    // Verificamos el token CSRF.
    csrf_verificar();

    // Recogemos los datos del formulario.
    $actual = (string) ($_POST['actual'] ?? '');
    $nueva = (string) ($_POST['nueva'] ?? '');

    // Comprobamos la longitud mínima de la nueva contraseña.
    if (mb_strlen($nueva) < 12) {
        http_response_code(422);
        exit('La nueva contraseña debe tener al menos 12 caracteres.');
    }

    // Recuperamos el hash actual del usuario.
    $st = pdo()->prepare('SELECT hash FROM usuarios WHERE id = ?');
    $st->execute([$u['id']]);
    $hashActual = $st->fetchColumn();

    // Comprobamos si es un hash MD5 antiguo.
    $esMd5 = is_string($hashActual)
        && preg_match('/^[a-f0-9]{32}$/i', $hashActual);

    if ($esMd5) {
        $correcta = hash_equals($hashActual, md5($actual));
    } else {
        // Para hashes modernos utilizamos password_verify().
        $correcta = is_string($hashActual)
            && password_verify($actual, $hashActual);
    }

    // Si la contraseña actual no coincide, rechazamos el cambio.
    if (!$correcta) {
        http_response_code(403);
        exit('La contraseña actual no es correcta.');
    }

    // Seleccionamos el algoritmo seguro disponible.
    $algoritmo = defined('PASSWORD_ARGON2ID')
        ? PASSWORD_ARGON2ID
        : PASSWORD_BCRYPT;

    $opciones = $algoritmo === PASSWORD_BCRYPT
        ? ['cost' => 12]
        : [];

    // Generamos el nuevo hash seguro.
    $nuevoHash = password_hash($nueva, $algoritmo, $opciones);

    // Actualizamos la contraseña en la base de datos.
    $st = pdo()->prepare('UPDATE usuarios SET hash = ? WHERE id = ?');
    $st->execute([$nuevoHash, $u['id']]);

    // Renovamos el identificador de sesión.
    session_regenerate_id(true);

    echo 'Clave cambiada correctamente.';
}
?>

<!doctype html>
<meta charset="utf-8">
<title>Cambiar contraseña</title>

<h1>Cambiar contraseña</h1>

<form method="post">
    <?= csrf_campo() ?>

    <label>
        Contraseña actual:
        <input type="password" name="actual" required>
    </label>

    <br>

    <label>
        Nueva contraseña:
        <input type="password" name="nueva" required minlength="12">
    </label>

    <br>

    <button type="submit">Cambiar contraseña</button>
</form>
