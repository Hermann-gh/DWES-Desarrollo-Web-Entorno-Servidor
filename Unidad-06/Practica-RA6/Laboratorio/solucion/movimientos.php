<?php
require __DIR__ . '/seguridad.php';

// E8b: proteger los movimientos de cada cuenta frente a accesos IDOR.
// Comprobamos que el usuario haya iniciado sesión.
$u = requiere_login();

// Validamos que el identificador de cuenta sea un entero mayor o igual que 1.
$cuenta = filter_var(
    $_GET['cuenta'] ?? null,
    FILTER_VALIDATE_INT,
    ['options' => ['min_range' => 1]]
);

// Si el identificador no es válido, respondemos con un error 404.
if ($cuenta === false) {
    http_response_code(404);
    exit('No encontrada');
}

// Buscamos el titular de la cuenta antes de consultar sus movimientos.
$st = pdo()->prepare('SELECT titular FROM cuentas WHERE id = ?');
$st->execute([$cuenta]);
$titular = $st->fetchColumn();

// Comprobamos que la cuenta exista y pertenezca al usuario o que sea administrador.
// Respondemos 404 para no revelar si una cuenta ajena existe.
if (
    $titular === false ||
    ((int) $titular !== (int) $u['id'] && $u['rol'] !== 'admin')
) {
    // Registramos el intento de acceder a una cuenta sin autorización.
    registrar_evento('warning', 'acceso_denegado', [
        'recurso' => 'cuenta',
        'id' => $cuenta
    ]);

    http_response_code(404);
    exit('No encontrada');
}

// Consultamos los movimientos únicamente después de comprobar los permisos.
$st = pdo()->prepare(
    'SELECT origen, destino, importe_cent, creado_en
     FROM movimientos
     WHERE origen = ? OR destino = ?
     ORDER BY id DESC'
);
$st->execute([$cuenta, $cuenta]);

// Devolvemos los movimientos en formato JSON.
header('Content-Type: application/json; charset=utf-8');
echo json_encode($st->fetchAll());