<?php
// Plazas que quedan en cada mesa con fecha. La web lo consulta para poner "Quedan X sitios" o "Plazas agotadas"
// AFORO: plazas totales de cada mesa. AJUSTES: para corregir a mano (devoluciones, reservas fuera de Stripe...):
//   un número negativo devuelve plazas, uno positivo las ocupa
$AFORO = ['cena' => 14, 'brunch' => 16];
$AJUSTES = ['cena' => 4, 'brunch' => 4]; // cena: 3 invitaciones + 1 venta por WhatsApp (26 dic) // brunch: 4 vendidas antes de activar el contador (21 dic)

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store, max-age=0');
$f = __DIR__ . '/_log/plazas.json';
$v = is_file($f) ? (json_decode((string) file_get_contents($f), true) ?: []) : [];
$out = [];
foreach ($AFORO as $k => $total) {
  $vend = max(0, (int) ($v[$k] ?? 0) + (int) ($AJUSTES[$k] ?? 0));
  $out[$k] = ['total' => $total, 'vendidas' => $vend, 'quedan' => max(0, $total - $vend)];
}
// Cuántas tarjetas regalo se han generado (solo totales, sin datos personales)
$tj = 0; $pers = 0;
foreach (glob(__DIR__ . '/_log/regalo-*.n') ?: [] as $g) { $tj += (int) @file_get_contents($g); $pers++; }
$out['tarjetas_regalo'] = ['tarjetas' => $tj, 'compradores' => $pers];
echo json_encode($out);
