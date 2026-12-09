<?php
// Laboratorio UT6 · versión INICIAL (contiene vulnerabilidades A PROPÓSITO).
// NO desplegar nunca este código en un servidor accesible.
declare(strict_types=1);
error_reporting(E_ALL);
ini_set('display_errors', '1');           // ❌ en producción: Off (UT6 4.3)

function pdo(): PDO {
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
session_start();                          // ❌ sin HttpOnly/SameSite/strict_mode (UT6 3.2)

function e(?string $texto): string {
    return htmlspecialchars($texto ?? '', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}