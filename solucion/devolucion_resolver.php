<?php
require __DIR__ . '/seguridad.php';
$u = requiere_login();
if ($u['rol'] !== 'admin') {                                                    // rol leído de la BD
    registrar_evento('warning', 'acceso_denegado', ['recurso' => 'devolucion_resolver']);
    http_response_code(403); exit('Solo administración');
}
if ($_SERVER['REQUEST_METHOD'] !== 'POST') { http_response_code(405); header('Allow: POST'); exit('Método no permitido'); }
csrf_verificar();

const DECISIONES = ['aprobada', 'rechazada'];                                    // lista blanca
$id       = filter_var($_POST['id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
$decision = in_array($_POST['decision'] ?? '', DECISIONES, true) ? $_POST['decision'] : null;
if ($id === false || $decision === null) { http_response_code(422); exit('Datos no válidos'); }

$pdo = pdo();
try {
    $pdo->beginTransaction();
    // el estado solo cambia si sigue pendiente: la segunda aprobación no hace nada (409)
    $st = $pdo->prepare("UPDATE devoluciones SET estado = ?, resuelta_por = ?, resuelta_en = NOW() WHERE id = ? AND estado = 'pendiente'");
    $st->execute([$decision, $u['id'], $id]);
    if ($st->rowCount() !== 1) { $pdo->rollBack(); http_response_code(409); exit('Ya resuelta o inexistente'); }

    if ($decision === 'aprobada') {
        $st = $pdo->prepare('SELECT d.usuario_id, d.cantidad, l.producto_id, l.precio_cent
                             FROM devoluciones d JOIN lineas_pedido l ON l.id = d.linea_id WHERE d.id = ?');
        $st->execute([$id]);
        $d = $st->fetch();
        $importe = (int) $d['cantidad'] * (int) $d['precio_cent'];

        $pdo->prepare('UPDATE productos SET stock = stock + ? WHERE id = ?')->execute([$d['cantidad'], $d['producto_id']]);
        $st = $pdo->prepare('UPDATE cuentas SET saldo_cent = saldo_cent - ? WHERE id = 3 AND saldo_cent >= ?');   // cuenta de la tienda
        $st->execute([$importe, $importe]);
        if ($st->rowCount() !== 1) { $pdo->rollBack(); http_response_code(409); exit('Saldo insuficiente en la tienda'); }
        if (!empty($_POST['simular_fallo'])) { throw new RuntimeException('Fallo simulado a mitad de operación'); }

        $st = $pdo->prepare('SELECT id FROM cuentas WHERE titular = ? LIMIT 1');
        $st->execute([$d['usuario_id']]);
        $cuenta = $st->fetchColumn();
        if ($cuenta === false) { throw new RuntimeException('El cliente no tiene cuenta'); }
        $pdo->prepare('UPDATE cuentas SET saldo_cent = saldo_cent + ? WHERE id = ?')->execute([$importe, $cuenta]);
        $pdo->prepare('INSERT INTO movimientos (origen, destino, importe_cent, referencia) VALUES (3, ?, ?, ?)')
            ->execute([$cuenta, $importe, 'devolucion-' . $id . '-' . bin2hex(random_bytes(6))]);
    }
    $pdo->commit();
    registrar_evento('info', 'devolucion_resuelta', ['id' => $id, 'decision' => $decision]);
    header('Location: devoluciones.php', true, 303);
} catch (Throwable $ex) {
    if ($pdo->inTransaction()) { $pdo->rollBack(); }                             // ¡nunca capturar sin deshacer!
    error_log($ex->getMessage());
    http_response_code(500);
    echo 'No se pudo completar la operación. No se ha movido dinero ni stock.';
}
