<?php
require __DIR__ . '/lib.php';
// PRÁCTICA «Securiza tu CRUD» · Devoluciones · listado (versión INICIAL, vulnerable A PROPÓSITO)
// ❌ estado y orden concatenados en el SQL (inyección SQL)
// ❌ el rol se lee de la sesión, no de la base de datos
// ❌ el motivo y el email se imprimen sin escapar (XSS almacenado)
// ❌ «Cancelar» es un enlace GET y «Resolver» un formulario sin token (CSRF)
if (!isset($_SESSION['usuario_id'])) { http_response_code(401); exit('Inicia sesión'); }
$esAdmin = ($_SESSION['rol'] ?? '') === 'admin';
$estado = $_GET['estado'] ?? '';
$orden  = $_GET['orden'] ?? 'd.creada_en DESC';

$sql = "SELECT d.id, d.cantidad, d.motivo, d.estado, d.creada_en, u.email, p.nombre AS producto
        FROM devoluciones d
        JOIN usuarios u ON u.id = d.usuario_id
        JOIN lineas_pedido l ON l.id = d.linea_id
        JOIN productos p ON p.id = l.producto_id
        WHERE 1 = 1";
if (!$esAdmin) $sql .= ' AND d.usuario_id = ' . $_SESSION['usuario_id'];
if ($estado !== '') $sql .= " AND d.estado = '$estado'";
$sql .= " ORDER BY $orden";
$devoluciones = pdo()->query($sql)->fetchAll();
?>
<!doctype html><meta charset="utf-8"><title>Devoluciones</title>
<h1>Devoluciones</h1>
<p><a href="devolucion_nueva.php">Solicitar una devolución</a></p>
<form method="get">
  Estado: <select name="estado">
    <option value="">todos</option><option>pendiente</option><option>aprobada</option><option>rechazada</option><option>cancelada</option>
  </select>
  Orden: <select name="orden">
    <option value="d.creada_en DESC">más recientes</option><option value="p.nombre">producto</option><option value="d.estado">estado</option>
  </select>
  <button>Filtrar</button>
</form>
<p>Filtro: <?= $estado ?></p>
<table border="1" cellpadding="4">
  <tr><th>N.º</th><th>Cliente</th><th>Producto</th><th>Uds.</th><th>Motivo</th><th>Estado</th><th></th></tr>
  <?php foreach ($devoluciones as $d): ?>
  <tr>
    <td><a href="devolucion_ver.php?id=<?= $d['id'] ?>"><?= $d['id'] ?></a></td>
    <td><?= $d['email'] ?></td>
    <td><?= $d['producto'] ?></td>
    <td><?= $d['cantidad'] ?></td>
    <td><?= $d['motivo'] ?></td>
    <td><?= $d['estado'] ?></td>
    <td>
      <?php if ($d['estado'] === 'pendiente'): ?>
        <a href="devolucion_cancelar.php?id=<?= $d['id'] ?>">Cancelar</a>
        <?php if ($esAdmin): ?>
          <form method="post" action="devolucion_resolver.php" style="display:inline">
            <input type="hidden" name="id" value="<?= $d['id'] ?>">
            <button name="decision" value="aprobada">Aprobar</button>
            <button name="decision" value="rechazada">Rechazar</button>
          </form>
        <?php endif; ?>
      <?php endif; ?>
    </td>
  </tr>
  <?php endforeach; ?>
</table>
