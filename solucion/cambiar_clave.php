<?php
require __DIR__ . '/seguridad.php';
$u = requiere_login();
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $actual = (string) ($_POST['actual'] ?? '');
    $nueva  = (string) ($_POST['nueva'] ?? '');

    $st = pdo()->prepare('SELECT hash FROM usuarios WHERE id = ?');
    $st->execute([$u['id']]);
    $hash = (string) $st->fetchColumn();

    // clave actual: MD5 heredado (32 hex) o moderno (password_verify)
    if (preg_match('/^[a-f0-9]{32}$/', $hash)) {
        $correcta = hash_equals($hash, md5($actual));
    } else {
        $correcta = password_verify($actual, $hash);
    }
    if (!$correcta) {
        // en E9: registrar_evento('warning', 'cambio_clave_fallido');
        http_response_code(403);
        exit('La clave actual no es correcta');
    }
    if (mb_strlen($nueva) < 12) {
        http_response_code(422);
        exit('La clave nueva debe tener al menos 12 caracteres');
    }

    pdo()->prepare('UPDATE usuarios SET hash = ? WHERE id = ?')
        ->execute([password_hash($nueva, PASSWORD_ARGON2ID), $u['id']]);
    session_regenerate_id(true);
    // en E9: registrar_evento('info', 'clave_cambiada');
    echo 'Clave cambiada';
}
