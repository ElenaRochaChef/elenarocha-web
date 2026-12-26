<?php
header('Content-Type: application/json');
echo json_encode(['php'=>PHP_VERSION,'gd'=>function_exists('gd_info')?gd_info():null,'ttf'=>function_exists('imagettftext'),'webp'=>function_exists('imagecreatefromwebp'),'mail'=>function_exists('mail')]);
