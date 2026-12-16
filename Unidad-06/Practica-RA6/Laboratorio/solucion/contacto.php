<?php
require __DIR__ . '/seguridad.php';

// E9b: obtener las credenciales SMTP desde el archivo .env,
// evitando que los secretos queden expuestos en el código fuente.
$smtpUsuario = config('SMTP_USUARIO');
$smtpClave = config('SMTP_CLAVE');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        // Simulamos un envío SMTP para comprobar el tratamiento de errores.
        if (!str_contains($_POST['mensaje'] ?? '', ' ')) {
            throw new RuntimeException(
                'Fallo SMTP autenticando ' . $smtpUsuario . ':' . $smtpClave
            );
        }

        echo 'Mensaje enviado';
    } catch (RuntimeException $e) {
        // No mostramos el detalle técnico ni las credenciales al usuario.
        http_response_code(500);
        echo 'No se ha podido enviar el mensaje. Inténtalo más tarde.';

        // Registramos el error para su revisión, sin guardar secretos.
        registrar_evento('error', 'contacto_fallido', [
        'detalle' => 'Fallo durante el envío SMTP'
        ]);
    }
}