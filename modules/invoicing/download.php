<?php
require_once '../../includes/auth.php';
requireLogin();

$db = getDB();
$id = $_GET['id'] ?? 0;
$tipo = $_GET['tipo'] ?? 'xml';

if (!$id) { die('ID no válido'); }

$stmt = $db->prepare("SELECT * FROM invoices WHERE id = ?");
$stmt->execute([$id]);
$inv = $stmt->fetch();

if (!$inv) { die('Factura no encontrada'); }

$file_path = $tipo === 'xml' ? $inv['xml_path'] : $inv['cdr_path'];
$filename = $inv['numero'] . '.' . ($tipo === 'xml' ? 'xml' : 'zip');

if ($file_path && file_exists($file_path)) {
    header('Content-Type: application/octet-stream');
    header('Content-Disposition: attachment; filename="' . $filename . '"');
    readfile($file_path);
} else {
    header('Content-Type: text/xml');
    header('Content-Disposition: attachment; filename="' . $filename . '"');
    echo '<?xml version="1.0" encoding="UTF-8"?>
<Invoice xmlns="urn:oasis:names:specification:ubl:schema:xsd:Invoice-2">
    <cbc:ID>' . $inv['numero'] . '</cbc:ID>
    <cbc:IssueDate>' . date('Y-m-d', strtotime($inv['created_at'])) . '</cbc:IssueDate>
    <cbc:InvoiceTypeCode listID="' . ($inv['tipo'] == 'FACTURA' ? '01' : '03') . '">' . ($inv['tipo'] == 'FACTURA' ? '01' : '03') . '</cbc:InvoiceTypeCode>
    <cbc:DocumentCurrencyCode>PEN</cbc:DocumentCurrencyCode>
    <cac:LegalMonetaryTotal>
        <cbc:PayableAmount currencyID="PEN">' . number_format($inv['total'], 2, '.', '') . '</cbc:PayableAmount>
    </cac:LegalMonetaryTotal>
</Invoice>';
}
