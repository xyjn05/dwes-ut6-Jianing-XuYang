<?php
require __DIR__ . '/lib.php';
// ESPEJO E5b (1/2): listado de usuarios ordenable.
// ❌ La columna y el sentido del orden se concatenan sin lista blanca.
$orden = $_GET['orden'] ?? 'email';
$dir = $_GET['dir'] ?? 'ASC';
header('Content-Type: application/json; charset=utf-8');
echo json_encode(pdo()->query("SELECT email, rol FROM usuarios ORDER BY $orden $dir")->fetchAll(), JSON_UNESCAPED_UNICODE);
