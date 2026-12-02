<?php
require __DIR__ . '/lib.php';
// ❌ E5a: el criterio de orden se concatena sin lista blanca
$orden = $_GET['orden'] ?? 'nombre';
$dir   = $_GET['dir'] ?? 'ASC';
$productos = pdo()->query("SELECT nombre, precio_cent, stock FROM productos ORDER BY $orden $dir")->fetchAll();
header('Content-Type: application/json; charset=utf-8');
echo json_encode($productos, JSON_UNESCAPED_UNICODE);
