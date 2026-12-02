<?php
require __DIR__ . '/lib.php';
// ❌ E3/E7: sin validación en servidor, rol elegido por el cliente, MD5
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $st = pdo()->prepare('INSERT INTO usuarios (email, hash, rol) VALUES (?, ?, ?)');
    $st->execute([$_POST['email'], md5($_POST['clave']), $_POST['rol']]);
    echo 'Usuario creado';
}
?>
<!doctype html><meta charset="utf-8"><title>Registro</title>
<form method="post">
  <input name="email" type="email" required>
  <input name="clave" type="password" required minlength="8">
  <select name="rol"><option>alumno</option><option>profesor</option></select>  <!-- "admin" se puede enviar con curl -->
  <button>Crear</button>
</form>
