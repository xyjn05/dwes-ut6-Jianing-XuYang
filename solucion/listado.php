<?php
require __DIR__ . '/seguridad.php';
// ❌ E5a: el criterio de orden se concatena sin lista blanca
const COLUMNAS = ['nombre', 'precio_cent', 'stock'];
$orden  = in_array($_GET['orden'] ?? '', COLUMNAS, true) ? $_GET['orden'] : 'nombre';
$dir    = strtolower((string) ($_GET['dir'] ?? 'asc')) === 'desc' ? 'DESC' : 'ASC';
$limite = filter_var(
    $_GET['limite'] ?? 50,
    FILTER_VALIDATE_INT,
    ['options' => ['min_range' => 1, 'max_range' => 100]]
) ?: 50;
$st = pdo()->prepare("SELECT nombre, precio_cent, stock FROM productos ORDER BY $orden $dir LIMIT ?");
$st->execute([$limite]);                                // el límite sí es un valor: ?
$productos = $st->fetchAll();
header('Content-Type: application/json; charset=utf-8');
echo json_encode($productos, JSON_UNESCAPED_UNICODE);
