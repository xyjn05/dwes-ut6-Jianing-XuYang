<?php
require __DIR__ . '/seguridad.php';
// ESPEJO E1b + E2b: buscador de productos.
// ❌ E1b: el texto buscado se concatena en el LIKE (inyección SQL)
// ❌ E2b: el texto buscado y los nombres se imprimen sin escapar (XSS reflejado y almacenado)
$q = mb_substr((string) ($_GET['q'] ?? ''), 0, 60);                 // máximo 60 caracteres
$patron = '%' . strtr($q, ['!' => '!!', '%' => '!%', '_' => '!_']) . '%'; // escapa ! % _ y añade % en PHP
$st = pdo()->prepare("SELECT nombre, precio_cent FROM productos WHERE nombre LIKE ? ESCAPE '!' LIMIT 50");
$st->execute([$patron]);
$productos = $st->fetchAll();
?>
<!doctype html>
<meta charset="utf-8">
<title>Buscar</title>
<form><input name="q" value="<?= e($q) ?>"><button>Buscar</button></form>
<?php if (!$productos): ?>
  <p>No hay resultados para «<?= e($q) ?>»</p>
<?php endif; ?>
<ul><?php foreach ($productos as $p): ?><li><?= e($p['nombre']) ?> · <?= $p['precio_cent'] / 100 ?> €</li><?php endforeach; ?></ul>