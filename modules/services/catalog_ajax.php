<?php
require_once '../../includes/auth.php';
requireLogin();
if (!hasPermission('services')) {
    header('Content-Type: application/json');
    echo json_encode(['success' => false, 'message' => 'Sin permisos']);
    exit;
}

header('Content-Type: application/json');
$db = getDB();
$action = $_GET['action'] ?? '';

try {
    if ($action === 'get') {
        $id = intval($_GET['id'] ?? 0);
        $stmt = $db->prepare("SELECT * FROM services_catalog WHERE id = ? AND activo = 1");
        $stmt->execute([$id]);
        $service = $stmt->fetch();
        if ($service) {
            echo json_encode(['success' => true, 'service' => $service]);
        } else {
            echo json_encode(['success' => false, 'message' => 'Servicio no encontrado']);
        }
        exit;
    }

    if ($action === 'save') {
        $id = $_POST['id'] ?? '';
        $codigo = strtoupper(trim($_POST['codigo'] ?? ''));
        $nombre = trim($_POST['nombre'] ?? '');
        $categoria = $_POST['categoria'] ?? 'General';
        $descripcion = trim($_POST['descripcion'] ?? '');
        $precio = floatval($_POST['precio'] ?? 0);

        if (empty($codigo) || empty($nombre) || $precio <= 0) {
            echo json_encode(['success' => false, 'message' => 'Código, nombre y precio son obligatorios']);
            exit;
        }

        if (empty($id)) {
            $stmt = $db->prepare("SELECT COUNT(*) FROM services_catalog WHERE codigo = ?");
            $stmt->execute([$codigo]);
            if ($stmt->fetchColumn() > 0) {
                echo json_encode(['success' => false, 'message' => 'Ya existe un servicio con ese código']);
                exit;
            }
            $stmt = $db->prepare("INSERT INTO services_catalog (codigo, nombre, descripcion, categoria, precio) VALUES (?, ?, ?, ?, ?)");
            $stmt->execute([$codigo, $nombre, $descripcion, $categoria, $precio]);
            echo json_encode(['success' => true, 'message' => 'Servicio creado correctamente']);
        } else {
            $stmt = $db->prepare("SELECT COUNT(*) FROM services_catalog WHERE codigo = ? AND id != ?");
            $stmt->execute([$codigo, $id]);
            if ($stmt->fetchColumn() > 0) {
                echo json_encode(['success' => false, 'message' => 'Ya existe otro servicio con ese código']);
                exit;
            }
            $stmt = $db->prepare("UPDATE services_catalog SET codigo = ?, nombre = ?, descripcion = ?, categoria = ?, precio = ? WHERE id = ? AND activo = 1");
            $stmt->execute([$codigo, $nombre, $descripcion, $categoria, $precio, $id]);
            echo json_encode(['success' => true, 'message' => 'Servicio actualizado correctamente']);
        }
        exit;
    }

    if ($action === 'delete') {
        $id = intval($_POST['id'] ?? 0);
        $stmt = $db->prepare("UPDATE services_catalog SET activo = 0 WHERE id = ?");
        $stmt->execute([$id]);
        echo json_encode(['success' => true, 'message' => 'Servicio eliminado correctamente']);
        exit;
    }

    echo json_encode(['success' => false, 'message' => 'Acción no válida']);
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => 'Error: ' . $e->getMessage()]);
}
