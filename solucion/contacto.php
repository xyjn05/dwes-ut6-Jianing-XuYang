<?php
require __DIR__ . '/seguridad.php';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        $usuario = config('SMTP_USUARIO');
        $clave   = config('SMTP_CLAVE');
        if (!str_contains($_POST['mensaje'] ?? '', ' ')) throw new RuntimeException('Fallo SMTP autenticando ' . $usuario . ':' . $clave);
        echo 'Mensaje enviado';
    } catch (RuntimeException $e) {
        // al log, el detalle SIN la clave
        registrar_evento('error', 'contacto_fallido', ['detalle' => 'Fallo SMTP autenticando ' . config('SMTP_USUARIO')]);
        http_response_code(500);
        echo 'No se ha podido enviar el mensaje. Inténtalo más tarde.';
    }
}
