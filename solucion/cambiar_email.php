<?php
require __DIR__ . '/lib.php';
// ESPEJO E4b: cambiar el email de la cuenta.
// ❌ Sin token CSRF: una web ajena puede cambiar el email de la víctima (y luego pedir «recuperar clave»).
if (!isset($_SESSION['usuario_id'])) { http_response_code(401); exit('Inicia sesión'); }
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    pdo()->prepare('UPDATE usuarios SET email = ? WHERE id = ?')->execute([$_POST['email'], $_SESSION['usuario_id']]);
    echo 'Email cambiado';
}
?>
<!doctype html><meta charset="utf-8"><title>Cambiar email</title>
<form method="post"><input name="email" type="email"><button>Cambiar</button></form>
