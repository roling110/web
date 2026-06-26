<?php
require_once '../../includes/auth.php';
requireLogin();
if (!hasPermission('vehicles')) {
    $_SESSION['error'] = 'Sin permisos para eliminar';
    header('Location: list.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || empty($_POST['id'])) {
    $_SESSION['error'] = 'Solicitud inválida';
    header('Location: list.php');
    exit;
}

$db = getDB();
$stmt = $db->prepare("UPDATE vehicles SET activo = 0 WHERE id = ? AND activo = 1");
$stmt->execute([$_POST['id']]);

if ($stmt->rowCount() > 0) {
    $_SESSION['success'] = 'Vehículo eliminado correctamente';
} else {
    $_SESSION['error'] = 'No se encontró el vehículo';
}

header('Location: list.php');
exit;
