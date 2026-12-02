<?php
require __DIR__ . '/lib.php';
// ESPEJO E8b: movimientos de una cuenta.
// ❌ IDOR: cualquier usuario con sesión ve los movimientos de cualquier cuenta cambiando ?cuenta=
if (!isset($_SESSION['usuario_id'])) { http_response_code(401); exit('Inicia sesión'); }
$st = pdo()->prepare('SELECT origen, destino, importe_cent, creado_en FROM movimientos WHERE origen = ? OR destino = ? ORDER BY id DESC');
$c = (int) ($_GET['cuenta'] ?? 0);
$st->execute([$c, $c]);
header('Content-Type: application/json; charset=utf-8');
echo json_encode($st->fetchAll());
