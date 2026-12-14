<?php
// Laboratorio UT6 · versión protegida.
// Las vulnerabilidades se corrigen progresivamente durante los ejercicios.
declare(strict_types=1);

error_reporting(E_ALL);
ini_set('display_errors', '1'); // En producción debe estar desactivado.

// Conexión PDO a la base de datos.
function pdo(): PDO {
    static $pdo = null;

    if ($pdo === null) {
        $pdo = new PDO(
            'mysql:host=localhost;dbname=ut6_seguridad;charset=utf8mb4',
            'root',
            ''
        );

        $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
    }

    return $pdo;
}

// E7: iniciamos una sesión con opciones de seguridad.
function iniciar_sesion(): void {

    // Evitamos iniciar otra sesión si ya existe una activa.
    if (session_status() === PHP_SESSION_ACTIVE) {
        return;
    }

    // Configuramos las opciones de seguridad de la cookie.
    session_start([
        'cookie_httponly' => true,
        'cookie_secure'   => ($_SERVER['HTTPS'] ?? '') === 'on',
        'cookie_samesite' => 'Lax',
        'use_strict_mode' => true,
    ]);
}

// Iniciamos la sesión segura.
iniciar_sesion();

// Escapa caracteres especiales para evitar ataques XSS.
function e(?string $texto): string {
    return htmlspecialchars(
        $texto ?? '',
        ENT_QUOTES | ENT_SUBSTITUTE,
        'UTF-8'
    );
}

// E4: genera un token CSRF aleatorio y lo conserva durante la sesión.
function csrf_token(): string {
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }

    return $_SESSION['csrf'];
}

// E4: añade el token CSRF al formulario mediante un campo oculto.
function csrf_campo(): string {
    return '<input type="hidden" name="_token" value="' . e(csrf_token()) . '">';
}

// E4: comprueba el token recibido y bloquea las peticiones no autorizadas.
function csrf_verificar(): void {
    $enviado = $_POST['_token'] ?? '';

    if (!is_string($enviado) || !hash_equals(csrf_token(), $enviado)) {
        // Devolvemos 403 porque Apache devuelve 500 al utilizar el código 419.
        http_response_code(403);

        exit('La página ha caducado (token CSRF no válido). Recarga e inténtalo de nuevo.');
    }
}

// E7: obtenemos los datos actuales del usuario desde la base de datos.
function usuario_actual(): ?array {

    // Recuperamos el identificador guardado en la sesión.
    $id = $_SESSION['usuario_id'] ?? null;

    if ($id === null) {
        return null;
    }

    // Consultamos los datos actuales del usuario.
    $st = pdo()->prepare(
        'SELECT id, email, rol FROM usuarios WHERE id = ?'
    );

    $st->execute([$id]);

    return $st->fetch() ?: null;
}

// E7: comprobamos que exista un usuario autenticado.
function requiere_login(): array {

    $usuario = usuario_actual();

    if ($usuario === null) {
        http_response_code(401);
        exit('Inicia sesión');
    }

    return $usuario;
}
