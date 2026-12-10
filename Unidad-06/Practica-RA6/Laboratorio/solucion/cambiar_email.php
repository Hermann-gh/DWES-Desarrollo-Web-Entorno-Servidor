<?php
require __DIR__ . '/seguridad.php';
// ESPEJO E4b: cambiar el email de la cuenta.
// E4b: protección del cambio de email mediante control de sesión y token CSRF.
// E4b: exigimos que el usuario haya iniciado sesión.
// Comprobamos que el usuario haya iniciado sesión.
if (!isset($_SESSION['usuario_id'])) {
    http_response_code(401);
    exit('Inicia sesión');
}
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Comprobamos el token CSRF antes de procesar el cambio.
    csrf_verificar();

    // Validamos el formato del email recibido.
    $email = filter_var(trim($_POST['email'] ?? ''), FILTER_VALIDATE_EMAIL);

    if ($email === false) {
        http_response_code(422);
        exit('Email no válido.');
    }

    try {
        // Actualizamos el email de la cuenta del usuario autenticado.
        pdo()->prepare('UPDATE usuarios SET email = ? WHERE id = ?')
             ->execute([$email, $_SESSION['usuario_id']]);

        echo 'Email cambiado';
    } catch (PDOException $ex) {
        // El código 23000 indica que el email ya está registrado.
        if ($ex->getCode() !== '23000') {
            throw $ex;
        }

        http_response_code(422);
        exit('Ese email ya está registrado.');
    }
}
?>
<!doctype html><meta charset="utf-8"><title>Cambiar email</title>
<form method="post">
  <?= csrf_campo() ?>
  <input name="email" type="email">
  <button>Cambiar</button>
</form>