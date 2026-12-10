<?php
require __DIR__ . '/seguridad.php';
// ESPEJO E4b: cambiar el email de la cuenta.
// ❌ Sin token CSRF: una web ajena puede cambiar el email de la víctima (y luego pedir «recuperar clave»).
if (!isset($_SESSION['usuario_id'])) {
    http_response_code(401);
    exit('Inicia sesión');
}

$errores = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verificar();
    $email = filter_var($_POST['email'] ?? '', FILTER_VALIDATE_EMAIL);
    if ($email === false || strlen($email) > 255) {
        $errores['email'] = 'Email no válido.';
    } else {
        try {
            pdo()->prepare('UPDATE usuarios SET email = ? WHERE id = ?')
                ->execute([$email, $_SESSION['usuario_id']]);
            // en E9: registrar_evento('info', 'email_cambiado', ['usuario' => $_SESSION['usuario_id']]);
            exit('Email cambiado');
        } catch (PDOException $ex) {
            if ($ex->getCode() !== '23000') throw $ex;   // 23000 = email ya usado (UNIQUE)
            $errores['email'] = 'Ese email ya está en uso.';
        }
    }
    http_response_code(422);
}
?>

<!doctype html>
<meta charset="utf-8">
<title>Cambiar email</title>
<?php foreach ($errores as $err): ?><p role="alert"><?= e($err) ?></p><?php endforeach; ?>
<form method="post"><?= csrf_campo() ?><input name="email" type="email"><button>Cambiar</button></form>