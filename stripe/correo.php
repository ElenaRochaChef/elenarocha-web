<?php
// Construye y envía el correo de reserva. Lo usan webhook.php (pagos de Stripe) y enviar.php (envíos a mano)
if (!defined('REMITENTE')) define('REMITENTE', 'info@elenarocha.es');
if (!defined('WEB')) define('WEB', 'https://elenarocha.es');

function mesas() {
  // Precio por plaza en céntimos => datos de la mesa. Si cambia una fecha o un precio, se cambia aquí también
return [
  6500  => ['id' => 'brunch', 'nombre' => 'Brunch de Autora', 'dia' => 'Domingo 10 de enero', 'hora' => '11:30 h'],
  15000 => ['id' => 'cena', 'nombre' => 'Cena Clandestina con Magia', 'dia' => 'Sábado 27 de febrero', 'hora' => '20:00 h'],
];
}

function correo_reserva($email, $nombre, $mesa, $plazas) {
$h = function ($x) { return htmlspecialchars($x, ENT_QUOTES, 'UTF-8'); };
  $link = WEB . '/gracias/?' . http_build_query(array_filter(['mesa' => $mesa['id'] ?? null, 'n' => $mesa ? $plazas : null]));
  $saludo = $nombre !== '' ? 'Hola, ' . $nombre : 'Hola';
  $titulo = $mesa ? $mesa['nombre'] : 'tu mesa';
  $cuando = $mesa ? $mesa['dia'] . ' · ' . $mesa['hora'] : '';
  $plz = $plazas . ($plazas === 1 ? ' plaza' : ' plazas');
  
  $asunto = 'Tu sitio en ' . ($mesa ? ($mesa['id'] === 'cena' ? 'la ' : 'el ') . $mesa['nombre'] : 'mi mesa');
  
  $txt = "$saludo\n\nYa tienes tu sitio en la mesa\n\n$titulo" . ($cuando ? "\n$cuando" : '') . "\n$plz\n\n"
    . "Lugar secreto: te desvelaré la ubicación unas horas antes\n\n"
    . "Para cuidar bien a cada persona que se siente a la mesa necesito saber si hay alergias o intolerancias. Te llevará un minuto:\n$link\n\n"
    . "Si ya lo rellenaste al reservar, no hace falta que hagas nada\n"
    . "\n¿Es un regalo? En el formulario de alergias marca «Es un regalo» y escribe su nombre: al momento tendrás su tarjeta regalo, en pantalla y en tu correo. Si no sabes sus alergias, con el QR de la tarjeta podrá contármelas\n\n"
    . "Cualquier cosa, responde a este correo\n\nEsta vez, déjate cuidar\n\nElena Rocha\nArtista Gastroescénica\n";
  
  $serif = "'Cormorant Garamond',Georgia,'Times New Roman',serif";
  $sans = "Arimo,'Helvetica Neue',Helvetica,Arial,sans-serif";
  $lab = "'Bricolage Grotesque',Arimo,'Helvetica Neue',Helvetica,Arial,sans-serif";
  $foto = $mesa ? WEB . '/img/mail/' . $mesa['id'] . '.jpg' : '';
  $fila = function ($k, $v, $last = false) use ($h, $lab, $serif) {
    return '<tr><td style="padding:16px 0;' . ($last ? '' : 'border-bottom:1px solid #e4dcc6;') . 'font-family:' . $lab . ';font-size:11px;letter-spacing:2px;text-transform:uppercase;color:#7a6a6f;width:110px;vertical-align:top" class="lb">' . $h($k) . '</td>'
      . '<td style="padding:14px 0;' . ($last ? '' : 'border-bottom:1px solid #e4dcc6;') . 'font-family:' . $serif . ';font-size:20px;line-height:1.3;color:#2a1a22">' . $v . '</td></tr>';
  };
  $html = '<!doctype html><html lang="es"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="color-scheme" content="light only"><meta name="supported-color-schemes" content="light">'
    . '<link href="https://fonts.googleapis.com/css2?family=Arimo&family=Bricolage+Grotesque:opsz,wght@12..96,400&family=Cormorant+Garamond:ital,wght@0,400;1,400&display=swap" rel="stylesheet">'
    . '<title>' . $h($asunto) . '</title>'
    . '<style>@media (max-width:620px){.px{padding-left:24px!important;padding-right:24px!important}.big{font-size:36px!important}.out{padding:0!important}.lb{width:76px!important}.card{padding:28px 22px 30px!important}}a{color:inherit}</style></head>'
    . '<body style="margin:0;padding:0;background:#efe9d8;-webkit-text-size-adjust:100%">'
    . '<div style="display:none;max-height:0;overflow:hidden;opacity:0">' . $h(($mesa ? $mesa['nombre'] . ' · ' . $cuando . ' · ' : '') . 'Cuéntame si hay alergias o intolerancias') . '</div>'
    . '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="background:#efe9d8"><tr><td class="out" align="center" style="padding:32px 12px 40px">'
    . '<table role="presentation" width="600" cellpadding="0" cellspacing="0" border="0" style="width:100%;max-width:600px;background:#fbf9f1">'
    // logo
    . '<tr><td align="center" style="padding:44px 24px 36px"><a href="' . WEB . '" style="text-decoration:none"><img src="' . WEB . '/img/mail/logo.png" width="196" alt="Elena Rocha · Artista Gastroescénica" style="display:block;width:196px;height:auto;border:0"></a></td></tr>'
    // foto
    . ($foto ? '<tr><td style="padding:0"><img src="' . $foto . '" width="600" alt="' . $h($titulo) . '" style="display:block;width:100%;max-width:600px;height:auto;border:0"></td></tr>' : '')
    // titular
    . '<tr><td class="px" align="center" style="padding:48px 56px 8px;font-family:' . $lab . ';font-size:11px;letter-spacing:3px;text-transform:uppercase;color:#eb4537">Reserva confirmada</td></tr>'
    . '<tr><td class="px big" align="center" style="padding:6px 56px 0;font-family:' . $serif . ';font-size:44px;line-height:1.08;color:#2a1a22">' . $h($saludo) . ',<br><em style="color:#eb4537">ya tienes tu sitio</em></td></tr>'
    . '<tr><td class="px" align="center" style="padding:22px 64px 40px;font-family:' . $sans . ';font-size:16px;line-height:1.7;color:#2a1a22">Gracias por sentarte a mi mesa. Desde hoy empiezo a prepararla pensando también en ti</td></tr>'
    // ficha
    . '<tr><td class="px" style="padding:0 56px"><table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="border-top:1px solid #2a1a22;border-bottom:1px solid #2a1a22">'
    .   ($mesa ? $fila('Mesa', $h($titulo)) . $fila('Cuándo', $h($cuando)) : '')
    .   $fila('Plazas', $h((string) $plazas))
    .   $fila('Dónde', 'Lugar secreto<br><span style="font-family:' . $sans . ';font-size:14px;color:#7a6a6f">Te desvelo la ubicación unas horas antes</span>', true)
    . '</table></td></tr>'
    // alergias
    . '<tr><td class="px" style="padding:48px 56px 0"><table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="background:#f2ecd9"><tr><td class="card" style="padding:34px 32px 36px">'
    .   '<div style="font-family:' . $lab . ';font-size:11px;letter-spacing:3px;text-transform:uppercase;color:#7a6a6f;padding-bottom:12px">Antes de sentarte</div>'
    .   '<div style="font-family:' . $serif . ';font-size:28px;line-height:1.15;color:#2a1a22;padding-bottom:14px">Para cuidarte bien, <em>cuéntame</em></div>'
    .   '<div style="font-family:' . $sans . ';font-size:15px;line-height:1.7;color:#2a1a22;padding-bottom:26px">Necesito saber si alguien que se siente a la mesa tiene alergias o intolerancias. Te llevará un minuto</div>'
    .   '<table role="presentation" cellpadding="0" cellspacing="0" border="0"><tr><td style="background:#2a1a22"><a href="' . $h($link) . '" style="display:inline-block;padding:16px 28px;font-family:' . $lab . ';font-size:13px;letter-spacing:2px;text-transform:uppercase;color:#fbf9f1;text-decoration:none">——&nbsp;&nbsp;Contarte alergias</a></td></tr></table>'
    .   '<div style="font-family:' . $sans . ';font-size:13px;line-height:1.7;color:#7a6a6f;padding-top:22px">Si ya lo rellenaste al reservar, no hace falta que hagas nada</div>'
    . '</td></tr></table></td></tr>'
    // regalo
    . '<tr><td class="px" style="padding:40px 56px 0"><table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="border-left:1px solid #2a1a22"><tr><td style="padding:4px 0 6px 22px">'
    .   '<div style="font-family:' . $lab . ';font-size:11px;letter-spacing:3px;text-transform:uppercase;color:#eb4537;padding-bottom:10px">¿Es un regalo?</div>'
    .   '<div style="font-family:' . $serif . ';font-size:24px;line-height:1.2;color:#2a1a22;padding-bottom:10px">Tu tarjeta regalo, <em>con su nombre</em></div>'
    .   '<div style="font-family:' . $sans . ';font-size:14px;line-height:1.7;color:#7a6a6f">En el formulario de alergias marca «Es un regalo» y escribe su nombre: al momento tendrás su tarjeta regalo, en pantalla y en tu correo. Si no sabes sus alergias, con el QR de la tarjeta podrá contármelas</div>'
    . '</td></tr></table></td></tr>'
    // cierre
    . '<tr><td class="px" align="center" style="padding:52px 56px 6px;font-family:' . $serif . ';font-style:italic;font-size:30px;line-height:1.2;color:#eb4537">Esta vez, déjate cuidar</td></tr>'
    . '<tr><td class="px" align="center" style="padding:6px 56px 52px;font-family:' . $sans . ';font-size:14px;line-height:1.7;color:#7a6a6f">Cualquier duda, responde a este correo y te contesto yo<br><span style="font-family:' . $serif . ';font-size:22px;color:#2a1a22">Elena</span></td></tr>'
    // pie
    . '<tr><td align="center" style="background:#1c1714;padding:30px 24px 32px">'
    .   '<div style="font-family:' . $serif . ';font-size:20px;line-height:1.1;color:#fbf9f1">Elena Rocha</div>'
    .   '<div style="font-family:' . $lab . ';font-size:10px;letter-spacing:3px;text-transform:uppercase;color:#b9aca5;padding:8px 0 16px">Extremadura · España / Portugal · Latinoamérica</div>'
    .   '<div style="font-family:' . $lab . ';font-size:11px;letter-spacing:2px;text-transform:uppercase"><a href="' . WEB . '" style="color:#fbf9f1;text-decoration:none">elenarocha.es</a>&nbsp;&nbsp;<span style="color:#7a6a6f">·</span>&nbsp;&nbsp;<a href="https://www.instagram.com/elenarocha_artistagastronomica/" style="color:#fbf9f1;text-decoration:none">Instagram</a></div>'
    . '</td></tr>'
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
  if (getenv('ER_DRYRUN')) { file_put_contents(getenv('ER_DRYRUN'), "To: $email\nSubject: $asunto\n$headers\n\n$txt\n=====\n$html"); return true; }
  return mail($email, mb_encode_mimeheader($asunto, 'UTF-8'), $msg, $headers, '-f' . REMITENTE);
}

