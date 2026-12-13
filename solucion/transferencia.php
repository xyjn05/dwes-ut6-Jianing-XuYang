<?php
require __DIR__ . '/seguridad.php';
// ❌ E6: dos UPDATE sin transacción. Si el segundo falla, el dinero "desaparece".
$u = requiere_login();
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit;
}
csrf_verificar();

$origen  = (int) ($_POST['origen'] ?? 1);
$destino = (int) ($_POST['destino'] ?? 2);
$importe = (int) ($_POST['importe'] ?? 0);   // en céntimos
$pdo = pdo();
try {
    $pdo->beginTransaction();

    // la cuenta de origen debe ser del usuario (si no, 403)
    $tit = $pdo->prepare('SELECT titular FROM cuentas WHERE id = ?');
    $tit->execute([$origen]);
    $titular = $tit->fetchColumn();
    if ($titular === false || (int) $titular !== (int) $u['id']) {
        $pdo->rollBack();
        http_response_code(403);
        exit('No autorizado');
    }

    $resta = $pdo->prepare('UPDATE cuentas SET saldo_cent = saldo_cent - ? WHERE id = ? AND saldo_cent >= ?');
    $resta->execute([$importe, $origen, $importe]);
    if ($resta->rowCount() !== 1) {
        $pdo->rollBack();
        http_response_code(409);
        exit('Saldo insuficiente');
    }
    if (!empty($_POST['simular_fallo'])) {
        throw new RuntimeException('Fallo simulado a mitad de operación');
    }
    $pdo->prepare('UPDATE cuentas SET saldo_cent = saldo_cent + ? WHERE id = ?')->execute([$importe, $destino]);
    $pdo->prepare('INSERT INTO movimientos (origen, destino, importe_cent, referencia) VALUES (?, ?, ?, ?)')
        ->execute([$origen, $destino, $importe, bin2hex(random_bytes(8))]);
    $pdo->commit();                          // se confirman las tres cosas juntas
    registrar_evento('info', 'transferencia_realizada', ['origen' => $origen, 'destino' => $destino, 'importe_cent' => $importe]);
    echo 'Transferencia hecha';
} catch (Throwable $ex) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }   // ¡nunca capturar sin deshacer!
    error_log($ex->getMessage());                      // el detalle, al log
    http_response_code(500);
    echo 'No se pudo completar la transferencia. No se ha movido dinero.';
}
