<?php
require_once '../../includes/auth.php';
requireLogin();
if (!hasPermission('inventory')) {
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
$codigo_barras = trim($_POST['codigo_barras'] ?? '');
$codigo_interno = trim($_POST['codigo_interno'] ?? '');
$nombre = trim($_POST['nombre'] ?? '');
$descripcion = trim($_POST['descripcion'] ?? '');
$categoria = $_POST['categoria'] ?? 'General';
$marca = trim($_POST['marca'] ?? '');
$precio_compra = floatval($_POST['precio_compra'] ?? 0);
$precio_venta = floatval($_POST['precio_venta'] ?? 0);
$stock = intval($_POST['stock'] ?? 0);
$stock_minimo = intval($_POST['stock_minimo'] ?? 5);
$unidad = $_POST['unidad'] ?? 'Unidad';

if (empty($nombre)) {
    $_SESSION['error'] = 'El nombre del producto es obligatorio';
    header('Location: ' . (empty($id) ? 'form.php' : 'form.php?id=' . $id));
    exit;
}

if (empty($codigo_interno)) {
    $max = $db->query("SELECT MAX(CAST(SUBSTRING(codigo_interno, 5) AS UNSIGNED)) FROM products WHERE codigo_interno LIKE 'PRO-%'")->fetchColumn();
    $codigo_interno = 'PRO-' . str_pad(($max ? $max + 1 : 1), 4, '0', STR_PAD_LEFT);
}

try {
    $db->beginTransaction();

    if (empty($id)) {
        $stmt = $db->prepare("INSERT INTO products (codigo_barras, codigo_interno, nombre, descripcion, categoria, marca, precio_compra, precio_venta, stock, stock_minimo, unidad) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
        $stmt->execute([$codigo_barras ?: null, $codigo_interno, $nombre, $descripcion, $categoria, $marca, $precio_compra, $precio_venta, $stock, $stock_minimo, $unidad]);
        $product_id = $db->lastInsertId();

        if ($stock > 0) {
            $stmt = $db->prepare("INSERT INTO kardex (product_id, tipo, cantidad, precio_unitario, total, stock_anterior, stock_nuevo, referencia_tipo, observacion) VALUES (?, 'ENTRADA', ?, ?, ?, 0, ?, 'INICIAL', 'Stock inicial')");
            $stmt->execute([$product_id, $stock, $precio_compra, $stock * $precio_compra, $stock]);
        }

        $_SESSION['success'] = 'Producto creado correctamente';
    } else {
        $stmt = $db->prepare("SELECT stock FROM products WHERE id = ? AND activo = 1");
        $stmt->execute([$id]);
        $old = $stmt->fetch();
        $stock_anterior = $old ? $old['stock'] : 0;

        $stmt = $db->prepare("UPDATE products SET codigo_barras = ?, codigo_interno = ?, nombre = ?, descripcion = ?, categoria = ?, marca = ?, precio_compra = ?, precio_venta = ?, stock_minimo = ?, unidad = ? WHERE id = ? AND activo = 1");
        $stmt->execute([$codigo_barras ?: null, $codigo_interno, $nombre, $descripcion, $categoria, $marca, $precio_compra, $precio_venta, $stock_minimo, $unidad, $id]);

        if ($stock != $stock_anterior) {
            $diferencia = $stock - $stock_anterior;
            $tipo = $diferencia > 0 ? 'ENTRADA' : 'SALIDA';
            $cantidad = abs($diferencia);
            $stmt = $db->prepare("INSERT INTO kardex (product_id, tipo, cantidad, precio_unitario, total, stock_anterior, stock_nuevo, referencia_tipo, observacion) VALUES (?, ?, ?, ?, ?, ?, ?, 'AJUSTE', ?)");
            $stmt->execute([$id, $tipo, $cantidad, $precio_compra, $cantidad * $precio_compra, $stock_anterior, $stock, 'Ajuste manual desde formulario']);
        }

        $_SESSION['success'] = 'Producto actualizado correctamente';
    }

    $db->commit();
    header('Location: list.php');
} catch (Exception $e) {
    $db->rollBack();
    if ($e->getCode() == 23000) {
        $_SESSION['error'] = 'El código de barras o código interno ya existe';
    } else {
        $_SESSION['error'] = 'Error al guardar: ' . $e->getMessage();
    }
    header('Location: ' . (empty($id) ? 'form.php' : 'form.php?id=' . $id));
}
exit;
