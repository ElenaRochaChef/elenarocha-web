<?php
// Stripe avisa aquí de cada pago (evento checkout.session.completed)
// y enviamos a quien ha pagado un correo con la información y el enlace al formulario de alergias.
// La clave del webhook NO está en el código: se genera en secret.php al publicar, desde los Secrets de GitHub.

const REMITENTE = 'info@elenarocha.es';
const WEB = 'https://elenarocha.es';

// Precio por plaza en céntimos => datos de la mesa. Si cambia una fecha o un precio, se cambia aquí también
$MESAS = [
  6500  => ['id' => 'brunch', 'nombre' => 'Brunch de Autora', 'dia' => 'Domingo 10 de enero', 'hora' => '11:30 h'],
  15000 => ['id' => 'cena', 'nombre' => 'Cena Clandestina con Magia', 'dia' => 'Sábado 27 de febrero', 'hora' => '20:00 h'],
];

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

$h = function ($x) { return htmlspecialchars($x, ENT_QUOTES, 'UTF-8'); };
$link = WEB . '/gracias/?' . http_build_query(array_filter(['mesa' => $mesa['id'] ?? null, 'n' => $mesa ? $plazas : null]));
$saludo = $nombre !== '' ? 'Hola, ' . $nombre : 'Hola';
$titulo = $mesa ? $mesa['nombre'] : 'tu mesa';
$cuando = $mesa ? $mesa['dia'] . ' · ' . $mesa['hora'] : '';
$plz = $plazas . ($plazas === 1 ? ' plaza' : ' plazas');

$asunto = 'Tu sitio en ' . ($mesa ? ($mesa['id'] === 'cena' ? 'la ' : 'el ') . $mesa['nombre'] : 'mi mesa');

$txt = "$saludo\n\nYa tienes tu sitio en la mesa\n\n$titulo" . ($cuando ? "\n$cuando" : '') . "\n$plz\n\n"
  . "Lugar secreto: te desvelaré la ubicación la víspera\n\n"
  . "Para cuidar bien a cada persona que se siente a la mesa necesito saber si hay alergias o intolerancias. Te llevará un minuto:\n$link\n\n"
  . "Si ya lo rellenaste al reservar, no hace falta que hagas nada\n"
  . "Si es un regalo y aún no sabes sus alergias, no pasa nada: unos días antes te lo pregunto\n\n"
  . "Cualquier cosa, responde a este correo\n\nEsta vez, déjate cuidar\n\nElena Rocha\nArtista Gastroescénica\n";

$serif = "'Cormorant Garamond',Georgia,'Times New Roman',serif";
$sans = "Arimo,Helvetica,Arial,sans-serif";
$html = '<!doctype html><html lang="es"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width"></head>'
  . '<body style="margin:0;background:#fbf9f1;color:#2a1a22">'
  . '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#fbf9f1"><tr><td align="center" style="padding:40px 20px">'
  . '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="max-width:560px">'
  . '<tr><td style="font-family:' . $serif . ';font-size:26px;line-height:1.05;padding-bottom:36px">Elena<br>Rocha</td></tr>'
  . '<tr><td style="font-family:' . $sans . ';font-size:16px;line-height:1.6;padding-bottom:8px">' . $h($saludo) . '</td></tr>'
  . '<tr><td style="font-family:' . $serif . ';font-size:34px;line-height:1.15;padding-bottom:28px">Ya tienes tu sitio <em style="color:#eb4537">en la mesa</em></td></tr>'
  . '<tr><td style="border-top:1px solid #2a1a22;border-bottom:1px solid #2a1a22;padding:20px 0">'
  .   '<div style="font-family:' . $serif . ';font-size:24px;line-height:1.2">' . $h($titulo) . '</div>'
  .   ($cuando ? '<div style="font-family:' . $sans . ';font-size:12px;letter-spacing:.14em;text-transform:uppercase;color:#eb4537;padding-top:8px">' . $h($cuando) . '</div>' : '')
  .   '<div style="font-family:' . $sans . ';font-size:15px;color:#7a6a6f;padding-top:8px">' . $h($plz) . ' · Lugar secreto, te desvelaré la ubicación la víspera</div>'
  . '</td></tr>'
  . '<tr><td style="font-family:' . $sans . ';font-size:16px;line-height:1.6;padding:28px 0 24px">Para cuidar bien a cada persona que se siente a la mesa necesito saber si hay alergias o intolerancias. Te llevará un minuto</td></tr>'
  . '<tr><td style="padding-bottom:28px"><a href="' . $h($link) . '" style="display:inline-block;background:#2a1a22;color:#fbf9f1;text-decoration:none;font-family:' . $sans . ';font-size:15px;padding:14px 24px">——&nbsp; Contarte alergias e intolerancias</a></td></tr>'
  . '<tr><td style="font-family:' . $sans . ';font-size:14px;line-height:1.6;color:#7a6a6f;padding-bottom:32px">Si ya lo rellenaste al reservar, no hace falta que hagas nada<br>Si es un regalo y aún no sabes sus alergias, no pasa nada: unos días antes te lo pregunto<br>Cualquier cosa, responde a este correo</td></tr>'
  . '<tr><td style="font-family:' . $serif . ';font-style:italic;font-size:24px;color:#eb4537;padding-bottom:28px">Esta vez, déjate cuidar</td></tr>'
  . '<tr><td style="font-family:' . $sans . ';font-size:12px;letter-spacing:.14em;text-transform:uppercase;color:#7a6a6f">Elena Rocha · Artista Gastroescénica<br><a href="' . WEB . '" style="color:#7a6a6f">elenarocha.es</a></td></tr>'
  . '</table></td></tr></table></body></html>';

$b = 'b_' . bin2hex(random_bytes(8));
$headers = implode("\r\n", [
  'From: ' . mb_encode_mimeheader('Elena Rocha', 'UTF-8') . ' <' . REMITENTE . '>',
  'Reply-To: ' . REMITENTE,
  'Bcc: ' . REMITENTE,
  'MIME-Version: 1.0',
  'Content-Type: multipart/alternative; boundary="' . $b . '"',
]);
$msg = "--$b\r\nContent-Type: text/plain; charset=UTF-8\r\nContent-Transfer-Encoding: base64\r\n\r\n" . chunk_split(base64_encode($txt))
  . "--$b\r\nContent-Type: text/html; charset=UTF-8\r\nContent-Transfer-Encoding: base64\r\n\r\n" . chunk_split(base64_encode($html)) . "--$b--\r\n";

if (getenv('ER_DRYRUN')) { file_put_contents(getenv('ER_DRYRUN'), "To: $email\nSubject: $asunto\n$headers\n\n$txt\n=====\n$html"); fin(200, 'dry'); }

$ok = mail($email, mb_encode_mimeheader($asunto, 'UTF-8'), $msg, $headers, '-f' . REMITENTE);
if (!$ok) fin(500, 'no enviado'); // Stripe lo reintentará
@file_put_contents($mark, date('c') . ' ' . $email . ' ' . ($mesa['id'] ?? '?') . ' x' . $plazas);
fin(200, 'ok');
