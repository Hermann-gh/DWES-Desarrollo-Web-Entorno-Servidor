<?php
require __DIR__ . '/seguridad.php';
// ❌ E1: inyección SQL por concatenación + contraseñas en MD5
$mensaje = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // E4: verificamos el token antes de procesar el inicio de sesión.
    csrf_verificar();

$email = $_POST['email'] ?? '';
$clave = $_POST['clave'] ?? '';

// Protección contra inyección SQL mediante consultas preparadas.
$st = pdo()->prepare('SELECT * FROM usuarios WHERE email = ?');
$st->execute([$email]);
$usuario = $st->fetch();

// Comprobamos la contraseña en PHP.
if ($usuario && md5($clave) !== $usuario['hash']) {
    $usuario = false;
}
    if ($usuario) {
        $_SESSION['usuario_id'] = $usuario['id'];
        $_SESSION['rol'] = $usuario['rol'];          // ❌ rol cacheado en sesión
        $mensaje = 'Bienvenido/a, ' . $usuario['email'];
    } else {
        // Mensaje genérico para no revelar si una cuenta está registrada.
        $mensaje = 'Credenciales incorrectas';
    }
}
?>
<!doctype html><meta charset="utf-8"><title>Login</title>
<h1>Acceso</h1>
<p><?= e($mensaje) ?></p>
<form method="post">
  <?= csrf_campo() ?>
  <input name="email" placeholder="email"> <input name="clave" type="password" placeholder="clave">
  <button>Entrar</button>
</form>
