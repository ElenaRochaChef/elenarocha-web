<?php
// Envío a mano del correo de reserva (para reservas hechas antes de activar el webhook)
// Solo funciona con el código correcto; aquí se guarda únicamente su huella, no el código
const HUELLA = '57724fdaf0686d7009dbe746905577b6e2fd8893bef52be286d2cd813f7e9c3e';
header('Content-Type: text/plain; charset=utf-8');
if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !hash_equals(HUELLA, hash('sha256', (string) ($_POST['codigo'] ?? '')))) { http_response_code(403); exit('no'); }
require __DIR__ . '/correo.php';
$M = []; foreach (mesas() as $m) $M[$m['id']] = $m;
$email = trim((string) ($_POST['email'] ?? ''));
$mesa = $M[$_POST['mesa'] ?? ''] ?? null;
$plazas = max(1, min(14, (int) ($_POST['plazas'] ?? 1)));
$nombre = trim(explode(' ', trim((string) ($_POST['nombre'] ?? '')))[0] ?? '');
if (!filter_var($email, FILTER_VALIDATE_EMAIL) || !$mesa) { http_response_code(400); exit('datos'); }
echo correo_reserva($email, $nombre, $mesa, $plazas) ? 'ok' : 'error';
