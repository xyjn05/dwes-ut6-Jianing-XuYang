<?php
require __DIR__ . '/lib.php';
// PRÁCTICA «Securiza tu CRUD» · Devoluciones · aprobar o rechazar (versión INICIAL, vulnerable A PROPÓSITO)
// ❌ sin token CSRF; ❌ el rol se lee de la sesión
// ❌ la decisión se guarda tal cual llega (inyección SQL y valores fuera de la lista)
// ❌ cuatro escrituras sin transacción: si una falla, el dinero o el stock quedan a medias
// ❌ no comprueba que siga pendiente: aprobar dos veces reembolsa dos veces
if (($_SESSION['rol'] ?? '') !== 'admin') { http_response_code(403); exit('Solo administración'); }
$id       = (int) ($_POST['id'] ?? 0);
$decision = $_POST['decision'] ?? '';
$pdo = pdo();
$pdo->exec("UPDATE devoluciones SET estado = '$decision', resuelta_por = {$_SESSION['usuario_id']}, resuelta_en = NOW() WHERE id = $id");

if ($decision === 'aprobada') {
    $st = $pdo->prepare('SELECT d.usuario_id, d.cantidad, l.producto_id, l.precio_cent
                         FROM devoluciones d JOIN lineas_pedido l ON l.id = d.linea_id WHERE d.id = ?');
    $st->execute([$id]);
    $d = $st->fetch();
    $importe = $d['cantidad'] * $d['precio_cent'];
    $pdo->prepare('UPDATE productos SET stock = stock + ? WHERE id = ?')->execute([$d['cantidad'], $d['producto_id']]);
    $pdo->prepare('UPDATE cuentas SET saldo_cent = saldo_cent - ? WHERE id = 3')->execute([$importe]);   // cuenta de la tienda
    if (!empty($_POST['simular_fallo'])) { throw new RuntimeException('Fallo simulado a mitad de operación'); }
    $st = $pdo->prepare('SELECT id FROM cuentas WHERE titular = ? LIMIT 1');
    $st->execute([$d['usuario_id']]);
    $cuenta = $st->fetchColumn();
    $pdo->prepare('UPDATE cuentas SET saldo_cent = saldo_cent + ? WHERE id = ?')->execute([$importe, $cuenta]);
    $pdo->prepare('INSERT INTO movimientos (origen, destino, importe_cent, referencia) VALUES (3, ?, ?, ?)')
        ->execute([$cuenta, $importe, 'devolucion-' . $id . '-' . uniqid()]);
}
header('Location: devoluciones.php');
