<?php
require __DIR__ . '/lib.php';
// ❌ E1: inyección SQL por concatenación + contraseñas en MD5
$mensaje = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = $_POST['email'] ?? '';
    $clave = md5($_POST['clave'] ?? '');
    $sql = "SELECT * FROM usuarios WHERE email = '$email' AND hash = '$clave'";
    $usuario = pdo()->query($sql)->fetch();
    if ($usuario) {
        $_SESSION['usuario_id'] = $usuario['id'];
        $_SESSION['rol'] = $usuario['rol'];          // ❌ rol cacheado en sesión
        $mensaje = 'Bienvenido/a, ' . $usuario['email'];
    } else {
        $mensaje = 'El email ' . $email . ' no existe o la clave es incorrecta';  // ❌ XSS reflejado + enumeración
    }
}
?>
<!doctype html><meta charset="utf-8"><title>Login</title>
<h1>Acceso</h1>
<p><?= $mensaje ?></p>
<form method="post">
  <input name="email" placeholder="email"> <input name="clave" type="password" placeholder="clave">
  <button>Entrar</button>
</form>
