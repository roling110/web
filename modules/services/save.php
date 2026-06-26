<?php
require_once '../../includes/auth.php';
requireLogin();
if (!hasPermission('services')) {
    $_SESSION['error'] = 'Sin permisos para realizar esta operación';
    header('Location: list.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    $_SESSION['error'] = 'Solicitud inválida';
    header('Location: list.php');
    exit;
}

$db = getDB();
$user = getCurrentUser();
$id = $_POST['id'] ?? '';
$numero = trim($_POST['numero'] ?? '');
$customer_id = $_POST['customer_id'] ?? '';
$vehicle_id = $_POST['vehicle_id'] ?? '';
$mecanico_id = $_POST['mecanico_id'] ?: null;
$ayudante_id = $_POST['ayudante_id'] ?: null;
$fecha_ingreso = $_POST['fecha_ingreso'] ?? date('Y-m-d H:i:s');
$fecha_estimada = $_POST['fecha_estimada'] ?: null;
$prioridad = $_POST['prioridad'] ?? 'Normal';
$observaciones = trim($_POST['observaciones'] ?? '');
$descuento = floatval($_POST['descuento'] ?? 0);
$total_servicios = floatval($_POST['total_servicios'] ?? 0);
$total_repuestos = floatval($_POST['total_repuestos'] ?? 0);
$subtotal = floatval($_POST['subtotal'] ?? 0);
$total = floatval($_POST['total'] ?? 0);
$accion = $_POST['accion'] ?? 'borrador';
$estado = ($accion === 'generar') ? 'PENDIENTE' : 'PENDIENTE';

if (empty($customer_id) || empty($vehicle_id) || empty($numero)) {
    $_SESSION['error'] = 'Cliente, vehículo y número son obligatorios';
    header('Location: ' . (empty($id) ? 'form.php' : 'form.php?id=' . $id));
    exit;
}

try {
    $db->beginTransaction();

    if (empty($id)) {
        $stmt = $db->prepare("SELECT COUNT(*) FROM work_orders WHERE numero = ?");
        $stmt->execute([$numero]);
        if ($stmt->fetchColumn() > 0) {
            $numero = 'OT-' . str_pad((int)$db->query("SELECT COUNT(*) FROM work_orders")->fetchColumn() + 1, 6, '0', STR_PAD_LEFT);
        }

        $stmt = $db->prepare("INSERT INTO work_orders (numero, customer_id, vehicle_id, user_id, mecanico_id, ayudante_id, fecha_ingreso, fecha_estimada, prioridad, estado, observaciones, total_servicios, total_repuestos, subtotal, descuento, total) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
        $stmt->execute([$numero, $customer_id, $vehicle_id, $user['id'], $mecanico_id, $ayudante_id, $fecha_ingreso, $fecha_estimada, $prioridad, $estado, $observaciones, $total_servicios, $total_repuestos, $subtotal, $descuento, $total]);
        $wo_id = $db->lastInsertId();
        $_SESSION['success'] = 'Orden de trabajo ' . $numero . ' creada correctamente';
    } else {
        $stmt = $db->prepare("UPDATE work_orders SET customer_id = ?, vehicle_id = ?, mecanico_id = ?, ayudante_id = ?, fecha_estimada = ?, prioridad = ?, observaciones = ?, total_servicios = ?, total_repuestos = ?, subtotal = ?, descuento = ?, total = ? WHERE id = ?");
        $stmt->execute([$customer_id, $vehicle_id, $mecanico_id, $ayudante_id, $fecha_estimada, $prioridad, $observaciones, $total_servicios, $total_repuestos, $subtotal, $descuento, $total, $id]);
        $wo_id = $id;

        $stmt = $db->prepare("DELETE FROM work_order_details WHERE work_order_id = ?");
        $stmt->execute([$wo_id]);
        $_SESSION['success'] = 'Orden de trabajo actualizada correctamente';
    }

    if (isset($_POST['services'])) {
        foreach ($_POST['services'] as $svc) {
            $svc_id = $svc['id'] ?? 0;
            $precio = floatval($svc['precio'] ?? 0);
            if ($svc_id > 0 && $precio > 0) {
                $stmt = $db->prepare("SELECT codigo, nombre FROM services_catalog WHERE id = ?");
                $stmt->execute([$svc_id]);
                $s = $stmt->fetch();
                if ($s) {
                    $descripcion = '[' . $s['codigo'] . '] ' . $s['nombre'];
                    $stmt = $db->prepare("INSERT INTO work_order_details (work_order_id, tipo, descripcion, cantidad, precio_unitario, subtotal) VALUES (?, 'SERVICIO', ?, 1, ?, ?)");
                    $stmt->execute([$wo_id, $descripcion, $precio, $precio]);
                }
            }
        }
    }

    if (isset($_POST['products'])) {
        foreach ($_POST['products'] as $prod) {
            $prod_id = $prod['id'] ?? '';
            $cantidad = intval($prod['cantidad'] ?? 1);
            $precio = floatval($prod['precio'] ?? 0);
            $descripcion = '';
            $item_id = null;

            if (!empty($prod_id)) {
                $stmt = $db->prepare("SELECT id, nombre, codigo_interno, precio_venta, stock FROM products WHERE id = ? AND activo = 1");
                $stmt->execute([$prod_id]);
                $p = $stmt->fetch();
                if ($p) {
                    $item_id = $p['id'];
                    $descripcion = '[' . $p['codigo_interno'] . '] ' . $p['nombre'];

                    $stock_anterior = $p['stock'];
                    $stock_nuevo = $stock_anterior - $cantidad;
                    $stmt = $db->prepare("UPDATE products SET stock = ? WHERE id = ?");
                    $stmt->execute([$stock_nuevo, $prod_id]);

                    $stmt = $db->prepare("INSERT INTO kardex (product_id, tipo, cantidad, precio_unitario, total, stock_anterior, stock_nuevo, referencia_tipo, referencia_id, observacion) VALUES (?, 'SALIDA', ?, ?, ?, ?, ?, 'WORK_ORDER', ?, ?)");
                    $stmt->execute([$prod_id, $cantidad, $precio, $cantidad * $precio, $stock_anterior, $stock_nuevo, $wo_id, 'Despacho por OT ' . $numero]);
                }
            }

            $stmt = $db->prepare("INSERT INTO work_order_details (work_order_id, tipo, descripcion, cantidad, precio_unitario, subtotal) VALUES (?, 'REPUESTO', ?, ?, ?, ?)");
            $stmt->execute([$wo_id, $descripcion, $cantidad, $precio, $cantidad * $precio]);
        }
    }

    if (isset($_POST['manual'])) {
        foreach ($_POST['manual'] as $man) {
            $descripcion = trim($man['descripcion'] ?? '');
            $cantidad = intval($man['cantidad'] ?? 1);
            $precio = floatval($man['precio'] ?? 0);
            if (!empty($descripcion) && $precio > 0) {
                $stmt = $db->prepare("INSERT INTO work_order_details (work_order_id, tipo, descripcion, cantidad, precio_unitario, subtotal) VALUES (?, 'MANUAL', ?, ?, ?, ?)");
                $stmt->execute([$wo_id, $descripcion, $cantidad, $precio, $cantidad * $precio]);
            }
        }
    }

    $db->commit();
    header('Location: view.php?id=' . $wo_id);
} catch (Exception $e) {
    $db->rollBack();
    $_SESSION['error'] = 'Error al guardar: ' . $e->getMessage();
    header('Location: ' . (empty($id) ? 'form.php' : 'form.php?id=' . $id));
}
exit;
