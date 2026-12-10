<?php
require __DIR__ . '/seguridad.php';
// ❌ E1: inyección SQL por concatenación + contraseñas en MD5
$mensaje = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verificar();
    $email = $_POST['email'] ?? '';
    $clave = $_POST['clave'] ?? '';
    $st = pdo()->prepare('SELECT * FROM usuarios WHERE email = ?'); // ? = hueco para un DATO
    $st->execute([$email]);                                          // el dato viaja aparte
    $usuario = $st->fetch();
    if ($usuario && md5($clave) !== $usuario['hash']) {              // de momento MD5; en E7 se cambia
        $usuario = false;
    }
    if ($usuario) {
        $_SESSION['usuario_id'] = $usuario['id'];
        $_SESSION['rol'] = $usuario['rol'];          // ❌ rol cacheado en sesión
        $mensaje = 'Bienvenido/a, ' . $usuario['email'];
    } else {
        $mensaje = 'Credenciales incorrectas';  // ❌ XSS reflejado + enumeración
    }
}
?>
<!doctype html>
<meta charset="utf-8">
<title>Login</title>
<h1>Acceso</h1>
<p><?= e($mensaje) ?></p>
<form method="post"><?= csrf_campo() ?>
    <input name="email" placeholder="email"> <input name="clave" type="password" placeholder="clave">
    <button>Entrar</button>
</form>