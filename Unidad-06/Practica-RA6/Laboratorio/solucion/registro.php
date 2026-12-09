<?php
require __DIR__ . '/seguridad.php';
// E3: validación en servidor mediante listas blancas.
// E7: pendiente de sustituir MD5 por password_hash().

// Lista blanca: solo se permiten estos dos roles.
const ROLES_PERMITIDOS = ['alumno', 'profesor'];
// Guardamos los errores de validación.
$errores = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // E4: verificamos el token antes de procesar el registro.
    csrf_verificar();

    // Validamos el email y comprobamos que no supere los 255 caracteres.
    $email = filter_var($_POST['email'] ?? '', FILTER_VALIDATE_EMAIL);
    $clave = (string) ($_POST['clave'] ?? '');
    $rol = $_POST['rol'] ?? '';

    if ($email === false || strlen($email) > 255) {
        $errores['email'] = 'Email no válido.';
    }

    // Exigimos una contraseña de al menos 12 caracteres.
    if (mb_strlen($clave) < 12) {
        $errores['clave'] = 'La clave debe tener al menos 12 caracteres.';
    }

    // Comprobamos que el rol pertenezca a nuestra lista blanca.
    if (!in_array($rol, ROLES_PERMITIDOS, true)) {
        $errores['rol'] = 'Rol no permitido.';
    }

    if (!$errores) {
        try {
            pdo()->prepare('INSERT INTO usuarios (email, hash, rol) VALUES (?, ?, ?)')
                 ->execute([$email, md5($clave), $rol]); // En E7 se utilizará password_hash().

            exit('Usuario creado');
        } catch (PDOException $ex) {
            // El código 23000 indica que se ha incumplido una restricción UNIQUE.
            if ($ex->getCode() !== '23000') {
                throw $ex;
            }

            $errores['email'] = 'Ese email ya está registrado.';
        }
    }

    // Indicamos que los datos enviados no superan la validación.
    http_response_code(422);
}
?>
<!doctype html><meta charset="utf-8"><title>Registro</title>
<?php foreach ($errores as $err): ?>
  <p role="alert"><?= e($err) ?></p>
<?php endforeach; ?>
<form method="post">
  <?= csrf_campo() ?>
  <input name="email" type="email" required>
  <input name="clave" type="password" required minlength="12">
  <select name="rol">
  <option>alumno</option>
  <option>profesor</option>
</select>
  <button>Crear</button>
</form>
