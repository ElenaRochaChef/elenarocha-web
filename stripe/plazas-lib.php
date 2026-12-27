<?php
// Aforo y plazas que quedan. AFORO: plazas totales de cada mesa. AJUSTES: correcciones a mano (devoluciones, reservas fuera de Stripe...):
//   un número negativo devuelve plazas, uno positivo las ocupa
function plazas_estado() {
  $AFORO = ['cena' => 14, 'brunch' => 16];
  $AJUSTES = ['cena' => 4, 'brunch' => 4]; // cena: 2 invitaciones (una se cayó el 27 dic) + 1 venta por WhatsApp (26 dic) + 1 plaza reservada para un comprador concreto (27 dic) // brunch: 4 vendidas antes de activar el contador (21 dic)
  $f = __DIR__ . '/_log/plazas.json';
  $v = is_file($f) ? (json_decode((string) file_get_contents($f), true) ?: []) : [];
  $out = [];
  foreach ($AFORO as $k => $total) {
    $vend = max(0, (int) ($v[$k] ?? 0) + (int) ($AJUSTES[$k] ?? 0));
    $out[$k] = ['total' => $total, 'vendidas' => $vend, 'quedan' => max(0, $total - $vend)];
  }
  return $out;
}
