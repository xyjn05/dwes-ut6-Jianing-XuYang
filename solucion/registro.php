<?php
require __DIR__ . '/seguridad.php';
// ❌ E3/E7: sin validación en servidor, rol elegido por el cliente, MD5
const ROLES_PERMITIDOS = ['alumno', 'profesor'];   // lista blanca: lo que se acepta
$errores = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  csrf_verificar();
  $email = filter_var($_POST['email'] ?? '', FILTER_VALIDATE_EMAIL);   // el email o false
  $clave = (string) ($_POST['clave'] ?? '');
  $rol   = $_POST['rol'] ?? '';
  if ($email === false || strlen($email) > 255) $errores['email'] = 'Email no válido.';
  if (mb_strlen($clave) < 12)                   $errores['clave'] = 'La clave debe tener al menos 12 caracteres.';
  if (!in_array($rol, ROLES_PERMITIDOS, true))  $errores['rol']   = 'Rol no permitido.';
  if (!$errores) {
    try {
      pdo()->prepare('INSERT INTO usuarios (email, hash, rol) VALUES (?, ?, ?)')
        ->execute([$email, password_hash($clave, PASSWORD_ARGON2ID), $rol]);
      exit('Usuario creado');
    } catch (PDOException $ex) {
      if ($ex->getCode() !== '23000') throw $ex;     // 23000 = viola UNIQUE
      $errores['email'] = 'Ese email ya está registrado.';
    }
  }
  http_response_code(422);
}
?>
<!doctype html>
<meta charset="utf-8">
<title>Registro</title>
<?php foreach ($errores as $err): ?><p role="alert"><?= e($err) ?></p><?php endforeach; ?>
<form method="post"><?= csrf_campo() ?>
  <input name="email" type="email" required>
  <input name="clave" type="password" required minlength="8">
  <select name="rol">
    <option>alumno</option>
    <option>profesor</option>
  </select> <!-- "admin" se puede enviar con curl -->
  <button>Crear</button>
</form>