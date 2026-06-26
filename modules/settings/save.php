<?php
require_once '../../includes/auth.php';
requireLogin();
requireRol('dueño');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    $_SESSION['error'] = 'Solicitud inválida';
    header('Location: index.php');
    exit;
}

$db = getDB();

$config_keys = [
    'taller_nombre', 'taller_ruc', 'taller_direccion', 'taller_telefono', 'taller_correo',
    'igv', 'descuento_maximo_cajera', 'descuento_maximo_dueño', 'moneda',
    'sunat_password', 'sunat_ambiente', 'sunat_usuario', 'sunat_clave',
    'impresora_modelo', 'impresora_puerto', 'impresora_ancho',
];

$checkboxes = [
    'notificacion_whatsapp', 'notificacion_correo', 'alerta_stock_bajo',
    'reporte_diario_dueno', 'impresora_auto',
];

try {
    foreach ($config_keys as $key) {
        $value = $_POST[$key] ?? '';
        $stmt = $db->prepare("INSERT INTO system_config (config_key, config_value) VALUES (?, ?) ON DUPLICATE KEY UPDATE config_value = VALUES(config_value)");
        $stmt->execute([$key, $value]);
    }

    foreach ($checkboxes as $key) {
        $value = isset($_POST[$key]) ? '1' : '0';
        $stmt = $db->prepare("INSERT INTO system_config (config_key, config_value) VALUES (?, ?) ON DUPLICATE KEY UPDATE config_value = VALUES(config_value)");
        $stmt->execute([$key, $value]);
    }

    if (!empty($_FILES['taller_logo']['name'])) {
        $ext = strtolower(pathinfo($_FILES['taller_logo']['name'], PATHINFO_EXTENSION));
        $allowed = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
        if (in_array($ext, $allowed)) {
            $filename = 'logo_' . time() . '.' . $ext;
            $upload_dir = __DIR__ . '/../../uploads/';
            if (!is_dir($upload_dir)) mkdir($upload_dir, 0775, true);
            move_uploaded_file($_FILES['taller_logo']['tmp_name'], $upload_dir . $filename);
            $stmt = $db->prepare("INSERT INTO system_config (config_key, config_value) VALUES ('taller_logo', ?) ON DUPLICATE KEY UPDATE config_value = VALUES(config_value)");
            $stmt->execute(['uploads/' . $filename]);
        }
    }

    if (!empty($_FILES['sunat_certificado']['name'])) {
        $ext = strtolower(pathinfo($_FILES['sunat_certificado']['name'], PATHINFO_EXTENSION));
        if (in_array($ext, ['pfx', 'p12'])) {
            $filename = 'certificado_' . time() . '.' . $ext;
            $upload_dir = __DIR__ . '/../../uploads/';
            if (!is_dir($upload_dir)) mkdir($upload_dir, 0775, true);
            move_uploaded_file($_FILES['sunat_certificado']['tmp_name'], $upload_dir . $filename);
            $stmt = $db->prepare("INSERT INTO system_config (config_key, config_value) VALUES ('sunat_certificado', ?) ON DUPLICATE KEY UPDATE config_value = VALUES(config_value)");
            $stmt->execute(['uploads/' . $filename]);
        }
    }

    $_SESSION['success'] = 'Configuración guardada correctamente';
} catch (Exception $e) {
    $_SESSION['error'] = 'Error al guardar configuración: ' . $e->getMessage();
}

header('Location: index.php');
exit;
