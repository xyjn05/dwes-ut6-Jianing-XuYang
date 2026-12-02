<?php
/**
 * Demo de concurrencia (UT6 · E6b) que funciona igual en Windows, Linux y macOS:
 * lanza N peticiones POST A LA VEZ con curl_multi.
 *   php herramientas/carrera.php http://localhost/ut6/inicial/comprar.php 3 id=2
 */
$url = $argv[1] ?? 'http://localhost/ut6/inicial/comprar.php';
$n = (int) ($argv[2] ?? 3);
$datos = $argv[3] ?? 'id=2';
$mh = curl_multi_init();
$hs = [];
for ($i = 1; $i <= $n; $i++) {
    $h = curl_init($url);
    curl_setopt_array($h, [CURLOPT_POST => true, CURLOPT_POSTFIELDS => $datos, CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 10]);
    curl_multi_add_handle($mh, $h);
    $hs[$i] = $h;
}
do { curl_multi_exec($mh, $activas); curl_multi_select($mh); } while ($activas > 0);
foreach ($hs as $i => $h) {
    printf("Petición %d → HTTP %d · %s\n", $i, curl_getinfo($h, CURLINFO_RESPONSE_CODE), trim(strip_tags(curl_multi_getcontent($h))));
    curl_multi_remove_handle($mh, $h);
}
