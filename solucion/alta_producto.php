<?php
require __DIR__ . '/lib.php';
// ESPEJO E3b: alta de productos.
// ❌ Ninguna validación en el servidor: precio negativo, stock gigante, nombre vacío o de 5000 caracteres…
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $st = pdo()->prepare('INSERT INTO productos (nombre, precio_cent, stock) VALUES (?, ?, ?)');
    $st->execute([$_POST['nombre'], (int) round(((float) $_POST['precio']) * 100), (int) $_POST['stock']]);
    echo 'Producto creado';
}
?>
<!doctype html><meta charset="utf-8"><title>Alta de producto</title>
<form method="post">
  <input name="nombre" required maxlength="60"> <input name="precio" type="number" step="0.01" min="0.01">
  <input name="stock" type="number" min="0" max="999"> <button>Crear</button>
</form>
