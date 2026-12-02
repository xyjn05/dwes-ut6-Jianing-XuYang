<?php
require __DIR__ . '/lib.php';
// ESPEJO E1b + E2b: buscador de productos.
// ❌ E1b: el texto buscado se concatena en el LIKE (inyección SQL)
// ❌ E2b: el texto buscado y los nombres se imprimen sin escapar (XSS reflejado y almacenado)
$q = $_GET['q'] ?? '';
$productos = pdo()->query("SELECT nombre, precio_cent FROM productos WHERE nombre LIKE '%$q%'")->fetchAll();
?>
<!doctype html><meta charset="utf-8"><title>Buscar</title>
<form><input name="q" value="<?= $q ?>"><button>Buscar</button></form>
<?php if (!$productos): ?>
  <p>No hay resultados para «<?= $q ?>»</p>
<?php endif; ?>
<ul><?php foreach ($productos as $p): ?><li><?= $p['nombre'] ?> · <?= $p['precio_cent'] / 100 ?> €</li><?php endforeach; ?></ul>
