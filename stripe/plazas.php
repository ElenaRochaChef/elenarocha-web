<?php
// Plazas que quedan en cada mesa con fecha. La web lo consulta para poner "Quedan X sitios" o "Plazas agotadas"
// El aforo y los ajustes a mano están en plazas-lib.php
require __DIR__ . '/plazas-lib.php';
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store, max-age=0');
header('Access-Control-Allow-Origin: *'); // la web de Sergio muestra también las plazas que quedan
$out = plazas_estado();
// Cuántas tarjetas regalo se han generado (solo totales, sin datos personales)
$tj = 0; $pers = 0;
foreach (glob(__DIR__ . '/_log/regalo-*.n') ?: [] as $g) { $tj += (int) @file_get_contents($g); $pers++; }
$out['tarjetas_regalo'] = ['tarjetas' => $tj, 'compradores' => $pers];
echo json_encode($out);
