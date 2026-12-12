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

    $valida = false;
    if ($usuario) {
        if (preg_match('/^[a-f0-9]{32}$/', $usuario['hash'])) {      // hash antiguo en MD5
            $valida = hash_equals($usuario['hash'], md5($clave));
            if ($valida) {                                           // se vuelve a guardar en Argon2id
                pdo()->prepare('UPDATE usuarios SET hash = ? WHERE id = ?')
                    ->execute([password_hash($clave, PASSWORD_ARGON2ID), $usuario['id']]);
            }
        } else {
            $valida = password_verify($clave, $usuario['hash']);
            if ($valida && password_needs_rehash($usuario['hash'], PASSWORD_ARGON2ID)) {
                pdo()->prepare('UPDATE usuarios SET hash = ? WHERE id = ?')
                    ->execute([password_hash($clave, PASSWORD_ARGON2ID), $usuario['id']]);
            }
        }
    }

    if ($valida) {
        session_regenerate_id(true);                      // evita la fijación de sesión
        $_SESSION['usuario_id'] = $usuario['id'];
        $mensaje = 'Bienvenido/a, ' . $usuario['email'];
    } else {
        $mensaje = 'Credenciales incorrectas';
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