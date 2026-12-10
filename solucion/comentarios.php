<?php
require __DIR__ . '/seguridad.php';
// ❌ E2/E4: XSS almacenado, sin validación y sin token CSRF
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_SESSION['usuario_id'])) {
  csrf_verificar();   // lo primero, antes de tocar nada
  $texto = trim((string) ($_POST['texto'] ?? ''));
  if ($texto !== '' && mb_strlen($texto) <= 500) {
    pdo()->prepare('INSERT INTO comentarios (usuario_id, texto) VALUES (?, ?)')
      ->execute([$_SESSION['usuario_id'], $texto]);
    header('Location: comentarios.php', true, 303);   // PRG: al recargar no se reenvía
    exit;
  }
}
$lista = pdo()->query('SELECT c.texto, u.email FROM comentarios c JOIN usuarios u ON u.id = c.usuario_id ORDER BY c.id DESC')->fetchAll();
?>
<!doctype html>
<meta charset="utf-8">
<title>Comentarios</title>
<h1>Comentarios</h1>
<form method="post"><?= csrf_campo() ?><textarea name="texto"></textarea><button>Publicar</button></form>
<?php foreach ($lista as $c): ?>
  <article><strong><?= e($c['email']) ?></strong>: <?= e($c['texto']) ?></article>
<?php endforeach; ?>