<?php
require __DIR__ . '/seguridad.php';
$u = requiere_login();
$errores = [];
$lineaTxt = $cantTxt = $motivo = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verificar();
    $campo = fn(string $k): string => is_string($_POST[$k] ?? null) ? trim($_POST[$k]) : '';
    $lineaTxt = $campo('linea');
    $cantTxt  = $campo('cantidad');
    $motivo   = $campo('motivo');

    // 1) la línea debe ser de un pedido del propio cliente; de paso, cuántas unidades le quedan por devolver
    $linea = filter_var($lineaTxt, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    $quedan = 0;
    if ($linea === false) {
        $errores['linea'] = 'Línea no válida.';
    } else {
        $st = pdo()->prepare(
            "SELECT l.cantidad - COALESCE((SELECT SUM(d.cantidad) FROM devoluciones d
                                           WHERE d.linea_id = l.id AND d.estado IN ('pendiente','aprobada')), 0)
             FROM lineas_pedido l JOIN pedidos pe ON pe.id = l.pedido_id
             WHERE l.id = ? AND pe.usuario_id = ?");
        $st->execute([$linea, $u['id']]);
        $q = $st->fetchColumn();
        if ($q === false) { $errores['linea'] = 'Línea no válida.'; } else { $quedan = (int) $q; }
    }

    // 2) unidades entre 1 y las que quedan por devolver
    $cantidad = filter_var($cantTxt, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    if ($cantidad === false || ($linea !== false && !isset($errores['linea']) && $cantidad > $quedan)) {
        $errores['cantidad'] = 'Las unidades deben estar entre 1 y ' . max($quedan, 1) . '.';
    }

    // 3) motivo de 10 a 300 caracteres
    if (mb_strlen($motivo) < 10 || mb_strlen($motivo) > 300) {
        $errores['motivo'] = 'El motivo debe tener entre 10 y 300 caracteres.';
    }

    if (!$errores) {
        try {
            pdo()->prepare('INSERT INTO devoluciones (linea_id, usuario_id, cantidad, motivo) VALUES (?, ?, ?, ?)')
                 ->execute([$linea, $u['id'], $cantidad, $motivo]);
            registrar_evento('info', 'devolucion_solicitada', ['linea' => $linea, 'cantidad' => $cantidad]);
            header('Location: devoluciones.php', true, 303);
            exit;
        } catch (PDOException $ex) {
            if ($ex->getCode() !== '23000') throw $ex;                 // restricción de la BD (bd/04)
            $codigo = (int) ($ex->errorInfo[1] ?? 0);
            if ($codigo === 1062) { $errores['linea'] = 'Ya hay una solicitud pendiente para esa línea.'; }
            else                  { $errores['motivo'] = 'Los datos no cumplen las restricciones de la devolución.'; }
        }
    }
    http_response_code(422);
}
$st = pdo()->prepare('SELECT l.id, p.nombre, l.cantidad, pe.creado_en
                      FROM lineas_pedido l JOIN pedidos pe ON pe.id = l.pedido_id JOIN productos p ON p.id = l.producto_id
                      WHERE pe.usuario_id = ? ORDER BY pe.creado_en DESC');
$st->execute([$u['id']]);
$lineas = $st->fetchAll();
?>
<!doctype html><meta charset="utf-8"><title>Nueva devolución</title>
<h1>Solicitar una devolución</h1>
<?php foreach ($errores as $campoErr => $err): ?><p role="alert"><?= e($campoErr) ?>: <?= e($err) ?></p><?php endforeach; ?>
<form method="post">
  <?= csrf_campo() ?>
  <p>Producto: <select name="linea">
    <?php foreach ($lineas as $l): ?>
      <option value="<?= (int) $l['id'] ?>"<?= (string) $l['id'] === $lineaTxt ? ' selected' : '' ?>><?= e($l['nombre']) ?> (compraste <?= (int) $l['cantidad'] ?>, <?= e($l['creado_en']) ?>)</option>
    <?php endforeach; ?>
  </select></p>
  <p>Unidades: <input name="cantidad" type="number" min="1" value="<?= e($cantTxt !== '' ? $cantTxt : '1') ?>"></p>
  <p>Motivo: <textarea name="motivo" required><?= e($motivo) ?></textarea></p>
  <button>Solicitar</button>
</form>
<p><a href="devoluciones.php">Volver</a></p>
