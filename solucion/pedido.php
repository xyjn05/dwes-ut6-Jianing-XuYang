<?php
require __DIR__ . '/lib.php';
// ESPEJO E6b: crear un pedido de una línea.
// ❌ Tres escrituras sin transacción y sin comprobar el stock: si algo falla a mitad, queda un pedido sin línea
//    o el stock baja sin pedido; y el stock puede quedar negativo.
if (!isset($_SESSION['usuario_id'])) { http_response_code(401); exit('Inicia sesión'); }
$producto = (int) ($_POST['producto_id'] ?? 0);
$cantidad = (int) ($_POST['cantidad'] ?? 1);
pdo()->prepare('INSERT INTO pedidos (usuario_id) VALUES (?)')->execute([$_SESSION['usuario_id']]);
$pedido = (int) pdo()->lastInsertId();
pdo()->prepare('UPDATE productos SET stock = stock - ? WHERE id = ?')->execute([$cantidad, $producto]);
if (!empty($_POST['simular_fallo'])) { throw new RuntimeException('Fallo simulado a mitad del pedido'); }
pdo()->prepare('INSERT INTO lineas_pedido (pedido_id, producto_id, cantidad, precio_cent) SELECT ?, id, ?, precio_cent FROM productos WHERE id = ?')
    ->execute([$pedido, $cantidad, $producto]);
echo "Pedido $pedido creado";
