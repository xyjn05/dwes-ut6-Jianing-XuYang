<?php
require __DIR__ . '/seguridad.php';
// ESPEJO E5b (1/2): listado de usuarios ordenable.
// ❌ La columna y el sentido del orden se concatenan sin lista blanca.
if (!isset($_SESSION['usuario_id'])) {
    http_response_code(401);
    exit('Inicia sesión');
}
if (($_SESSION['rol'] ?? '') !== 'admin') {
    http_response_code(403);
    exit('No autorizado');
}   // solo administradores

const COLUMNAS_USUARIOS = ['email', 'rol'];                 // lista blanca
$orden = in_array($_GET['orden'] ?? '', COLUMNAS_USUARIOS, true) ? $_GET['orden'] : 'email';
$dir   = strtolower((string) ($_GET['dir'] ?? 'asc')) === 'desc' ? 'DESC' : 'ASC';

header('Content-Type: application/json; charset=utf-8');
echo json_encode(pdo()->query("SELECT email, rol FROM usuarios ORDER BY $orden $dir")->fetchAll(), JSON_UNESCAPED_UNICODE);
