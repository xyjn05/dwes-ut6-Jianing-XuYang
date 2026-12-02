<?php
require __DIR__ . '/lib.php';
// PRÁCTICA «Securiza tu CRUD» · Devoluciones · alta (versión INICIAL, vulnerable A PROPÓSITO)
// ❌ sin token CSRF
// ❌ no comprueba que la línea sea de un pedido del usuario (se puede devolver lo que compró otro)
// ❌ no valida la cantidad (0, negativa o más de las compradas) ni el motivo
// ❌ permite pedir varias devoluciones de la misma línea
if (!isset($_SESSION['usuario_id'])) { http_response_code(401); exit('Inicia sesión'); }
$mensaje = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    pdo()->prepare('INSERT INTO devoluciones (linea_id, usuario_id, cantidad, motivo) VALUES (?, ?, ?, ?)')
        ->execute([$_POST['linea'], $_SESSION['usuario_id'], $_POST['cantidad'], $_POST['motivo']]);
    $mensaje = 'Solicitud registrada: ' . $_POST['motivo'];
}
$st = pdo()->prepare('SELECT l.id, p.nombre, l.cantidad, pe.creado_en
                      FROM lineas_pedido l JOIN pedidos pe ON pe.id = l.pedido_id JOIN productos p ON p.id = l.producto_id
                      WHERE pe.usuario_id = ? ORDER BY pe.creado_en DESC');
$st->execute([$_SESSION['usuario_id']]);
$lineas = $st->fetchAll();
?>
<!doctype html><meta charset="utf-8"><title>Nueva devolución</title>
<h1>Solicitar una devolución</h1>
<p><?= $mensaje ?></p>
<form method="post">
  <p>Producto: <select name="linea">
    <?php foreach ($lineas as $l): ?>
      <option value="<?= $l['id'] ?>"><?= $l['nombre'] ?> (compraste <?= $l['cantidad'] ?>, <?= $l['creado_en'] ?>)</option>
    <?php endforeach; ?>
  </select></p>
  <p>Unidades: <input name="cantidad" type="number" min="1" value="1"></p>
  <p>Motivo: <textarea name="motivo" required></textarea></p>
  <button>Solicitar</button>
</form>
<p><a href="devoluciones.php">Volver</a></p>
