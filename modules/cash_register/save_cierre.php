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
$user = getCurrentUser();

$cash_register_id = $_POST['cash_register_id'] ?? 0;
$saldo_final_teorico = floatval($_POST['saldo_final_teorico'] ?? 0);
$saldo_final_real = floatval($_POST['saldo_final_real'] ?? 0);

if (empty($cash_register_id)) {
    $_SESSION['error'] = 'ID de caja no válido';
    header('Location: index.php');
    exit;
}

$stmt = $db->prepare("SELECT id FROM cash_register WHERE id = ? AND estado = 'ABIERTA'");
$stmt->execute([$cash_register_id]);
if (!$stmt->fetch()) {
    $_SESSION['error'] = 'La caja no está abierta o no existe';
    header('Location: index.php');
    exit;
}

$diferencia = $saldo_final_real - $saldo_final_teorico;

try {
    $stmt = $db->prepare("UPDATE cash_register SET hora_cierre = NOW(), saldo_final_teorico = ?, saldo_final_real = ?, diferencia = ?, estado = 'CERRADA', user_id_cierre = ? WHERE id = ? AND estado = 'ABIERTA'");
    $stmt->execute([$saldo_final_teorico, $saldo_final_real, $diferencia, $user['id'], $cash_register_id]);

    $_SESSION['success'] = 'Caja cerrada correctamente. Diferencia: ' . number_format($diferencia, 2);
} catch (Exception $e) {
    $_SESSION['error'] = 'Error al cerrar caja: ' . $e->getMessage();
}

header('Location: index.php');
exit;
