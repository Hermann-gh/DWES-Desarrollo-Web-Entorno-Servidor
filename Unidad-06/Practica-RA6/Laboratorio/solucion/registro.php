<?php
require __DIR__ . '/seguridad.php';

// E7: registro de usuarios con validación y almacenamiento seguro.

const ROLES_PERMITIDOS = ['alumno', 'profesor'];

$errores = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    // Comprobamos el token CSRF.
    csrf_verificar();

    // Recogemos y validamos los datos recibidos.
    $email = filter_var($_POST['email'] ?? '', FILTER_VALIDATE_EMAIL);
    $clave = (string) ($_POST['clave'] ?? '');
    $rol = $_POST['rol'] ?? '';

    if ($email === false || strlen($email) > 255) {
        $errores['email'] = 'Email no válido.';
    }

    if (mb_strlen($clave) < 12) {
        $errores['clave'] = 'La clave debe tener al menos 12 caracteres.';
    }

    if (!in_array($rol, ROLES_PERMITIDOS, true)) {
        $errores['rol'] = 'Rol no permitido.';
    }

    if (!$errores) {
        try {
            // Seleccionamos el algoritmo seguro disponible.
            $algoritmo = defined('PASSWORD_ARGON2ID')
                ? PASSWORD_ARGON2ID
                : PASSWORD_BCRYPT;

            $opciones = $algoritmo === PASSWORD_BCRYPT
                ? ['cost' => 12]
                : [];

            // Guardamos la contraseña mediante un hash seguro.
            $hash = password_hash($clave, $algoritmo, $opciones);

            $st = pdo()->prepare(
                'INSERT INTO usuarios (email, hash, rol) VALUES (?, ?, ?)'
            );
            $st->execute([$email, $hash, $rol]);

            exit('Usuario creado');

        } catch (PDOException $ex) {
            if ($ex->getCode() === '23000') {
                $errores['email'] = 'Ese email ya está registrado.';
            } else {
                error_log($ex->getMessage());
                http_response_code(500);
                exit('No se pudo crear el usuario');
            }
        }
    }

    http_response_code(422);
}
?>
<!doctype html>
<meta charset="utf-8">
<title>Registro</title>

<?php foreach ($errores as $err): ?>
    <p role="alert"><?= e($err) ?></p>
<?php endforeach; ?>

<form method="post">
    <?= csrf_campo() ?>
    <input name="email" type="email" required>
    <input name="clave" type="password" required minlength="12">
    <select name="rol">
        <option value="alumno">Alumno</option>
        <option value="profesor">Profesor</option>
    </select>
    <button>Crear</button>
</form>