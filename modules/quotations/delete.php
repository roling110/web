<?php
require_once '../../includes/auth.php';
requireLogin();
if (!hasPermission('quotations')) {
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
$id = intval($_POST['id']);

$stmt = $db->prepare("SELECT estado FROM quotations WHERE id = ?");
$stmt->execute([$id]);
$q = $stmt->fetch();

if (!$q) {
    $_SESSION['error'] = 'Cotización no encontrada';
    header('Location: list.php');
    exit;
}

if ($q['estado'] !== 'BORRADOR') {
    $_SESSION['error'] = 'Solo se pueden eliminar cotizaciones en estado BORRADOR';
    header('Location: list.php');
    exit;
}

try {
    $db->beginTransaction();

    $stmt = $db->prepare("DELETE FROM price_change_history WHERE quotation_id = ?");
    $stmt->execute([$id]);

    $stmt = $db->prepare("DELETE FROM quotation_details WHERE quotation_id = ?");
    $stmt->execute([$id]);

    $stmt = $db->prepare("DELETE FROM quotations WHERE id = ?");
    $stmt->execute([$id]);

    $db->commit();

    $_SESSION['success'] = 'Cotización eliminada correctamente';
} catch (Exception $e) {
    $db->rollBack();
    $_SESSION['error'] = 'Error al eliminar: ' . $e->getMessage();
}

header('Location: list.php');
exit;