// Correo con las tarjetas regalo adjuntas (y vistas dentro del correo)
function correo_tarjetas($email, $mesaId, $tarjetas) {
  $M = []; foreach (mesas() as $m) $M[$m['id']] = $m; $mesa = $M[$mesaId];
  $h = function ($x) { return htmlspecialchars($x, ENT_QUOTES, 'UTF-8'); };
  $lista = array_map(function ($t) { return $t['nombre']; }, $tarjetas);
  $quien = count($lista) > 1 ? implode(', ', array_slice($lista, 0, -1)) . ' y ' . end($lista) : $lista[0];
  $asunto = 'Tu tarjeta regalo para ' . $quien . ' · ' . $mesa['nombre'];
  $serif = "'Cormorant Garamond',Georgia,'Times New Roman',serif"; $sans = "Arimo,'Helvetica Neue',Helvetica,Arial,sans-serif";
  $lab = "'Bricolage Grotesque',Arimo,'Helvetica Neue',Helvetica,Arial,sans-serif";
  $imgs = ''; foreach ($tarjetas as $i => $t) $imgs .= '<tr><td style="padding:0 40px 24px"><img src="cid:tarjeta' . $i . '" width="520" alt="Tarjeta regalo para ' . $h($t['nombre']) . '" style="display:block;width:100%;max-width:520px;height:auto;margin:0 auto;border:0"></td></tr>';
  $html = '<!doctype html><html lang="es"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"></head><body style="margin:0;background:#efe9d8">'
    . '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="background:#efe9d8"><tr><td align="center" style="padding:32px 12px">'
    . '<table role="presentation" width="600" cellpadding="0" cellspacing="0" border="0" style="width:100%;max-width:600px;background:#fbf9f1">'
    . '<tr><td align="center" style="padding:40px 24px 28px"><img src="' . WEB . '/img/mail/logo.png" width="170" alt="Elena Rocha" style="display:block;width:170px;height:auto;border:0"></td></tr>'
    . '<tr><td align="center" style="padding:0 40px 6px;font-family:' . $lab . ';font-size:11px;letter-spacing:3px;text-transform:uppercase;color:#eb4537">Tarjeta regalo</td></tr>'
    . '<tr><td align="center" style="padding:6px 40px 14px;font-family:' . $serif . ';font-size:36px;line-height:1.1;color:#2a1a22">Aquí tienes tu regalo <em style="color:#eb4537">para ' . $h($quien) . '</em></td></tr>'
    . '<tr><td align="center" style="padding:0 48px 30px;font-family:' . $sans . ';font-size:15px;line-height:1.7;color:#2a1a22">Va adjunta para que la imprimas o la envíes por WhatsApp. Con el QR de la tarjeta podrá contarme sus alergias e intolerancias y dejarme su teléfono para avisarle de todo</td></tr>'
    . $imgs
    . '<tr><td align="center" style="padding:10px 48px 44px;font-family:' . $serif . ';font-style:italic;font-size:26px;color:#eb4537">Esta vez, déjate cuidar</td></tr>'
    . '</table></td></tr></table></body></html>';
  $txt = "Aquí tienes tu regalo para $quien\n\nVa adjunta la tarjeta para que la imprimas o la envíes por WhatsApp. Con el QR podrá contarme sus alergias e intolerancias y dejarme su teléfono para avisarle de todo\n\nEsta vez, déjate cuidar\nElena Rocha\n";
  $mix = 'm_' . bin2hex(random_bytes(8)); $rel = 'r_' . bin2hex(random_bytes(8)); $alt = 'a_' . bin2hex(random_bytes(8));
  $headers = implode("\r\n", ['From: ' . mb_encode_mimeheader('Elena Rocha', 'UTF-8') . ' <' . REMITENTE . '>', 'Reply-To: ' . REMITENTE, 'Bcc: ' . REMITENTE, 'MIME-Version: 1.0', 'Content-Type: multipart/related; boundary="' . $rel . '"']);
  $msg = "--$rel\r\nContent-Type: multipart/alternative; boundary=\"$alt\"\r\n\r\n"
    . "--$alt\r\nContent-Type: text/plain; charset=UTF-8\r\nContent-Transfer-Encoding: base64\r\n\r\n" . chunk_split(base64_encode($txt))
    . "--$alt\r\nContent-Type: text/html; charset=UTF-8\r\nContent-Transfer-Encoding: base64\r\n\r\n" . chunk_split(base64_encode($html)) . "--$alt--\r\n";
  foreach ($tarjetas as $i => $t) {
    $fn = 'Tarjeta regalo ' . preg_replace('/[^\p{L}\p{N} \-]/u', '', $t['nombre']) . '.jpg';
    $msg .= "--$rel\r\nContent-Type: image/jpeg; name=\"" . mb_encode_mimeheader($fn, 'UTF-8') . "\"\r\nContent-Transfer-Encoding: base64\r\nContent-ID: <tarjeta$i>\r\nContent-Disposition: inline; filename=\"" . mb_encode_mimeheader($fn, 'UTF-8') . "\"\r\n\r\n" . chunk_split(base64_encode($t['jpg']));
  }
  $msg .= "--$rel--\r\n";
  if (getenv('ER_DRYRUN')) { file_put_contents(getenv('ER_DRYRUN'), "To: $email\nSubject: $asunto\n$headers\n\n$msg"); return true; }
  return mail($email, mb_encode_mimeheader($asunto, 'UTF-8'), $msg, $headers, '-f' . REMITENTE);
}

