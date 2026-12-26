<?php
// Genera la tarjeta regalo (JPEG) con el nombre de quien recibe el regalo, sobre las plantillas de tarjeta/
function tarjeta_jpg($mesa, $nombre) {
  $cfg = [
    'cena'   => ['base' => 671, 'size' => 64],
    'brunch' => ['base' => 734, 'size' => 72],
  ];
  if (!isset($cfg[$mesa])) return null;
  $c = $cfg[$mesa];
  $im = imagecreatefromjpeg(__DIR__ . '/tarjeta/' . $mesa . '.jpg');
  if (!$im) return null;
  $font = __DIR__ . '/tarjeta/nombre.ttf';
  $ink = imagecolorallocate($im, 36, 42, 9);
  $nombre = trim(preg_replace('/\s+/', ' ', $nombre));
  $chars = preg_split('//u', $nombre, -1, PREG_SPLIT_NO_EMPTY);
  $size = $c['size']; $track = 2.4; $maxw = 960;
  $measure = function ($size) use ($chars, $font, $track) {
    $w = 0; foreach ($chars as $ch) { $b = imagettfbbox($size, 0, $font, $ch); $w += ($b[2] - $b[0]) + $track; }
    return $w - $track;
  };
  // los espacios no tienen caja; usar el avance real midiendo pares
  $adv = function ($size, $ch) use ($font) {
    $b1 = imagettfbbox($size, 0, $font, 'H' . $ch . 'H'); $b0 = imagettfbbox($size, 0, $font, 'HH');
    return ($b1[2] - $b1[0]) - ($b0[2] - $b0[0]);
  };
  $width = function ($size) use ($chars, $adv, $track) { $w = 0; foreach ($chars as $ch) $w += $adv($size, $ch) + $track; return $w - $track; };
  while ($width($size) > $maxw && $size > 30) $size -= 1;
  $x = (imagesx($im) - $width($size)) / 2;
  foreach ($chars as $ch) { imagettftext($im, $size, 0, (int) round($x), $c['base'], $ink, $font, $ch); $x += $adv($size, $ch) + $track; }
  ob_start(); imagejpeg($im, null, 90); imagedestroy($im);
  return ob_get_clean();
}
