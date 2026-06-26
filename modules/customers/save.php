<?php
require_once '../../includes/auth.php';
requireLogin();
if (!hasPermission('customers')) {
    header('Content-Type: application/json');
    echo json_encode(['success' => false, 'message' => 'Sin permisos']);
    exit;
}

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Método no permitido']);
    exit;
}

$db = getDB();
$id = $_POST['id'] ?? '';
$tipo_documento = $_POST['tipo_documento'] ?? 'DNI';
$numero_documento = trim($_POST['numero_documento'] ?? '');
$nombres = trim($_POST['nombres'] ?? '');
$apellidos = trim($_POST['apellidos'] ?? '');
$razon_social = trim($_POST['razon_social'] ?? '');
$direccion = trim($_POST['direccion'] ?? '');
$direccion_referencia = trim($_POST['direccion_referencia'] ?? '');
$celular = trim($_POST['celular'] ?? '');
$email = trim($_POST['email'] ?? '');
$distrito = trim($_POST['distrito'] ?? '');
$provincia = trim($_POST['provincia'] ?? '');
$departamento = trim($_POST['departamento'] ?? '');
$estado_sunat = trim($_POST['estado_sunat'] ?? '');

if (empty($numero_documento)) {
    echo json_encode(['success' => false, 'message' => 'El número de documento es obligatorio']);
    exit;
}

try {
    if (empty($id)) {
        $stmt = $db->prepare("INSERT INTO customers (tipo_documento, numero_documento, nombres, apellidos, razon_social, direccion, direccion_referencia, celular, email, distrito, provincia, departamento, estado_sunat) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
        $stmt->execute([$tipo_documento, $numero_documento, $nombres, $apellidos, $razon_social, $direccion, $direccion_referencia, $celular, $email, $distrito, $provincia, $departamento, $estado_sunat]);
        $_SESSION['success'] = 'Cliente registrado correctamente';
    } else {
        $stmt = $db->prepare("UPDATE customers SET tipo_documento = ?, numero_documento = ?, nombres = ?, apellidos = ?, razon_social = ?, direccion = ?, direccion_referencia = ?, celular = ?, email = ?, distrito = ?, provincia = ?, departamento = ?, estado_sunat = ? WHERE id = ? AND activo = 1");
        $stmt->execute([$tipo_documento, $numero_documento, $nombres, $apellidos, $razon_social, $direccion, $direccion_referencia, $celular, $email, $distrito, $provincia, $departamento, $estado_sunat, $id]);
        $_SESSION['success'] = 'Cliente actualizado correctamente';
    }

    echo json_encode(['success' => true, 'redirect' => 'list.php']);
} catch (PDOException $e) {
    if ($e->getCode() == 23000) {
        echo json_encode(['success' => false, 'message' => 'Ya existe un cliente con ese tipo y número de documento']);
    } else {
        echo json_encode(['success' => false, 'message' => 'Error al guardar: ' . $e->getMessage()]);
    }
}
