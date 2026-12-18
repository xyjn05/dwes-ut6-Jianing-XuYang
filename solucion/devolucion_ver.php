<?php
require __DIR__ . '/seguridad.php';
$u  = requiere_login();
$id = filter_var($_GET['id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
$st = pdo()->prepare('SELECT d.id, d.usuario_id, d.cantidad, d.motivo, d.estado, u.email, p.nombre AS producto, l.precio_cent
                      FROM devoluciones d JOIN usuarios u ON u.id = d.usuario_id
                      JOIN lineas_pedido l ON l.id = d.linea_id JOIN productos p ON p.id = l.producto_id
                      WHERE d.id = ?');
$st->execute([$id === false ? 0 : $id]);
$d = $st->fetch();
if (!$d) { http_response_code(404); exit('No encontrada'); }
if ((int) $d['usuario_id'] !== (int) $u['id'] && $u['rol'] !== 'admin') {     // ¿es suya (o es admin)?
    registrar_evento('warning', 'acceso_denegado', ['recurso' => 'devolucion', 'id' => $id]);
    http_response_code(404); exit('No encontrada');                          // 404: no confirmamos que exista
}
?>
<!doctype html><meta charset="utf-8"><title>Devolución <?= (int) $d['id'] ?></title>
<h1>Devolución n.º <?= (int) $d['id'] ?></h1>
<ul>
  <li>Cliente: <?= e($d['email']) ?></li>
  <li>Producto: <?= e($d['producto']) ?> · <?= (int) $d['cantidad'] ?> uds. · reembolso <?= e(number_format($d['cantidad'] * $d['precio_cent'] / 100, 2, ',', '.')) ?> €</li>
  <li>Motivo: <?= e($d['motivo']) ?></li>
  <li>Estado: <?= e($d['estado']) ?></li>
</ul>
<p><a href="devoluciones.php">Volver</a></p>
