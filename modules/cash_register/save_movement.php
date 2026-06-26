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
$tipo = $_POST['tipo'] ?? '';
$descripcion = trim($_POST['descripcion'] ?? '');
$monto = floatval($_POST['monto'] ?? 0);
$forma_pago = $_POST['forma_pago'] ?? 'EFECTIVO';
$referencia_tipo = $_POST['referencia_tipo'] ?? '';
$referencia_id = $_POST['referencia_id'] ?? null;

if (empty($cash_register_id) || empty($tipo) || empty($descripcion) || $monto <= 0) {
    $_SESSION['error'] = 'Complete todos los campos obligatorios';
    header('Location: movimiento.php?caja_id=' . $cash_register_id . '&tipo=' . $tipo);
    exit;
}

$stmt = $db->prepare("SELECT id, estado FROM cash_register WHERE id = ? AND estado = 'ABIERTA'");
$stmt->execute([$cash_register_id]);
if (!$stmt->fetch()) {
    $_SESSION['error'] = 'La caja no está abierta';
    header('Location: index.php');
    exit;
}

try {
    $db->beginTransaction();

    $stmt = $db->prepare("INSERT INTO cash_movements (cash_register_id, tipo, descripcion, monto, forma_pago, referencia_tipo, referencia_id, user_id) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
    $stmt->execute([$cash_register_id, $tipo, $descripcion, $monto, $forma_pago, $referencia_tipo ?: null, $referencia_id ?: null, $user['id']]);

    if ($tipo == 'INGRESO') {
        $stmt = $db->prepare("UPDATE cash_register SET total_ingresos = total_ingresos + ? WHERE id = ?");
    } else {
        $stmt = $db->prepare("UPDATE cash_register SET total_egresos = total_egresos + ? WHERE id = ?");
    }
    $stmt->execute([$monto, $cash_register_id]);

    $db->commit();
    $_SESSION['success'] = 'Movimiento registrado correctamente';
} catch (Exception $e) {
    $db->rollBack();
    $_SESSION['error'] = 'Error al guardar el movimiento: ' . $e->getMessage();
}

header('Location: index.php');
exit;
