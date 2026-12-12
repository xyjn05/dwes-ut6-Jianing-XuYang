<?php
require __DIR__ . '/seguridad.php';
// ESPEJO E6b: crear un pedido de una línea.
// ❌ Tres escrituras sin transacción y sin comprobar el stock: si algo falla a mitad, queda un pedido sin línea
//    o el stock baja sin pedido; y el stock puede quedar negativo.
if (!isset($_SESSION['usuario_id'])) {
    http_response_code(401);
    exit('Inicia sesión');
}   // en E7: requiere_login()
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit;
}
csrf_verificar();

$producto = filter_var($_POST['producto_id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
$cantidad = filter_var($_POST['cantidad'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 20]]);
$errores = [];
if ($producto === false) $errores['producto_id'] = 'Producto no válido.';
if ($cantidad === false) $errores['cantidad'] = 'La cantidad debe estar entre 1 y 20.';
if ($errores) {
    http_response_code(422);
    exit(implode(' ', $errores));
}

$pdo = pdo();
try {
    $pdo->beginTransaction();

    // primero el UPDATE condicional (puede fallar)
    $st = $pdo->prepare('UPDATE productos SET stock = stock - ? WHERE id = ? AND stock >= ?');
    $st->execute([$cantidad, $producto, $cantidad]);
    if ($st->rowCount() !== 1) {
        $pdo->rollBack();
        http_response_code(409);
        exit('Sin existencias suficientes');
    }

    $pdo->prepare('INSERT INTO pedidos (usuario_id) VALUES (?)')->execute([$_SESSION['usuario_id']]);
    $pedido = (int) $pdo->lastInsertId();

    if (!empty($_POST['simular_fallo'])) {
        throw new RuntimeException('Fallo simulado a mitad del pedido');
    }

    $pdo->prepare('INSERT INTO lineas_pedido (pedido_id, producto_id, cantidad, precio_cent) SELECT ?, id, ?, precio_cent FROM productos WHERE id = ?')
        ->execute([$pedido, $cantidad, $producto]);

    $pdo->commit();
    echo 'Pedido ' . $pedido . ' creado';
} catch (Throwable $ex) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    error_log($ex->getMessage());
    http_response_code(500);
    echo 'No se pudo completar el pedido. No se ha realizado ningún cargo.';
}
