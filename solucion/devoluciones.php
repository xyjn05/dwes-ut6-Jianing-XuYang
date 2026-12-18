<?php
require __DIR__ . '/seguridad.php';
$u = requiere_login();
$esAdmin = $u['rol'] === 'admin';          // el rol sale de la base de datos

const ESTADOS = ['pendiente', 'aprobada', 'rechazada', 'cancelada'];             // lista blanca
const ORDENES = ['d.creada_en DESC', 'p.nombre', 'd.estado'];                    // lista blanca
$estado = in_array($_GET['estado'] ?? '', ESTADOS, true) ? $_GET['estado'] : '';
$orden  = in_array($_GET['orden'] ?? '', ORDENES, true) ? $_GET['orden'] : 'd.creada_en DESC';

$sql = 'SELECT d.id, d.usuario_id, d.cantidad, d.motivo, d.estado, d.creada_en, u.email, p.nombre AS producto
        FROM devoluciones d
        JOIN usuarios u ON u.id = d.usuario_id
        JOIN lineas_pedido l ON l.id = d.linea_id
        JOIN productos p ON p.id = l.producto_id
        WHERE 1 = 1';
$params = [];
if (!$esAdmin)      { $sql .= ' AND d.usuario_id = ?'; $params[] = $u['id']; }
if ($estado !== '') { $sql .= ' AND d.estado = ?';     $params[] = $estado; }
$sql .= " ORDER BY $orden";                              // solo valores de la lista blanca
$st = pdo()->prepare($sql);
$st->execute($params);
$devoluciones = $st->fetchAll();
?>
<!doctype html><meta charset="utf-8"><title>Devoluciones</title>
<h1>Devoluciones</h1>
<p><a href="devolucion_nueva.php">Solicitar una devolución</a></p>
<form method="get">
  Estado: <select name="estado">
    <option value="">todos</option>
    <?php foreach (ESTADOS as $e): ?><option<?= $e === $estado ? ' selected' : '' ?>><?= e($e) ?></option><?php endforeach; ?>
  </select>
  Orden: <select name="orden">
    <option value="d.creada_en DESC">más recientes</option><option value="p.nombre">producto</option><option value="d.estado">estado</option>
  </select>
  <button>Filtrar</button>
</form>
<p>Filtro: <?= e($estado) ?></p>
<table border="1" cellpadding="4">
  <tr><th>N.º</th><th>Cliente</th><th>Producto</th><th>Uds.</th><th>Motivo</th><th>Estado</th><th></th></tr>
  <?php foreach ($devoluciones as $d): ?>
  <tr>
    <td><a href="devolucion_ver.php?id=<?= (int) $d['id'] ?>"><?= (int) $d['id'] ?></a></td>
    <td><?= e($d['email']) ?></td>
    <td><?= e($d['producto']) ?></td>
    <td><?= (int) $d['cantidad'] ?></td>
    <td><?= e($d['motivo']) ?></td>
    <td><?= e($d['estado']) ?></td>
    <td>
      <?php if ($d['estado'] === 'pendiente'): ?>
        <?php if ((int) $d['usuario_id'] === (int) $u['id']): ?>
          <form method="post" action="devolucion_cancelar.php" style="display:inline">
            <?= csrf_campo() ?><input type="hidden" name="id" value="<?= (int) $d['id'] ?>">
            <button>Cancelar</button>
          </form>
        <?php endif; ?>
        <?php if ($esAdmin): ?>
          <form method="post" action="devolucion_resolver.php" style="display:inline">
            <?= csrf_campo() ?><input type="hidden" name="id" value="<?= (int) $d['id'] ?>">
            <button name="decision" value="aprobada">Aprobar</button>
            <button name="decision" value="rechazada">Rechazar</button>
          </form>
        <?php endif; ?>
      <?php endif; ?>
    </td>
  </tr>
  <?php endforeach; ?>
</table>
