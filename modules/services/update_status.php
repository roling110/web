<?php
require_once '../../includes/auth.php';
requireLogin();

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Método no permitido']);
    exit;
}

$db = getDB();
$action = $_POST['action'] ?? 'update_work_order';

try {
    if ($action === 'update_detalle_progreso') {
        $detalle_id = intval($_POST['detalle_id'] ?? 0);
        $progreso = intval($_POST['progreso'] ?? 0);
        $work_order_id = intval($_POST['work_order_id'] ?? 0);

        if (!$detalle_id || !$work_order_id) {
            echo json_encode(['success' => false, 'message' => 'Datos incompletos']);
            exit;
        }

        $stmt = $db->prepare("UPDATE work_order_details SET progreso = ?, completado = IF(? >= 100, 1, 0) WHERE id = ? AND work_order_id = ?");
        $stmt->execute([$progreso, $progreso, $detalle_id, $work_order_id]);

        $stmt = $db->prepare("SELECT AVG(progreso) as promedio FROM work_order_details WHERE work_order_id = ?");
        $stmt->execute([$work_order_id]);
        $promedio = intval($stmt->fetch()['promedio']);

        $stmt = $db->prepare("UPDATE work_orders SET progreso = ? WHERE id = ?");
        $stmt->execute([$promedio, $work_order_id]);

        echo json_encode(['success' => true, 'message' => 'Progreso actualizado']);
        exit;
    }

    $id = intval($_POST['id'] ?? 0);
    $estado = $_POST['estado'] ?? '';
    $progreso = intval($_POST['progreso'] ?? 0);
    $observaciones = trim($_POST['observaciones'] ?? '');

    if (!$id || !$estado) {
        echo json_encode(['success' => false, 'message' => 'Datos incompletos']);
        exit;
    }

    $estados_validos = ['PENDIENTE', 'EN_PROCESO', 'FINALIZADO', 'ENTREGADO'];
    if (!in_array($estado, $estados_validos)) {
        echo json_encode(['success' => false, 'message' => 'Estado inválido']);
        exit;
    }

    $sql = "UPDATE work_orders SET estado = ?, progreso = ?";
    $params = [$estado, $progreso];

    if (!empty($observaciones)) {
        $sql .= ", observaciones = CONCAT(IFNULL(observaciones, ''), '\n[', NOW(), '] ', ?)";
        $params[] = $observaciones;
    }

    $sql .= " WHERE id = ?";
    $params[] = $id;

    $stmt = $db->prepare($sql);
    $stmt->execute($params);

    if ($estado === 'FINALIZADO' || $estado === 'ENTREGADO') {
        $stmt = $db->prepare("UPDATE work_order_details SET completado = 1, progreso = 100 WHERE work_order_id = ?");
        $stmt->execute([$id]);
    }

    echo json_encode(['success' => true, 'message' => 'Estado actualizado a ' . $estado]);
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => 'Error: ' . $e->getMessage()]);
}
