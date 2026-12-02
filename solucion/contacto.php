<?php
require __DIR__ . '/lib.php';
// ESPEJO E9b: formulario de contacto que «envía» un correo.
// ❌ Credenciales en el código, errores con detalle visibles, sin cabeceras de seguridad y sin registro.
const SMTP_USUARIO = 'aula10@centro.es';
const SMTP_CLAVE = 'Sup3rS3creta!';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        if (!str_contains($_POST['mensaje'] ?? '', ' ')) throw new RuntimeException('Fallo SMTP autenticando ' . SMTP_USUARIO . ':' . SMTP_CLAVE);
        echo 'Mensaje enviado';
    } catch (RuntimeException $e) {
        echo 'Error: ' . $e->getMessage();
    }
}
