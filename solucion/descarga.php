<?php
require __DIR__ . '/seguridad.php';
// ❌ E5b: travesía de directorios (?f=../data/secreto.txt) y sin control de acceso
if (!isset($_SESSION['usuario_id'])) {
    http_response_code(401);
    exit('Inicia sesión');
}   // en E7: requiere_login()
$base   = realpath(__DIR__ . '/../facturas') . DIRECTORY_SEPARATOR;
$nombre = basename((string) ($_GET['f'] ?? ''));          // solo el nombre, sin carpetas
$ruta   = realpath($base . $nombre);                      // la ruta real
if ($ruta === false || !str_starts_with($ruta, $base)) {  // ¿sigue dentro de facturas/?
    http_response_code(404);
    exit('No encontrado');
}
$st = pdo()->prepare('SELECT usuario_id FROM facturas WHERE fichero = ?');
$st->execute([$nombre]);
$propietario = $st->fetchColumn();
if ($propietario === false || ((int) $propietario !== (int) $_SESSION['usuario_id']
    && ($_SESSION['rol'] ?? '') !== 'admin')) {   // en E7: rol de la BD
    http_response_code(404);
    exit('No encontrado');       // 404: no confirmamos que exista
}
header('Content-Type: text/plain; charset=utf-8');
readfile($ruta);
