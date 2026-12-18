<?php
require __DIR__ . '/seguridad.php';
$u = requiere_login();
if ($_SERVER['REQUEST_METHOD'] !== 'POST') { http_response_code(405); header('Allow: POST'); exit('Método no permitido'); }
csrf_verificar();
$id = filter_var($_POST['id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
if ($id === false) { http_response_code(404); exit('No encontrada'); }

$st = pdo()->prepare('SELECT usuario_id FROM devoluciones WHERE id = ?');
$st->execute([$id]);
$propietario = $st->fetchColumn();
if ($propietario === false || (int) $propietario !== (int) $u['id']) {          // solo cancela quien la pidió
    registrar_evento('warning', 'acceso_denegado', ['recurso' => 'devolucion_cancelar', 'id' => $id]);
    http_response_code(404); exit('No encontrada');
}
$st = pdo()->prepare("UPDATE devoluciones SET estado = 'cancelada' WHERE id = ? AND usuario_id = ? AND estado = 'pendiente'");
$st->execute([$id, $u['id']]);
if ($st->rowCount() !== 1) { http_response_code(409); exit('Ya no está pendiente'); }
registrar_evento('info', 'devolucion_cancelada', ['id' => $id]);
header('Location: devoluciones.php', true, 303);
