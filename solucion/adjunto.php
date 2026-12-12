<?php
require __DIR__ . '/seguridad.php';
// ESPEJO E5b (2/2): descarga de adjuntos del aula.
// ❌ Travesía de directorios: ?f=../data/secreto.txt
if (!isset($_SESSION['usuario_id'])) {
    http_response_code(401);
    exit('Inicia sesión');
}   // en E8: requiere_login()
$base   = realpath(__DIR__ . '/../adjuntos') . DIRECTORY_SEPARATOR;
$nombre = basename((string) ($_GET['f'] ?? ''));          // solo el nombre, sin carpetas
$ruta   = realpath($base . $nombre);                      // la ruta real (false si no existe)
if ($ruta === false || !str_starts_with($ruta, $base) || !is_file($ruta)) {
    http_response_code(404);
    exit('No encontrado');
}
header('Content-Type: application/octet-stream');
header('Content-Disposition: attachment; filename="' . $nombre . '"');
header('X-Content-Type-Options: nosniff');
readfile($ruta);