<?php
// Tarjetas regalo: la página de gracias manda el email de quien pagó, la mesa y los nombres de quienes reciben el regalo.
// Solo se generan para emails con una reserva pagada en Stripe (registrada por webhook.php)
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
function sal($a, $code = 200) { http_response_code($code); echo json_encode($a); exit; }
if ($_SERVER['REQUEST_METHOD'] !== 'POST') sal(['ok' => false], 405);
$in = json_decode(file_get_contents('php://input'), true) ?: [];
$email = strtolower(trim((string) ($in['email'] ?? '')));
$mesaTxt = (string) ($in['mesa'] ?? '');
$mesa = stripos($mesaTxt, 'cena') !== false ? 'cena' : (stripos($mesaTxt, 'brunch') !== false ? 'brunch' : '');
$nombres = array_values(array_filter(array_map(function ($n) { return mb_substr(trim(preg_replace('/\s+/', ' ', (string) $n)), 0, 60); }, (array) ($in['nombres'] ?? [])), 'strlen'));
$nombres = array_slice($nombres, 0, 8);
if (!filter_var($email, FILTER_VALIDATE_EMAIL) || !$mesa || !$nombres) sal(['ok' => false, 'motivo' => 'datos'], 400);

// ¿Ha pagado esta persona esa mesa?
$logDir = __DIR__ . '/_log';
$pagado = false;
foreach (glob($logDir . '/*.ok') ?: [] as $f) {
  $l = strtolower((string) @file_get_contents($f));
  if (strpos($l, ' ' . $email . ' ') !== false && strpos($l, ' ' . $mesa . ' ') !== false) { $pagado = true; break; }
}
// Emails autorizados para pruebas (quitar después de probar)
if (in_array($email, ['sbqmagia@gmail.com'], true)) $pagado = true;
// Con el código de enviar.php (solo lo tiene quien mantiene la web) se pueden generar tarjetas de ventas fuera de Stripe
$conCodigo = false;
if (!empty($in['codigo'])) { $src = (string) @file_get_contents(__DIR__ . '/enviar.php'); if (preg_match("/HUELLA = '([0-9a-f]{64})'/", $src, $mm) && hash_equals($mm[1], hash('sha256', (string) $in['codigo']))) { $pagado = true; $conCodigo = true; } }
if (!$pagado) sal(['ok' => false, 'motivo' => 'sin_pago']);

// Límite: como mucho 16 tarjetas por email
$cnt = $logDir . '/regalo-' . md5($email) . '.n';
$hechas = (int) @file_get_contents($cnt);
if ($hechas + count($nombres) > 16) sal(['ok' => false, 'motivo' => 'limite']);
@file_put_contents($cnt, (string) ($hechas + count($nombres)));

require __DIR__ . '/tarjeta-lib.php';
require __DIR__ . '/correo.php';
$tarjetas = [];
foreach ($nombres as $n) { $jpg = tarjeta_jpg($mesa, $n); if ($jpg) $tarjetas[] = ['nombre' => $n, 'jpg' => $jpg]; }
if (!$tarjetas) sal(['ok' => false, 'motivo' => 'error'], 500);
$enviado = ($conCodigo && empty($in['enviar'])) ? false : correo_tarjetas($email, $mesa, $tarjetas);
sal(['ok' => true, 'enviado' => $enviado, 'tarjetas' => array_map(function ($t) { return ['nombre' => $t['nombre'], 'img' => 'data:image/jpeg;base64,' . base64_encode($t['jpg'])]; }, $tarjetas)]);
