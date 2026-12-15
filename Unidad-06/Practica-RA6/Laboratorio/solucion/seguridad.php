<?php
// Laboratorio UT6 · versión protegida.
// Las vulnerabilidades se corrigen progresivamente durante los ejercicios.
declare(strict_types=1);

// E9: cargamos la configuración desde el archivo .env.
function config(string $clave): ?string {
    static $configuracion = null;

    if ($configuracion === null) {
        $ruta = __DIR__ . '/.env';

        if (!is_file($ruta)) {
            throw new RuntimeException('No se encuentra el archivo de configuración.');
        }

        $configuracion = parse_ini_file($ruta, false, INI_SCANNER_RAW);
    }

    return $configuracion[$clave] ?? null;
}

// E9: configuramos la visualización de errores según el entorno.
error_reporting(E_ALL);

ini_set(
    'display_errors',
    config('APP_DEBUG') === 'true' ? '1' : '0'
);

// E9: añadimos cabeceras HTTP para reforzar la seguridad.
function cabeceras_seguridad(): void {

    // Evitamos que la página pueda mostrarse dentro de un iframe.
    header("Content-Security-Policy: default-src 'self'; frame-ancestors 'none'");

    // Impedimos que el navegador interprete archivos con un tipo distinto al declarado.
    header('X-Content-Type-Options: nosniff');

    // Limitamos la información del origen que se envía al navegar a otras páginas.
    header('Referrer-Policy: strict-origin-when-cross-origin');

    // Eliminamos la cabecera que revela información sobre PHP.
    header_remove('X-Powered-By');
}

// Aplicamos las cabeceras de seguridad.
cabeceras_seguridad();

// E9: registramos los eventos de seguridad en un archivo JSONL.
function registrar_evento(
    string $nivel,
    string $evento,
    array $contexto = []
): void {

    // Eliminamos posibles contraseñas y tokens del contexto.
    unset(
        $contexto['clave'],
        $contexto['password'],
        $contexto['_token']
    );

    // Preparamos el registro con los datos del evento.
    $registro = [
        'fecha' => date('c'),
        'nivel' => $nivel,
        'evento' => $evento,
        'ip' => $_SERVER['REMOTE_ADDR'] ?? 'desconocida',
        'usuario_id' => $_SESSION['usuario_id'] ?? null,
        'contexto' => $contexto
    ];

    // Convertimos el registro a formato JSON.
    $linea = json_encode(
        $registro,
        JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
    );

    // Guardamos el evento en seguridad.log.
    $ruta = __DIR__ . '/../data/seguridad.log';

    file_put_contents(
        $ruta,
        $linea . PHP_EOL,
        FILE_APPEND | LOCK_EX
    );
}

// Conexión PDO a la base de datos.
// E9: conexión PDO utilizando las credenciales del archivo .env.
function pdo(): PDO {
    static $pdo = null;

    if ($pdo === null) {
        $host = config('DB_HOST');
        $nombre = config('DB_NAME');
        $usuario = config('DB_USER');
        $clave = config('DB_PASSWORD');

        $pdo = new PDO(
            "mysql:host={$host};dbname={$nombre};charset=utf8mb4",
            $usuario,
            $clave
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
