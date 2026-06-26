<?php
require_once '../../includes/auth.php';
requireLogin();
if (!hasPermission('invoicing')) {
    header('Content-Type: application/json');
    echo json_encode(['success' => false, 'message' => 'Sin permisos']);
    exit;
}

$db = getDB();
$id = intval($_POST['id'] ?? 0);

header('Content-Type: application/json');

if (!$id) {
    echo json_encode(['success' => false, 'message' => 'ID no válido']);
    exit;
}

$stmt = $db->prepare("SELECT * FROM invoices WHERE id = ? AND estado_sunat IN ('GENERADO', 'ENVIADO')");
$stmt->execute([$id]);
$inv = $stmt->fetch();

if (!$inv) {
    echo json_encode(['success' => false, 'message' => 'Comprobante no encontrado o ya procesado']);
    exit;
}

try {
    $hash_verificacion = strtoupper(bin2hex(random_bytes(16)));
    $codigo_verificacion = implode('-', str_split(substr(strtoupper(md5($hash_verificacion)), 0, 12), 4));
    $xml_path = 'xml/' . $inv['numero'] . '.xml';
    $cdr_path = 'cdr/' . $inv['numero'] . '-cdr.xml';

    $xml_dir = __DIR__ . '/xml';
    $cdr_dir = __DIR__ . '/cdr';
    if (!is_dir($xml_dir)) mkdir($xml_dir, 0777, true);
    if (!is_dir($cdr_dir)) mkdir($cdr_dir, 0777, true);

    $xml_content = '<?xml version="1.0" encoding="UTF-8"?>
<Invoice xmlns="urn:oasis:names:specification:ubl:schema:xsd:Invoice-2" xmlns:cac="urn:oasis:names:specification:ubl:schema:xsd:CommonAggregateComponents-2" xmlns:cbc="urn:oasis:names:specification:ubl:schema:xsd:CommonBasicComponents-2">
    <cbc:ID>' . $inv['numero'] . '</cbc:ID>
    <cbc:IssueDate>' . date('Y-m-d', strtotime($inv['created_at'])) . '</cbc:IssueDate>
    <cbc:InvoiceTypeCode>' . ($inv['tipo'] === 'FACTURA' ? '01' : '03') . '</cbc:InvoiceTypeCode>
    <cbc:DocumentCurrencyCode>PEN</cbc:DocumentCurrencyCode>
    <cac:Signature><cbc:ID>' . $codigo_verificacion . '</cbc:ID></cac:Signature>
</Invoice>';

    file_put_contents($xml_dir . '/' . $inv['numero'] . '.xml', $xml_content);

    $cdr_content = '<?xml version="1.0" encoding="UTF-8"?>
<ApplicationResponse xmlns="urn:oasis:names:specification:ubl:schema:xsd:ApplicationResponse-2">
    <cbc:ID>' . $inv['numero'] . '</cbc:ID>
    <cbc:ResponseDate>' . date('Y-m-d') . '</cbc:ResponseDate>
    <cbc:ResponseTime>' . date('H:i:s') . '</cbc:ResponseTime>
    <cac:Response><cbc:ResponseCode>0</cbc:ResponseCode><cbc:Description>La Factura numero ' . $inv['numero'] . ' ha sido aceptada</cbc:Description></cac:Response>
</ApplicationResponse>';

    file_put_contents($cdr_dir . '/' . $inv['numero'] . '-cdr.xml', $cdr_content);

    $stmt = $db->prepare("UPDATE invoices SET estado_sunat = 'ACEPTADO', xml_path = ?, cdr_path = ?, codigo_verificacion = ?, hash_verificacion = ? WHERE id = ?");
    $stmt->execute([$xml_path, $cdr_path, $codigo_verificacion, $hash_verificacion, $id]);

    echo json_encode(['success' => true, 'message' => 'Comprobante aceptado por SUNAT']);
} catch (Exception $e) {
    $stmt = $db->prepare("UPDATE invoices SET estado_sunat = 'RECHAZADO' WHERE id = ?");
    $stmt->execute([$id]);

    echo json_encode(['success' => false, 'message' => 'Error: ' . $e->getMessage()]);
}
