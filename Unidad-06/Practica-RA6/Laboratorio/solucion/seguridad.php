<?php
// Laboratorio UT6 · versión INICIAL (contiene vulnerabilidades A PROPÓSITO).
// NO desplegar nunca este código en un servidor accesible.
declare(strict_types=1);
error_reporting(E_ALL);
ini_set('display_errors', '1');           // ❌ en producción: Off (UT6 4.3)

function pdo(): PDO {
    static $pdo = null;
    if ($pdo === null) {
        // ❌ credenciales "a fuego" en el código y usuario root sin contraseña (UT6 4.4, ejercicio E9)
        $pdo = new PDO('mysql:host=localhost;dbname=ut6_seguridad;charset=utf8mb4', 'root', '');
        $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
    }
    return $pdo;
}
session_start();                          // ❌ sin HttpOnly/SameSite/strict_mode (UT6 3.2)

// Escapa caracteres especiales para evitar ataques XSS al mostrar datos.
function e(?string $texto): string {
    return htmlspecialchars($texto ?? '', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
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
        http_response_code(419);
        exit('La página ha caducado (token CSRF no válido). Recarga e inténtalo de nuevo.');
    }
}