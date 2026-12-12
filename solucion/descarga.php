<?php
require __DIR__ . '/seguridad.php';
// ❌ E5b: travesía de directorios (?f=../data/secreto.txt) y sin control de acceso
$u = requiere_login();
$base   = realpath(__DIR__ . '/../facturas') . DIRECTORY_SEPARATOR;
$nombre = basename((string) ($_GET['f'] ?? ''));
$ruta   = realpath($base . $nombre);
if ($ruta === false || !str_starts_with($ruta, $base)) {
    http_response_code(404);
    exit('No encontrado');
}
$st = pdo()->prepare('SELECT usuario_id FROM facturas WHERE fichero = ?');
$st->execute([$nombre]);
$propietario = $st->fetchColumn();
if ($propietario === false || ((int) $propietario !== (int) $u['id'] && $u['rol'] !== 'admin')) {
    http_response_code(404);
    exit('No encontrado');
}
header('Content-Type: text/plain; charset=utf-8');
readfile($ruta);
