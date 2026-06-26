<?php
require_once '../../includes/auth.php';
requireLogin();
if (!hasPermission('cash_register')) {
    $_SESSION['error'] = 'Sin permisos';
    header('Location: index.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: index.php');
    exit;
}

$db = getDB();

$fecha = $_POST['fecha'] ?? date('Y-m-d');
$hora_apertura = $_POST['hora_apertura'] ?? date('H:i:s');
$monto_inicial = floatval($_POST['monto_inicial'] ?? 0);
$observaciones = trim($_POST['observaciones'] ?? '');
$user_id = intval($_POST['user_id'] ?? 0);

if ($monto_inicial < 0) {
    $_SESSION['error'] = 'El monto inicial no puede ser negativo';
    header('Location: agape.php');
    exit;
}

$stmt = $db->prepare("SELECT id FROM cash_register WHERE fecha = ? AND estado = 'ABIERTA'");
$stmt->execute([$fecha]);
if ($stmt->fetch()) {
    $_SESSION['error'] = 'Ya existe una caja abierta para hoy';
    header('Location: index.php');
    exit;
}

try {
    $stmt = $db->prepare("INSERT INTO cash_register (fecha, hora_apertura, monto_inicial, observaciones, user_id_apertura) VALUES (?, ?, ?, ?, ?)");
    $stmt->execute([$fecha, $hora_apertura, $monto_inicial, $observaciones ?: null, $user_id]);
    $_SESSION['success'] = 'Caja abierta correctamente';
} catch (Exception $e) {
    $_SESSION['error'] = 'Error al abrir caja: ' . $e->getMessage();
}

header('Location: index.php');
exit;
