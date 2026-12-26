<?php
// Stripe avisa aquí de cada pago (evento checkout.session.completed)
// y enviamos a quien ha pagado un correo con la información y el enlace al formulario de alergias.
// La clave del webhook NO está en el código: se genera en secret.php al publicar, desde los Secrets de GitHub.

define('REMITENTE', 'info@elenarocha.es');
define('WEB', 'https://elenarocha.es');

require __DIR__ . '/correo.php';
$MESAS = mesas();

function fin($code, $msg = '') { http_response_code($code); echo $msg; exit; }

$secretFile = __DIR__ . '/secret.php';
$secret = is_file($secretFile) ? trim((string) include $secretFile) : '';
if ($secret === '') fin(503, 'sin configurar');

$body = file_get_contents('php://input');
$sig = $_SERVER['HTTP_STRIPE_SIGNATURE'] ?? '';

// Comprobar que el aviso viene de verdad de Stripe
$t = null; $v1 = [];
foreach (explode(',', $sig) as $part) {
  $kv = explode('=', trim($part), 2);
  if (count($kv) !== 2) continue;
  if ($kv[0] === 't') $t = $kv[1];
  if ($kv[0] === 'v1') $v1[] = $kv[1];
}
if (!$t || !$v1 || abs(time() - (int) $t) > 300) fin(400, 'firma');
$expected = hash_hmac('sha256', $t . '.' . $body, $secret);
$valid = false;
foreach ($v1 as $s) if (hash_equals($expected, $s)) $valid = true;
if (!$valid) fin(400, 'firma');

$ev = json_decode($body, true);
if (!is_array($ev) || ($ev['type'] ?? '') !== 'checkout.session.completed') fin(200, 'ignorado');
$s = $ev['data']['object'] ?? [];
if (($s['payment_status'] ?? '') !== 'paid') fin(200, 'sin pagar');

// No enviar dos veces el mismo correo si Stripe repite el aviso
$logDir = __DIR__ . '/_log';
if (!is_dir($logDir)) @mkdir($logDir, 0750);
$mark = $logDir . '/' . preg_replace('/[^A-Za-z0-9_]/', '', $ev['id'] ?? 'x') . '.ok';
if (is_file($mark)) fin(200, 'ya enviado');

$email = $s['customer_details']['email'] ?? ($s['customer_email'] ?? '');
if (!filter_var($email, FILTER_VALIDATE_EMAIL)) fin(200, 'sin email');
$nombre = trim(explode(' ', trim($s['customer_details']['name'] ?? ''))[0] ?? '');
$total = (int) ($s['amount_total'] ?? 0);

$mesa = null; $plazas = 1;
foreach ($MESAS as $precio => $m) {
  if ($total > 0 && $total % $precio === 0) { $mesa = $m; $plazas = intdiv($total, $precio); break; }
}

// Contar las plazas vendidas (una sola vez por pago), antes de enviar el correo
$cmark = $logDir . '/' . preg_replace('/[^A-Za-z0-9_]/', '', $ev['id'] ?? 'x') . '.count';
if ($mesa && !is_file($cmark)) {
  $fp = fopen($logDir . '/plazas.json', 'c+');
  if ($fp && flock($fp, LOCK_EX)) {
    $cur = json_decode(stream_get_contents($fp) ?: '{}', true) ?: [];
    $cur[$mesa['id']] = ($cur[$mesa['id']] ?? 0) + $plazas;
    ftruncate($fp, 0); rewind($fp); fwrite($fp, json_encode($cur)); fflush($fp); flock($fp, LOCK_UN);
    @file_put_contents($cmark, date('c') . ' ' . $mesa['id'] . ' +' . $plazas);
  }
  if ($fp) fclose($fp);
}

// Aviso a Elena cuando quedan 2 plazas o menos en esa mesa (una vez por pago)
if ($mesa && !is_file($mark)) {
  require_once __DIR__ . '/plazas-lib.php';
  $est = plazas_estado()[$mesa['id']] ?? null;
  if ($est && $est['quedan'] <= 2) aviso_pocas_plazas($mesa, $est, $plazas);
}
if (!correo_reserva($email, $nombre, $mesa, $plazas)) fin(500, 'no enviado'); // Stripe lo reintentará
@file_put_contents($mark, date('c') . ' ' . $email . ' ' . ($mesa['id'] ?? '?') . ' x' . $plazas);
fin(200, 'ok');
