<?php
require_once '../../includes/auth.php';
requireLogin();
if ($_SESSION['rol'] !== 'dueño') {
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
$stmt = $db->prepare("UPDATE users SET activo = 0 WHERE id = ? AND rol IN ('mecanico','ayudante') AND activo = 1");
$stmt->execute([$_POST['id']]);

if ($stmt->rowCount() > 0) {
    $_SESSION['success'] = 'Trabajador desactivado correctamente';
} else {
    $_SESSION['error'] = 'No se encontró el trabajador';
}

header('Location: list.php');
exit;
