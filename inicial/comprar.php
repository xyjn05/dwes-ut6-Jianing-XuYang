<?php
require __DIR__ . '/lib.php';
// ❌ E6b: lectura y escritura separadas → "actualización perdida" con peticiones simultáneas
$id = (int) ($_POST['id'] ?? 0);
$st = pdo()->prepare('SELECT stock FROM productos WHERE id = ?');
$st->execute([$id]);
$stock = (int) $st->fetchColumn();
$st->closeCursor();
if ($stock < 1) { http_response_code(409); exit('Sin existencias'); }
usleep(200000);   // simula trabajo: abre la ventana de carrera
pdo()->prepare('UPDATE productos SET stock = ? WHERE id = ?')->execute([$stock - 1, $id]);
echo 'Comprado';
