<?php
require __DIR__ . '/lib.php';
// ❌ E6: dos UPDATE sin transacción. Si el segundo falla, el dinero "desaparece".
$origen  = (int) ($_POST['origen'] ?? 1);
$destino = (int) ($_POST['destino'] ?? 2);
$importe = (int) ($_POST['importe'] ?? 0);   // en céntimos
pdo()->prepare('UPDATE cuentas SET saldo_cent = saldo_cent - ? WHERE id = ?')->execute([$importe, $origen]);
if (!empty($_POST['simular_fallo'])) { throw new RuntimeException('Fallo simulado a mitad de operación'); }
pdo()->prepare('UPDATE cuentas SET saldo_cent = saldo_cent + ? WHERE id = ?')->execute([$importe, $destino]);
echo 'Transferencia hecha';
