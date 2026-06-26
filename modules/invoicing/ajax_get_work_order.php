<?php
require_once '../../includes/auth.php';
requireLogin();

$db = getDB();
$wo_id = intval($_GET['id'] ?? 0);

header('Content-Type: application/json');

if (!$wo_id) {
    echo json_encode(['success' => false, 'message' => 'ID de orden no válido']);
    exit;
}

$stmt = $db->prepare("SELECT wo.*,
        COALESCE(c.razon_social, CONCAT(c.nombres, ' ', c.apellidos)) AS customer_name,
        c.tipo_documento, c.numero_documento, c.direccion AS customer_direccion, c.celular AS customer_celular, c.email AS customer_email,
        v.placa, v.marca, v.modelo, v.anio, v.color, v.tipo AS vehicle_tipo, v.kilometraje,
        m.nombre AS mecanico_nombre, m.apellidos AS mecanico_apellidos
        FROM work_orders wo
        LEFT JOIN customers c ON wo.customer_id = c.id AND c.activo = 1
        LEFT JOIN vehicles v ON wo.vehicle_id = v.id AND v.activo = 1
        LEFT JOIN users m ON wo.mecanico_id = m.id
        WHERE wo.id = ? AND wo.estado IN ('FINALIZADO', 'ENTREGADO')");
$stmt->execute([$wo_id]);
$data = $stmt->fetch();

if (!$data) {
    echo json_encode(['success' => false, 'message' => 'Orden de trabajo no encontrada o no finalizada']);
    exit;
}

$stmt = $db->prepare("SELECT * FROM work_order_details WHERE work_order_id = ? ORDER BY id");
$stmt->execute([$wo_id]);
$data['detalles'] = $stmt->fetchAll();

echo json_encode(['success' => true, 'data' => $data]);
