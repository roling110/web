<?php
require_once '../../includes/auth.php';
requireLogin();

header('Content-Type: application/json');

if (!hasPermission('inventory')) {
    echo json_encode(['success' => false, 'message' => 'Sin permisos']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Método no permitido']);
    exit;
}

$product_id = intval($_POST['product_id'] ?? 0);
$tipo = $_POST['tipo'] ?? '';
$cantidad = intval($_POST['cantidad'] ?? 0);
$referencia = trim($_POST['referencia'] ?? '');
$observacion = trim($_POST['observacion'] ?? '');

if (!$product_id || !in_array($tipo, ['ENTRADA', 'SALIDA']) || $cantidad <= 0) {
    echo json_encode(['success' => false, 'message' => 'Datos inválidos']);
    exit;
}

$db = getDB();

try {
    $stmt = $db->prepare("SELECT * FROM products WHERE id = ? AND activo = 1");
    $stmt->execute([$product_id]);
    $product = $stmt->fetch();

    if (!$product) {
        echo json_encode(['success' => false, 'message' => 'Producto no encontrado']);
        exit;
    }

    $db->beginTransaction();
    $stock_anterior = $product['stock'];

    if ($tipo == 'ENTRADA') {
        $stock_nuevo = $stock_anterior + $cantidad;
    } else {
        if ($stock_anterior < $cantidad) {
            echo json_encode(['success' => false, 'message' => 'Stock insuficiente. Stock actual: ' . $stock_anterior]);
            $db->rollBack();
            exit;
        }
        $stock_nuevo = $stock_anterior - $cantidad;
    }

    $stmt = $db->prepare("UPDATE products SET stock = ? WHERE id = ?");
    $stmt->execute([$stock_nuevo, $product_id]);

    $precio = $tipo == 'ENTRADA' ? $product['precio_compra'] : $product['precio_venta'];
    $total = $cantidad * $precio;

    $stmt = $db->prepare("INSERT INTO kardex (product_id, tipo, cantidad, precio_unitario, total, stock_anterior, stock_nuevo, referencia_tipo, referencia_id, observacion) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
    $ref_tipo = '';
    $ref_id = null;
    if (!empty($referencia)) {
        if (preg_match('/^(FAC|BOL|OT|AJU)/i', $referencia)) {
            $ref_tipo = strtoupper(substr($referencia, 0, strpos($referencia, '-') ?: 3));
            $ref_id = $referencia;
        } else {
            $ref_tipo = 'REF';
            $ref_id = $referencia;
        }
    }
    $stmt->execute([$product_id, $tipo, $cantidad, $precio, $total, $stock_anterior, $stock_nuevo, $ref_tipo ?: null, $ref_id, $observacion ?: ($tipo == 'ENTRADA' ? 'Ingreso manual' : 'Salida manual')]);

    $db->commit();

    echo json_encode([
        'success' => true,
        'message' => ucfirst(strtolower($tipo)) . ' registrada: ' . $cantidad . ' ' . $product['unidad'] . ' de ' . $product['nombre'],
        'stock_anterior' => $stock_anterior,
        'stock_nuevo' => $stock_nuevo
    ]);
} catch (Exception $e) {
    $db->rollBack();
    echo json_encode(['success' => false, 'message' => 'Error: ' . $e->getMessage()]);
}
exit;
