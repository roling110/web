<?php
require_once '../../includes/auth.php';
requireLogin();
requireRol('dueño');

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || empty($_POST['id'])) {
    $_SESSION['error'] = 'Solicitud inválida';
    header('Location: list.php');
    exit;
}

$id = (int)$_POST['id'];

if ($id == $_SESSION['user_id']) {
    $_SESSION['error'] = 'No puedes desactivar tu propio usuario';
    header('Location: list.php');
    exit;
}

$db = getDB();
$stmt = $db->prepare("UPDATE users SET activo = 0 WHERE id = ? AND activo = 1");
$stmt->execute([$id]);

if ($stmt->rowCount() > 0) {
    $_SESSION['success'] = 'Usuario desactivado correctamente';
} else {
    $_SESSION['error'] = 'No se encontró el usuario o ya estaba inactivo';
}

header('Location: list.php');
exit;
