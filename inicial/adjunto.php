<?php
require __DIR__ . '/lib.php';
// ESPEJO E5b (2/2): descarga de adjuntos del aula.
// ❌ Travesía de directorios: ?f=../data/secreto.txt
readfile(__DIR__ . '/../adjuntos/' . ($_GET['f'] ?? ''));