// Aviso interno a Elena: quedan pocas plazas (o ninguna)
function aviso_pocas_plazas($mesa, $est, $vendidasAhora) {
  $q = (int) $est['quedan'];
  $asunto = $q <= 0 ? '¡Agotada! ' . $mesa['nombre'] : ($q === 1 ? 'Queda 1 plaza · ' . $mesa['nombre'] : 'Quedan ' . $q . ' plazas · ' . $mesa['nombre']);
  $txt = "Hola, Elena\n\nAcaba de entrar una reserva de $vendidasAhora " . ($vendidasAhora == 1 ? 'plaza' : 'plazas') . " para " . $mesa['nombre'] . " (" . $mesa['dia'] . ")\n\n"
    . ($q <= 0 ? "La mesa está COMPLETA: " . $est['vendidas'] . " de " . $est['total'] . " plazas ocupadas. La web ya muestra «Plazas agotadas»\n\nAcuérdate de desactivar el enlace de pago en Stripe (Enlaces de pago → esa mesa → Desactivar), para que nadie pueda pagar desde un enlace guardado\n"
              : ($q === 1 ? "Solo queda 1 plaza" : "Solo quedan $q plazas") . " (" . $est['vendidas'] . " de " . $est['total'] . " ocupadas)\n")
    . "\nPuedes verlo cuando quieras en " . WEB . "/stripe/plazas.php\n";
  $headers = implode("\r\n", ['From: ' . mb_encode_mimeheader('Web Elena Rocha', 'UTF-8') . ' <' . REMITENTE . '>', 'MIME-Version: 1.0', 'Content-Type: text/plain; charset=UTF-8', 'Content-Transfer-Encoding: base64']);
  if (getenv('ER_DRYRUN_AVISO')) { file_put_contents(getenv('ER_DRYRUN_AVISO'), "Subject: $asunto\n\n$txt"); return true; }
  return mail(REMITENTE, mb_encode_mimeheader($asunto, 'UTF-8'), chunk_split(base64_encode($txt)), $headers, '-f' . REMITENTE);
}
