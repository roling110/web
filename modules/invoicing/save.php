<?php
require_once '../../includes/auth.php';
requireLogin();
if (!hasPermission('invoicing')) {
    $_SESSION['error'] = 'Sin permisos para realizar esta operación';
    header('Location: list.php');
    exit;
}

$db = getDB();
$user = getCurrentUser();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $work_order_id = intval($_POST['work_order_id'] ?? 0);
    $tipo = $_POST['tipo'] ?? 'BOLETA';
    $subtotal = floatval($_POST['subtotal'] ?? 0);
    $igv = floatval($_POST['igv'] ?? 0);
    $total = floatval($_POST['total'] ?? 0);
    $forma_pago = $_POST['forma_pago'] ?? 'EFECTIVO';
    $monto_recibido = $_POST['monto_recibido'] !== '' ? floatval($_POST['monto_recibido']) : null;
    $vuelto = $monto_recibido !== null ? max(0, $monto_recibido - $total) : null;

    if (!$work_order_id) {
        $_SESSION['error'] = 'Debe seleccionar una orden de trabajo';
        header('Location: form.php');
        exit;
    }

    $stmt = $db->prepare("SELECT wo.*, c.tipo_documento, c.numero_documento, c.id AS customer_id
            FROM work_orders wo
            LEFT JOIN customers c ON wo.customer_id = c.id AND c.activo = 1
            WHERE wo.id = ? AND wo.estado IN ('FINALIZADO', 'ENTREGADO')");
    $stmt->execute([$work_order_id]);
    $work_order = $stmt->fetch();

    if (!$work_order) {
        $_SESSION['error'] = 'Orden de trabajo no encontrada o no está finalizada';
        header('Location: form.php');
        exit;
    }

    if ($tipo === 'FACTURA' && $work_order['tipo_documento'] !== 'RUC') {
        $_SESSION['error'] = 'Solo clientes con RUC pueden emitir FACTURA';
        header('Location: form.php?work_order_id=' . $work_order_id);
        exit;
    }

    $stmt = $db->prepare("SELECT * FROM work_order_details WHERE work_order_id = ? ORDER BY id");
    $stmt->execute([$work_order_id]);
    $detalles = $stmt->fetchAll();

    if (empty($detalles)) {
        $_SESSION['error'] = 'La orden de trabajo no tiene servicios registrados';
        header('Location: form.php?work_order_id=' . $work_order_id);
        exit;
    }

    try {
        $db->beginTransaction();

        $stmt = $db->prepare("SELECT MAX(correlativo) FROM invoices WHERE tipo = ? AND serie = ?");
        $serie = $tipo === 'FACTURA' ? 'F001' : 'B001';
        $stmt->execute([$tipo, $serie]);
        $max_corr = (int)$stmt->fetchColumn();
        $correlativo = $max_corr + 1;
        $numero = $serie . '-' . str_pad($correlativo, 8, '0', STR_PAD_LEFT);

        $stmt = $db->prepare("INSERT INTO invoices (numero, tipo, serie, correlativo, customer_id, work_order_id, user_id, subtotal, igv, total, forma_pago, monto_recibido, vuelto, estado_sunat) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'GENERADO')");
        $stmt->execute([$numero, $tipo, $serie, $correlativo, $work_order['customer_id'], $work_order_id, $user['id'], $subtotal, $igv, $total, $forma_pago, $monto_recibido, $vuelto]);
        $invoice_id = $db->lastInsertId();

        $stmtDet = $db->prepare("INSERT INTO invoice_details (invoice_id, descripcion, cantidad, precio_unitario, subtotal) VALUES (?, ?, ?, ?, ?)");
        foreach ($detalles as $d) {
            $stmtDet->execute([$invoice_id, $d['descripcion'], $d['cantidad'], $d['precio_unitario'], $d['subtotal']]);
        }

        $stmt = $db->prepare("UPDATE work_orders SET estado = 'ENTREGADO' WHERE id = ?");
        $stmt->execute([$work_order_id]);

        $stmt = $db->prepare("SELECT id FROM cash_register WHERE fecha = CURDATE() AND estado = 'ABIERTA'");
        $stmt->execute();
        $cash_reg = $stmt->fetch();

        if ($cash_reg && $forma_pago !== 'CREDITO') {
            $stmt = $db->prepare("INSERT INTO cash_movements (cash_register_id, tipo, descripcion, monto, forma_pago, referencia_tipo, referencia_id, user_id) VALUES (?, 'INGRESO', ?, ?, ?, 'FACTURA', ?, ?)");
            $stmt->execute([$cash_reg['id'], 'Pago de ' . $tipo . ' ' . $numero, $total, $forma_pago, $invoice_id, $user['id']]);

            $stmt = $db->prepare("UPDATE cash_register SET total_ingresos = total_ingresos + ?, saldo_final_teorico = saldo_final_teorico + ? WHERE id = ?");
            $stmt->execute([$total, $total, $cash_reg['id']]);
        }

        $db->commit();

        $_SESSION['success'] = $tipo . ' ' . $numero . ' generada correctamente';
        header('Location: sunat_send.php?id=' . $invoice_id);
    } catch (Exception $e) {
        $db->rollBack();
        $_SESSION['error'] = 'Error al guardar: ' . $e->getMessage();
        header('Location: form.php?work_order_id=' . $work_order_id);
    }
    exit;
}

$_SESSION['error'] = 'Solicitud inválida';
header('Location: list.php');
exit;
