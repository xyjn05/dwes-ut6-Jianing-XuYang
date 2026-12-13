<?php
require __DIR__ . '/seguridad.php';
const MAX_INTENTOS = 5;
const BLOQUEO_SEG  = 300;   // 5 minutos
$mensaje = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verificar();
    $email = $_POST['email'] ?? '';
    $clave = $_POST['clave'] ?? '';
    $st = pdo()->prepare('SELECT * FROM usuarios WHERE email = ?'); // ? = hueco para un DATO
    $st->execute([$email]);                                          // el dato viaja aparte
    $usuario = $st->fetch();

    if ($usuario && $usuario['bloqueado_hasta'] !== null && strtotime($usuario['bloqueado_hasta']) > time()) {
        registrar_evento('warning', 'login_bloqueado', ['email' => $email]);
        http_response_code(429);
        exit('Demasiados intentos. Prueba de nuevo en unos minutos.');
    }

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
        pdo()->prepare('UPDATE usuarios SET intentos = 0, bloqueado_hasta = NULL WHERE id = ?')->execute([$usuario['id']]);
        session_regenerate_id(true);                      // evita la fijación de sesión
        $_SESSION['usuario_id'] = $usuario['id'];
        $mensaje = 'Bienvenido/a, ' . $usuario['email'];
    } else {
        if ($usuario) {
            $intentos = $usuario['intentos'] + 1;
            $bloqueo  = $intentos >= MAX_INTENTOS ? date('Y-m-d H:i:s', time() + BLOQUEO_SEG) : null;
            pdo()->prepare('UPDATE usuarios SET intentos = ?, bloqueado_hasta = ? WHERE id = ?')
                ->execute([$bloqueo ? 0 : $intentos, $bloqueo, $usuario['id']]);
        }
        registrar_evento('warning', 'login_fallido', ['email' => $email]);
        http_response_code(401);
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