<?php
require __DIR__ . '/seguridad.php';
// ESPEJO E3b: alta de productos.
// ❌ Ninguna validación en el servidor: precio negativo, stock gigante, nombre vacío o de 5000 caracteres…
$errores = [];
$nombre = $precioTxt = $stockTxt = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verificar();
    // solo aceptamos texto (si llega un array, se trata como vacío)
    $campo = fn(string $k): string => is_string($_POST[$k] ?? null) ? $_POST[$k] : '';
    $nombre    = trim($campo('nombre'));
    $precioTxt = trim($campo('precio'));
    $stockTxt  = trim($campo('stock'));

    // nombre: de 1 a 60 caracteres
    if (mb_strlen($nombre) < 1 || mb_strlen($nombre) > 60) {
        $errores['nombre'] = 'El nombre debe tener entre 1 y 60 caracteres.';
    }

    // precio: formato permitido (hasta 4 enteros y 2 decimales, coma o punto), de 0,01 a 9999,99
    $precioCent = null;
    if (preg_match('/^(\d{1,4})(?:[.,](\d{1,2}))?$/', $precioTxt, $m)) {
        // céntimos sin pasar por float: parte entera × 100 + decimales
        $precioCent = (int) $m[1] * 100 + (int) str_pad($m[2] ?? '0', 2, '0');
        if ($precioCent < 1) { $precioCent = null; }
    }
    if ($precioCent === null) {
        $errores['precio'] = 'El precio debe estar entre 0,01 y 9999,99.';
    }

    // stock: entero de 0 a 999
    $stock = filter_var($stockTxt, FILTER_VALIDATE_INT, ['options' => ['min_range' => 0, 'max_range' => 999]]);
    if ($stock === false) {
        $errores['stock'] = 'El stock debe ser un entero entre 0 y 999.';
    }

    if (!$errores) {
        pdo()->prepare('INSERT INTO productos (nombre, precio_cent, stock) VALUES (?, ?, ?)')
             ->execute([$nombre, $precioCent, $stock]);
        exit('Producto creado');
    }
    http_response_code(422);
}
?>
<!doctype html><meta charset="utf-8"><title>Alta de producto</title>
<?php foreach ($errores as $err): ?><p role="alert"><?= e($err) ?></p><?php endforeach; ?>
<form method="post">
  <input name="nombre" required maxlength="60" value="<?= e($nombre) ?>"> <input name="precio" type="number" step="0.01" min="0.01" value="<?= e($precioTxt) ?>">
  <input name="stock" type="number" min="0" max="999" value="<?= e($stockTxt) ?>"> <button>Crear</button>
</form>
