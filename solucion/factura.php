<?php
require __DIR__ . '/seguridad.php';
// ❌ E8: control de acceso roto (IDOR). Basta con cambiar ?id= para ver la factura de otro.
$u  = requiere_login();
$id = filter_var($_GET['id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
$st = pdo()->prepare('SELECT id, usuario_id, concepto, total_cent FROM facturas WHERE id = ?');
$st->execute([$id === false ? 0 : $id]);
$factura = $st->fetch();
if (!$factura) {
    http_response_code(404);
    exit('No encontrada');
}
if ((int) $factura['usuario_id'] !== (int) $u['id'] && $u['rol'] !== 'admin') {   // ¿es suya?
    // en E9: registrar_evento('warning', 'acceso_denegado', ['recurso' => 'factura', 'id' => $id]);
    http_response_code(403);
    exit('No autorizado');
}
header('Content-Type: application/json; charset=utf-8');
echo json_encode($factura, JSON_UNESCAPED_UNICODE);
