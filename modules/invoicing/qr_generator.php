<?php
require_once '../../includes/auth.php';
requireLogin();

$text = $_GET['text'] ?? 'FACROLING';
$size = intval($_GET['size'] ?? 150);

header('Content-Type: image/svg+xml');
?>
<svg xmlns="http://www.w3.org/2000/svg" width="<?= $size ?>" height="<?= $size ?>" viewBox="0 0 <?= $size ?> <?= $size ?>">
  <rect width="<?= $size ?>" height="<?= $size ?>" fill="white" stroke="#333" stroke-width="2"/>
  <text x="50%" y="45%" text-anchor="middle" dominant-baseline="middle" font-size="12" fill="#666">QR</text>
  <text x="50%" y="55%" text-anchor="middle" dominant-baseline="middle" font-size="8" fill="#999">SUNAT</text>
</svg>
