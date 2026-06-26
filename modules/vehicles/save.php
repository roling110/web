<?php
require_once '../../includes/auth.php';
requireLogin();
if (!hasPermission('vehicles')) {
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
$id = $_POST['id'] ?? '';
$customer_id = $_POST['customer_id'] ?? '';
$placa = strtoupper(trim($_POST['placa'] ?? ''));
$marca = trim($_POST['marca'] ?? '');
$modelo = trim($_POST['modelo'] ?? '');
$anio = trim($_POST['anio'] ?? '');
$color = trim($_POST['color'] ?? '');
$tipo = $_POST['tipo'] ?? 'Moto';
$cilindrada = trim($_POST['cilindrada'] ?? '');
$num_motor = strtoupper(trim($_POST['num_motor'] ?? ''));
$num_chasis = strtoupper(trim($_POST['num_chasis'] ?? ''));
$kilometraje = trim($_POST['kilometraje'] ?? '');

if (empty($customer_id) || empty($placa) || empty($marca) || empty($modelo)) {
    $_SESSION['error'] = 'Los campos cliente, placa, marca y modelo son obligatorios';
    header('Location: ' . (empty($id) ? 'form.php' : 'form.php?id=' . $id));
    exit;
}

$stmt = $db->prepare("SELECT COUNT(*) FROM customers WHERE id = ? AND activo = 1");
$stmt->execute([$customer_id]);
if ($stmt->fetchColumn() == 0) {
    $_SESSION['error'] = 'El cliente seleccionado no existe';
    header('Location: ' . (empty($id) ? 'form.php' : 'form.php?id=' . $id));
    exit;
}

if ($kilometraje === '') $kilometraje = 0;

try {
    if (empty($id)) {
        $stmt = $db->prepare("SELECT COUNT(*) FROM vehicles WHERE placa = ? AND activo = 1");
        $stmt->execute([$placa]);
        if ($stmt->fetchColumn() > 0) {
            $_SESSION['error'] = 'Ya existe un vehículo activo con la placa ' . $placa;
            header('Location: form.php');
            exit;
        }

        $stmt = $db->prepare("INSERT INTO vehicles (customer_id, placa, marca, modelo, anio, color, tipo, cilindrada, num_motor, num_chasis, kilometraje) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
        $stmt->execute([$customer_id, $placa, $marca, $modelo, $anio, $color, $tipo, $cilindrada, $num_motor, $num_chasis, $kilometraje]);
        $_SESSION['success'] = 'Vehículo registrado correctamente';
    } else {
        $stmt = $db->prepare("SELECT COUNT(*) FROM vehicles WHERE placa = ? AND id != ? AND activo = 1");
        $stmt->execute([$placa, $id]);
        if ($stmt->fetchColumn() > 0) {
            $_SESSION['error'] = 'Ya existe otro vehículo activo con la placa ' . $placa;
            header('Location: form.php?id=' . $id);
            exit;
        }

        $stmt = $db->prepare("UPDATE vehicles SET customer_id = ?, placa = ?, marca = ?, modelo = ?, anio = ?, color = ?, tipo = ?, cilindrada = ?, num_motor = ?, num_chasis = ?, kilometraje = ? WHERE id = ? AND activo = 1");
        $stmt->execute([$customer_id, $placa, $marca, $modelo, $anio, $color, $tipo, $cilindrada, $num_motor, $num_chasis, $kilometraje, $id]);
        $_SESSION['success'] = 'Vehículo actualizado correctamente';
    }
} catch (PDOException $e) {
    $_SESSION['error'] = 'Error al guardar: ' . $e->getMessage();
}

header('Location: list.php');
exit;
