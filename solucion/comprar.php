<?php
require __DIR__ . '/seguridad.php';
// ❌ E6b: lectura y escritura separadas → "actualización perdida" con peticiones simultáneas
$id = (int) ($_POST['id'] ?? 0);
$st = pdo()->prepare('UPDATE productos SET stock = stock - 1 WHERE id = ? AND stock > 0');
$st->execute([$id]);
if ($st->rowCount() === 0) {
    http_response_code(409);
    exit('Sin existencias');
}   // nadie más compró la última
echo 'Comprado';
