<?php
require __DIR__ . '/lib.php';
// ❌ E8: control de acceso roto (IDOR). Basta con cambiar ?id= para ver la factura de otro.
if (!isset($_SESSION['usuario_id'])) { http_response_code(401); exit('Inicia sesión'); }
$st = pdo()->prepare('SELECT * FROM facturas WHERE id = ?');
$st->execute([(int) ($_GET['id'] ?? 0)]);
$factura = $st->fetch();
header('Content-Type: application/json; charset=utf-8');
echo json_encode($factura, JSON_UNESCAPED_UNICODE);
