<?php
require_once '../../includes/auth.php';
requireLogin();
if (!hasPermission('quotations')) {
    $_SESSION['error'] = 'Sin permisos para realizar esta operación';
    header('Location: list.php');
    exit;
}

$db = getDB();
$user = getCurrentUser();
$id = intval($_GET['id'] ?? 0);

if ($id <= 0) {
    $_SESSION['error'] = 'ID de cotización inválido';
    header('Location: list.php');
    exit;
}

$stmt = $db->prepare("SELECT q.*, c.celular AS customer_celular FROM quotations q LEFT JOIN customers c ON q.customer_id = c.id WHERE q.id = ?");
$stmt->execute([$id]);
$q = $stmt->fetch();

if (!$q) {
    $_SESSION['error'] = 'Cotización no encontrada';
    header('Location: list.php');
    exit;
}

if ($q['estado'] === 'APROBADA') {
    $_SESSION['error'] = 'Esta cotización ya fue aprobada';
    header('Location: view.php?id=' . $id);
    exit;
}

$stmt = $db->prepare("SELECT * FROM quotation_details WHERE quotation_id = ? ORDER BY id");
$stmt->execute([$id]);
$detalles = $stmt->fetchAll();

if (empty($detalles)) {
    $_SESSION['error'] = 'La cotización no tiene detalles';
    header('Location: view.php?id=' . $id);
    exit;
}

try {
    $db->beginTransaction();

    $stmt = $db->prepare("UPDATE quotations SET estado = 'APROBADA' WHERE id = ?");
    $stmt->execute([$id]);

    $stmt = $db->query("SELECT COUNT(*) FROM work_orders");
    $count = (int)$stmt->fetchColumn();
    $wo_numero = 'OT-' . str_pad($count + 1, 6, '0', STR_PAD_LEFT);

    $stmt = $db->prepare("INSERT INTO work_orders (numero, quotation_id, customer_id, vehicle_id, user_id, fecha_ingreso, prioridad, estado, total_servicios, total_repuestos, subtotal, descuento, total, observaciones) VALUES (?, ?, ?, ?, ?, NOW(), 'Normal', 'PENDIENTE', ?, ?, ?, 0, ?, ?)");
    $stmt->execute([$wo_numero, $id, $q['customer_id'], $q['vehicle_id'], $user['id'], $q['total_servicios'], $q['total_repuestos'], $q['subtotal'], $q['total'], 'Generada desde Cotización ' . $q['numero']]);
    $wo_id = $db->lastInsertId();

    foreach ($detalles as $d) {
        $precio = $d['precio_modificado'] ?? $d['precio_base'];
        $stmt = $db->prepare("INSERT INTO work_order_details (work_order_id, tipo, descripcion, cantidad, precio_unitario, subtotal) VALUES (?, ?, ?, ?, ?, ?)");
        $stmt->execute([$wo_id, $d['tipo'], $d['descripcion'], $d['cantidad'], $precio, $d['subtotal']]);
    }

    $db->commit();

    $_SESSION['success'] = 'Cotización ' . $q['numero'] . ' aprobada. Orden de Trabajo ' . $wo_numero . ' generada.';
    header('Location: ../services/form.php?id=' . $wo_id);
} catch (Exception $e) {
    $db->rollBack();
    $_SESSION['error'] = 'Error al aprobar: ' . $e->getMessage();
    header('Location: view.php?id=' . $id);
}
exit;
