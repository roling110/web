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

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'rechazar') {
        header('Content-Type: application/json');
        $id = intval($_POST['id'] ?? 0);
        $motivo = trim($_POST['motivo_rechazo'] ?? 'Sin motivo');
        try {
            $stmt = $db->prepare("UPDATE quotations SET estado = 'RECHAZADA', notas = CONCAT(COALESCE(notas,''), '\n[RECHAZADA] ', ?) WHERE id = ? AND estado IN ('ENVIADA','BORRADOR')");
            $stmt->execute([$motivo, $id]);
            if ($stmt->rowCount() > 0) {
                echo json_encode(['success' => true, 'message' => 'Cotización rechazada']);
            } else {
                echo json_encode(['success' => false, 'message' => 'No se pudo rechazar o ya no es válida']);
            }
        } catch (Exception $e) {
            echo json_encode(['success' => false, 'message' => 'Error: ' . $e->getMessage()]);
        }
        exit;
    }

    $id = $_POST['id'] ?? '';
    $numero = trim($_POST['numero'] ?? '');
    $customer_id = $_POST['customer_id'] ?? '';
    $vehicle_id = $_POST['vehicle_id'] ?: null;
    $notas = trim($_POST['notas'] ?? '');
    $descuento_global = floatval($_POST['descuento_global'] ?? 0);
    $tipo_descuento_global = $_POST['tipo_descuento_global'] ?? 'monto';
    $motivo_descuento_global = trim($_POST['motivo_descuento_global'] ?? '');
    $total_servicios = floatval($_POST['total_servicios'] ?? 0);
    $total_repuestos = floatval($_POST['total_repuestos'] ?? 0);
    $subtotal = floatval($_POST['subtotal'] ?? 0);
    $total = floatval($_POST['total'] ?? 0);
    $ahorro_cliente = floatval($_POST['ahorro_cliente'] ?? 0);
    $accion = $_POST['accion'] ?? 'borrador';

    if ($tipo_descuento_global === 'porcentaje' && $descuento_global > 0) {
        $descuento_global = $subtotal * ($descuento_global / 100);
    }

    $estado = 'BORRADOR';

    if (empty($customer_id) || empty($numero)) {
        $_SESSION['error'] = 'Cliente y número son obligatorios';
        header('Location: ' . (empty($id) ? 'form.php' : 'form.php?id=' . $id));
        exit;
    }

    try {
        $db->beginTransaction();

        $isNew = empty($id);

        if ($isNew) {
            $stmt = $db->prepare("SELECT COUNT(*) FROM quotations WHERE numero = ?");
            $stmt->execute([$numero]);
            if ($stmt->fetchColumn() > 0) {
                $numero = 'COT-' . str_pad((int)$db->query("SELECT COUNT(*) FROM quotations")->fetchColumn() + 1, 6, '0', STR_PAD_LEFT);
            }

            $stmt = $db->prepare("INSERT INTO quotations (numero, customer_id, vehicle_id, user_id, subtotal, descuento_global, tipo_descuento_global, motivo_descuento_global, total_servicios, total_repuestos, total, ahorro_cliente, estado, notas) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
            $stmt->execute([$numero, $customer_id, $vehicle_id, $user['id'], $subtotal, $descuento_global, $tipo_descuento_global, $motivo_descuento_global, $total_servicios, $total_repuestos, $total, $ahorro_cliente, $estado, $notas]);
            $q_id = $db->lastInsertId();
            $_SESSION['success'] = 'Cotización ' . $numero . ' creada correctamente';
        } else {
            $sql = "UPDATE quotations SET customer_id = ?, vehicle_id = ?, notas = ?, subtotal = ?, descuento_global = ?, tipo_descuento_global = ?, motivo_descuento_global = ?, total_servicios = ?, total_repuestos = ?, total = ?, ahorro_cliente = ?";
            $params = [$customer_id, $vehicle_id, $notas, $subtotal, $descuento_global, $tipo_descuento_global, $motivo_descuento_global, $total_servicios, $total_repuestos, $total, $ahorro_cliente];

            $sql .= " WHERE id = ?";
            $params[] = $id;

            $stmt = $db->prepare($sql);
            $stmt->execute($params);
            $q_id = $id;
            $_SESSION['success'] = 'Cotización actualizada correctamente';

            $stmt = $db->prepare("DELETE FROM quotation_details WHERE quotation_id = ?");
            $stmt->execute([$q_id]);
        }

        if (isset($_POST['services'])) {
            foreach ($_POST['services'] as $svc) {
                $svc_id = $svc['id'] ?? 0;
                $precio_mod = floatval($svc['precio'] ?? 0);
                $motivo_mod = trim($svc['motivo'] ?? '');
                if ($svc_id > 0 && $precio_mod > 0) {
                    $stmt = $db->prepare("SELECT codigo, nombre, precio FROM services_catalog WHERE id = ?");
                    $stmt->execute([$svc_id]);
                    $s = $stmt->fetch();
                    if ($s) {
                        $precio_base = $s['precio'];
                        $descripcion = '[' . $s['codigo'] . '] ' . $s['nombre'];
                        $stmt = $db->prepare("INSERT INTO quotation_details (quotation_id, tipo, item_id, descripcion, cantidad, precio_base, precio_modificado, subtotal, motivo_modificacion, modified_by) VALUES (?, 'SERVICIO', ?, ?, 1, ?, ?, ?, ?, ?)");
                        $stmt->execute([$q_id, $svc_id, $descripcion, $precio_base, $precio_mod, $precio_mod, $motivo_mod ?: null, $user['id']]);

                        if ($precio_mod != $precio_base && !empty($motivo_mod)) {
                            $stmt = $db->prepare("INSERT INTO price_change_history (quotation_id, user_id, tipo_item, item_id, descripcion, precio_anterior, precio_nuevo, motivo) VALUES (?, ?, 'SERVICIO', ?, ?, ?, ?, ?)");
                            $stmt->execute([$q_id, $user['id'], $svc_id, $descripcion, $precio_base, $precio_mod, $motivo_mod]);
                        }
                    }
                }
            }
        }

        if (isset($_POST['products'])) {
            foreach ($_POST['products'] as $prod) {
                $prod_id = $prod['id'] ?? '';
                $cantidad = intval($prod['cantidad'] ?? 1);
                $precio_mod = floatval($prod['precio'] ?? 0);
                $motivo_mod = trim($prod['motivo'] ?? '');
                $precio_base_val = floatval($prod['precio_base'] ?? 0);

                $descripcion = '';
                $item_id = null;

                if (!empty($prod_id)) {
                    $stmt = $db->prepare("SELECT id, nombre, codigo_interno, precio_venta FROM products WHERE id = ? AND activo = 1");
                    $stmt->execute([$prod_id]);
                    $p = $stmt->fetch();
                    if ($p) {
                        $item_id = $p['id'];
                        $descripcion = '[' . $p['codigo_interno'] . '] ' . $p['nombre'];
                        if ($precio_base_val == 0) $precio_base_val = $p['precio_venta'];
                    }
                }

                $stmt = $db->prepare("INSERT INTO quotation_details (quotation_id, tipo, item_id, descripcion, cantidad, precio_base, precio_modificado, subtotal, motivo_modificacion, modified_by) VALUES (?, 'REPUESTO', ?, ?, ?, ?, ?, ?, ?, ?)");
                $stmt->execute([$q_id, $item_id, $descripcion, $cantidad, $precio_base_val, $precio_mod, $cantidad * $precio_mod, $motivo_mod ?: null, $user['id']]);

                if ($precio_mod != $precio_base_val && !empty($motivo_mod) && $item_id) {
                    $stmt = $db->prepare("INSERT INTO price_change_history (quotation_id, user_id, tipo_item, item_id, descripcion, precio_anterior, precio_nuevo, motivo) VALUES (?, ?, 'REPUESTO', ?, ?, ?, ?, ?)");
                    $stmt->execute([$q_id, $user['id'], $item_id, $descripcion, $precio_base_val, $precio_mod, $motivo_mod]);
                }
            }
        }

        if (isset($_POST['manual'])) {
            foreach ($_POST['manual'] as $man) {
                $descripcion = trim($man['descripcion'] ?? '');
                $cantidad = intval($man['cantidad'] ?? 1);
                $precio = floatval($man['precio'] ?? 0);
                if (!empty($descripcion) && $precio > 0) {
                    $stmt = $db->prepare("INSERT INTO quotation_details (quotation_id, tipo, descripcion, cantidad, precio_base, subtotal) VALUES (?, 'MANUAL', ?, ?, ?, ?)");
                    $stmt->execute([$q_id, $descripcion, $cantidad, $precio, $cantidad * $precio]);
                }
            }
        }

        $db->commit();

        if ($accion === 'aprobar') {
            header('Location: approve.php?id=' . $q_id);
        } else {
            header('Location: view.php?id=' . $q_id);
        }
    } catch (Exception $e) {
        $db->rollBack();
        $_SESSION['error'] = 'Error al guardar: ' . $e->getMessage();
        header('Location: ' . (empty($id) ? 'form.php' : 'form.php?id=' . $id));
    }
    exit;
}

$_SESSION['error'] = 'Solicitud inválida';
header('Location: list.php');
exit;
