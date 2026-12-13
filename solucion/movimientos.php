<?php
require __DIR__ . '/seguridad.php';
$u = requiere_login();

$c = filter_var($_GET['cuenta'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
if ($c === false) { http_response_code(404); exit('No encontrada'); }

// primero la comprobación de titular, antes de consultar los movimientos
$st = pdo()->prepare('SELECT titular FROM cuentas WHERE id = ?');
$st->execute([$c]);
$titular = $st->fetchColumn();
if ($titular === false || ((int) $titular !== (int) $u['id'] && $u['rol'] !== 'admin')) {
    // en E9: registrar_evento('warning', 'acceso_denegado', ['recurso' => 'cuenta', 'id' => $c]);
    http_response_code(404); exit('No encontrada');
}

$st = pdo()->prepare('SELECT origen, destino, importe_cent, creado_en FROM movimientos WHERE origen = ? OR destino = ? ORDER BY id DESC');
$st->execute([$c, $c]);
header('Content-Type: application/json; charset=utf-8');
echo json_encode($st->fetchAll());