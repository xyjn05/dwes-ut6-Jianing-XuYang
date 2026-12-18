<?php
require __DIR__ . '/lib.php';
// PRÁCTICA «Securiza tu CRUD» · Devoluciones · cancelar (versión INICIAL, vulnerable A PROPÓSITO)
// ❌ modifica datos con un GET (basta un <img src="…"> en otra web: CSRF)
// ❌ id concatenado en el SQL (inyección SQL)
// ❌ no comprueba de quién es ni en qué estado está (se cancela una ya aprobada o la de otro)
if (!isset($_SESSION['usuario_id'])) { http_response_code(401); exit('Inicia sesión'); }
$id = $_GET['id'] ?? 0;
pdo()->exec("UPDATE devoluciones SET estado = 'cancelada' WHERE id = $id");
header('Location: devoluciones.php');
