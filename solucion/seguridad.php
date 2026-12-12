<?php
// Laboratorio UT6 · versión INICIAL (contiene vulnerabilidades A PROPÓSITO).
// NO desplegar nunca este código en un servidor accesible.
declare(strict_types=1);
error_reporting(E_ALL);
ini_set('display_errors', '1');           // ❌ en producción: Off (UT6 4.3)

function pdo(): PDO
{
    static $pdo = null;
    if ($pdo === null) {
        // ❌ credenciales "a fuego" en el código y usuario root sin contraseña (UT6 4.4, ejercicio E9)
        $pdo = new PDO('mysql:host=localhost;dbname=ut6_seguridad;charset=utf8mb4', 'root', '');
        $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
        $pdo->setAttribute(PDO::ATTR_EMULATE_PREPARES, false);
    }
    return $pdo;
}

function iniciar_sesion(): void
{
    if (session_status() === PHP_SESSION_ACTIVE) return;
    session_start([
        'cookie_httponly' => true,                                   // JavaScript no puede leerla
        'cookie_secure'   => ($_SERVER['HTTPS'] ?? '') === 'on',     // solo por HTTPS cuando lo haya
        'cookie_samesite' => 'Lax',                                  // no viaja en POST desde otra web
        'use_strict_mode' => true,
    ]);
}

iniciar_sesion();

function e(?string $texto): string
{
    return htmlspecialchars($texto ?? '', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function csrf_token(): string
{                 // genera el token una vez por sesión
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}

function csrf_campo(): string
{                 // el campo oculto para el formulario
    return '<input type="hidden" name="_token" value="' . e(csrf_token()) . '">';
}

function csrf_verificar(): void
{               // el «portero»: si no coincide, 419 y fin
    $enviado = $_POST['_token'] ?? '';
    if (!is_string($enviado) || !hash_equals(csrf_token(), $enviado)) {
        http_response_code(419);
        exit('La página ha caducado (token CSRF no válido). Recarga e inténtalo de nuevo.');
    }
}

function usuario_actual(): ?array
{
    $id = $_SESSION['usuario_id'] ?? null;
    if ($id === null) return null;
    $st = pdo()->prepare('SELECT id, email, rol FROM usuarios WHERE id = ?');
    $st->execute([$id]);
    return $st->fetch() ?: null;
}

function requiere_login(): array
{
    $u = usuario_actual();
    if ($u === null) {
        http_response_code(401);
        exit('Inicia sesión');
    }
    return $u;
}
