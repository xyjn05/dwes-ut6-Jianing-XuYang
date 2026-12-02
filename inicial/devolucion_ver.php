<?php
require __DIR__ . '/lib.php';
// PRÁCTICA «Securiza tu CRUD» · Devoluciones · detalle (versión INICIAL, vulnerable A PROPÓSITO)
// ❌ control de acceso roto (IDOR): cualquiera ve cualquier devolución cambiando ?id=
// ❌ salidas sin escapar
if (!isset($_SESSION['usuario_id'])) { http_response_code(401); exit('Inicia sesión'); }
$st = pdo()->prepare('SELECT d.*, u.email, p.nombre AS producto, l.precio_cent
                      FROM devoluciones d JOIN usuarios u ON u.id = d.usuario_id
                      JOIN lineas_pedido l ON l.id = d.linea_id JOIN productos p ON p.id = l.producto_id
                      WHERE d.id = ?');
$st->execute([$_GET['id'] ?? 0]);
$d = $st->fetch();
if (!$d) { http_response_code(404); exit('No existe'); }
?>
<!doctype html><meta charset="utf-8"><title>Devolución <?= $d['id'] ?></title>
<h1>Devolución n.º <?= $d['id'] ?></h1>
<ul>
  <li>Cliente: <?= $d['email'] ?></li>
  <li>Producto: <?= $d['producto'] ?> · <?= $d['cantidad'] ?> uds. · reembolso <?= number_format($d['cantidad'] * $d['precio_cent'] / 100, 2, ',', '.') ?> €</li>
  <li>Motivo: <?= $d['motivo'] ?></li>
  <li>Estado: <?= $d['estado'] ?></li>
</ul>
<p><a href="devoluciones.php">Volver</a></p>
