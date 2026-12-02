<?php
require __DIR__ . '/lib.php';
// ❌ E5b: travesía de directorios (?f=../data/secreto.txt) y sin control de acceso
$f = $_GET['f'] ?? '';
readfile(__DIR__ . '/../facturas/' . $f);
