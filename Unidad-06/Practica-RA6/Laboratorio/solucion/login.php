
<?php
require __DIR__ . '/seguridad.php';

// E8: límite de intentos para proteger el acceso frente a fuerza bruta.
const MAX_INTENTOS = 5;
const BLOQUEO_SEG = 300; // 5 minutos.

// E7: migración de contraseñas MD5 a Argon2id y sesión segura.

$mensaje = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    // Verificamos el token CSRF.
    csrf_verificar();

    $email = $_POST['email'] ?? '';
    $clave = $_POST['clave'] ?? '';

    // Buscamos el usuario mediante una consulta preparada.
    $st = pdo()->prepare('SELECT * FROM usuarios WHERE email = ?');
    $st->execute([$email]);
    $usuario = $st->fetch();

    // Comprobamos si la cuenta está temporalmente bloqueada.
    if (
        $usuario
        && $usuario['bloqueado_hasta'] !== null
        && strtotime($usuario['bloqueado_hasta']) > time()
    ) {
        // E9: registramos el intento de acceso a una cuenta bloqueada.
        registrar_evento('warning', 'login_bloqueado', [
            'email' => $email
        ]);

        http_response_code(429);
        exit('Demasiados intentos. Prueba de nuevo en unos minutos.');
    }

    $valida = false;

    // Seleccionamos Argon2id o BCrypt como alternativa.
    $algoritmo = defined('PASSWORD_ARGON2ID')
        ? PASSWORD_ARGON2ID
        : PASSWORD_BCRYPT;

    $opciones = $algoritmo === PASSWORD_BCRYPT
        ? ['cost' => 12]
        : [];

    if ($usuario) {

        // Detectamos si la contraseña todavía está almacenada en MD5.
        if (preg_match('/^[a-f0-9]{32}$/i', $usuario['hash'])) {

            // Comprobamos la contraseña antigua.
            $valida = hash_equals($usuario['hash'], md5($clave));

            // Si coincide, actualizamos el hash a Argon2id.
            if ($valida) {
                $nuevoHash = password_hash($clave, $algoritmo, $opciones);

                pdo()->prepare('UPDATE usuarios SET hash = ? WHERE id = ?')
                    ->execute([$nuevoHash, $usuario['id']]);
            }

        } else {

            // Comprobamos las contraseñas almacenadas con un hash moderno.
            $valida = password_verify($clave, $usuario['hash']);

            // Actualizamos el hash si los parámetros necesitan mejorarse.
            if (
                $valida &&
                password_needs_rehash($usuario['hash'], $algoritmo, $opciones)
            ) {
                $nuevoHash = password_hash($clave, $algoritmo, $opciones);

                pdo()->prepare('UPDATE usuarios SET hash = ? WHERE id = ?')
                    ->execute([$nuevoHash, $usuario['id']]);
            }
        }
    }

    if ($valida) {

        // E8: reiniciamos el contador después de un acceso correcto.
        pdo()->prepare(
            'UPDATE usuarios SET intentos = 0, bloqueado_hasta = NULL WHERE id = ?'
        )->execute([$usuario['id']]);

        // Regeneramos el identificador para evitar la fijación de sesión.
        session_regenerate_id(true);

        // Guardamos únicamente el identificador del usuario.
        unset($_SESSION['rol']);
        $_SESSION['usuario_id'] = $usuario['id'];

        // E9: registramos el inicio de sesión correcto.
        registrar_evento('info', 'login_correcto', [
            'email' => $email
        ]);

        $mensaje = 'Bienvenido/a, ' . $usuario['email'];

    } else {

        // E9: registramos el intento fallido de inicio de sesión.
        registrar_evento('warning', 'login_fallido', [
            'email' => $email
        ]);

        // E8: aumentamos el contador cuando falla la contraseña.
        if ($usuario) {

            $intentos = (int) $usuario['intentos'] + 1;

            // Al quinto fallo, bloqueamos la cuenta durante cinco minutos.
            $bloqueo = $intentos >= MAX_INTENTOS
                ? date('Y-m-d H:i:s', time() + BLOQUEO_SEG)
                : null;

            // Si se bloquea, dejamos el contador a cero.
            pdo()->prepare(
                'UPDATE usuarios SET intentos = ?, bloqueado_hasta = ? WHERE id = ?'
            )->execute([
                $bloqueo ? 0 : $intentos,
                $bloqueo,
                $usuario['id']
            ]);
        }

        http_response_code(401);
        $mensaje = 'Credenciales incorrectas';
    }
}
?>
<!doctype html>
<meta charset="utf-8">
<title>Login</title>

<h1>Acceso</h1>
<p><?= e($mensaje) ?></p>

<form method="post">
  <?= csrf_campo() ?>
  <input name="email" placeholder="email">
  <input name="clave" type="password" placeholder="clave">
  <button>Entrar</button>
</form>
