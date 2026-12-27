<?php
// Lista de espera: guarda cada persona y envía a Elena la lista completa y actualizada de esa mesa
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
function sal($a, $c = 200) { http_response_code($c); echo json_encode($a); exit; }
if ($_SERVER['REQUEST_METHOD'] !== 'POST') sal(['ok' => false], 405);
$in = json_decode(file_get_contents('php://input'), true) ?: [];
if (!empty($in['botcheck'])) sal(['ok' => true]);
$limpia = function ($v, $max) { return mb_substr(trim(preg_replace('/\s+/', ' ', (string) $v)), 0, $max); };
$nombre = $limpia($in['nombre'] ?? '', 80); $email = strtolower($limpia($in['email'] ?? '', 120)); $tel = $limpia($in['tel'] ?? '', 30);
$mesaTxt = (string) ($in['mesa'] ?? ''); $mesa = stripos($mesaTxt, 'brunch') !== false ? 'brunch' : 'cena';
$n = max(1, min(8, (int) ($in['n'] ?? 1)));
if ($nombre === '' || !filter_var($email, FILTER_VALIDATE_EMAIL) || $tel === '') sal(['ok' => false, 'motivo' => 'datos'], 400);

$dir = __DIR__ . '/_log'; if (!is_dir($dir)) @mkdir($dir, 0750);
// Límite sencillo contra abusos: 5 envíos por IP y hora
$ipf = $dir . '/espera-ip-' . md5(($_SERVER['REMOTE_ADDR'] ?? '') . date('YmdH')) . '.n';
$k = (int) @file_get_contents($ipf); if ($k >= 5) sal(['ok' => false, 'motivo' => 'limite'], 429); @file_put_contents($ipf, (string) ($k + 1));

$f = $dir . '/espera-' . $mesa . '.json';
$fp = fopen($f, 'c+'); if (!$fp || !flock($fp, LOCK_EX)) sal(['ok' => false], 500);
$lista = json_decode(stream_get_contents($fp) ?: '[]', true) ?: [];
$ya = false;
foreach ($lista as &$p) if ($p['email'] === $email) { $p = ['nombre' => $nombre, 'email' => $email, 'tel' => $tel, 'n' => $n, 'fecha' => $p['fecha']]; $ya = true; }
unset($p);
if (!$ya) { if (count($lista) >= 300) sal(['ok' => false, 'motivo' => 'llena']); $lista[] = ['nombre' => $nombre, 'email' => $email, 'tel' => $tel, 'n' => $n, 'fecha' => date('d/m H:i')]; }
ftruncate($fp, 0); rewind($fp); fwrite($fp, json_encode($lista, JSON_UNESCAPED_UNICODE)); fflush($fp); flock($fp, LOCK_UN); fclose($fp);

// Correo a Elena con la lista completa
$mesaNombre = $mesa === 'cena' ? 'Cena Clandestina con Magia · Sábado 27 de febrero' : 'Brunch de Autora · Domingo 10 de enero';
$total = array_sum(array_map(function ($p) { return (int) $p['n']; }, $lista));
$asunto = 'LISTA DE ESPERA · ' . ($mesa === 'cena' ? 'Cena Clandestina' : 'Brunch') . ' · ' . count($lista) . (count($lista) === 1 ? ' persona' : ' personas') . ', ' . $total . ($total === 1 ? ' comensal' : ' comensales');
$txt = "LISTA DE ESPERA\n$mesaNombre\n\n" . ($ya ? "Ha actualizado sus datos: $nombre\n\n" : "Se acaba de apuntar: $nombre ($n " . ($n === 1 ? 'comensal' : 'comensales') . ")\n\n")
  . "Lista completa, por orden de llegada:\n\n";
foreach ($lista as $i => $p) $txt .= ($i + 1) . ". " . $p['nombre'] . " · " . $p['n'] . ($p['n'] == 1 ? ' comensal' : ' comensales') . "\n   " . $p['email'] . " · " . $p['tel'] . " · " . $p['fecha'] . "\n";
$txt .= "\nTotal: " . count($lista) . (count($lista) === 1 ? ' persona' : ' personas') . " y $total " . ($total === 1 ? 'comensal' : 'comensales') . " en espera\n";
$headers = implode("\r\n", ['From: ' . mb_encode_mimeheader('Web Elena Rocha', 'UTF-8') . ' <info@elenarocha.es>', 'Reply-To: ' . $email, 'MIME-Version: 1.0', 'Content-Type: text/plain; charset=UTF-8', 'Content-Transfer-Encoding: base64']);
if (getenv('ER_DRYRUN')) { file_put_contents(getenv('ER_DRYRUN'), "Subject: $asunto\n\n$txt"); sal(['ok' => true]); }
$ok = mail('info@elenarocha.es', mb_encode_mimeheader($asunto, 'UTF-8'), chunk_split(base64_encode($txt)), $headers, '-finfo@elenarocha.es');
sal(['ok' => true, 'mail' => $ok]);
