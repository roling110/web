<?php
$page_title = 'Imprimir Comprobante';
require_once '../../includes/header.php';

$db = getDB();
$id = $_GET['id'] ?? 0;

$stmt = $db->prepare("SELECT i.*,
        COALESCE(c.razon_social, CONCAT(c.nombres, ' ', c.apellidos)) AS customer_name,
        c.tipo_documento, c.numero_documento, c.direccion AS customer_direccion,
        v.placa, v.marca, v.modelo,
        u.nombre AS user_nombre, u.apellidos AS user_apellidos
        FROM invoices i
        LEFT JOIN customers c ON i.customer_id = c.id AND c.activo = 1
        LEFT JOIN work_orders wo ON i.work_order_id = wo.id
        LEFT JOIN vehicles v ON wo.vehicle_id = v.id AND v.activo = 1
        LEFT JOIN users u ON i.user_id = u.id
        WHERE i.id = ?");
$stmt->execute([$id]);
$inv = $stmt->fetch();

if (!$inv) {
    $_SESSION['error'] = 'Comprobante no encontrado';
    header('Location: list.php');
    exit;
}

$stmt = $db->prepare("SELECT * FROM invoice_details WHERE invoice_id = ? ORDER BY id");
$stmt->execute([$id]);
$detalles = $stmt->fetchAll();

$config = getAllConfig();
$moneda = $config['moneda'] ?? 'S/';
$taller_nombre = $config['taller_nombre'] ?? 'Taller';
$taller_ruc = $config['taller_ruc'] ?? '';
$taller_direccion = $config['taller_direccion'] ?? '';
$taller_telefono = $config['taller_telefono'] ?? '';
?>
<style>
@media print {
    @page { margin: 5mm; size: 80mm auto; }
    body { margin: 0; padding: 2mm; font-family: 'Courier New', monospace; font-size: 9pt; line-height: 1.2; color: #000; }
    .no-print { display: none !important; }
    .print-header { text-align: center; margin-bottom: 5px; }
    .print-header h4 { font-size: 11pt; margin: 2px 0; font-weight: bold; text-transform: uppercase; }
    .print-header p { margin: 1px 0; font-size: 8pt; }
    .print-divider { border-top: 1px dashed #000; margin: 4px 0; }
    .print-row { display: flex; justify-content: space-between; font-size: 8pt; }
    .print-table { width: 100%; border-collapse: collapse; font-size: 8pt; }
    .print-table th { border-bottom: 1px solid #000; padding: 2px 0; text-align: left; font-size: 7pt; text-transform: uppercase; }
    .print-table td { padding: 1px 0; }
    .print-table .qty { text-align: center; }
    .print-table .price { text-align: right; }
    .print-table .total { text-align: right; }
    .print-totals { margin-top: 4px; }
    .print-totals .line { display: flex; justify-content: space-between; font-size: 8pt; }
    .print-totals .grand-total { font-size: 10pt; font-weight: bold; border-top: 1px solid #000; padding-top: 2px; margin-top: 2px; }
    .print-footer { text-align: center; margin-top: 8px; font-size: 7pt; }
    .barcode-placeholder { text-align: center; margin: 6px 0; }
    .barcode-placeholder img { max-width: 100%; }
    .print-qr { text-align: center; margin: 4px 0; }
    .print-qr img { display: inline-block; }
}
body { font-family: 'Courier New', monospace; font-size: 9pt; max-width: 80mm; margin: 0 auto; padding: 5px; }
.no-print { margin-bottom: 10px; }
.print-header { text-align: center; margin-bottom: 5px; }
.print-header h4 { font-size: 11pt; margin: 2px 0; font-weight: bold; text-transform: uppercase; }
.print-header p { margin: 1px 0; font-size: 8pt; }
.print-divider { border-top: 1px dashed #000; margin: 4px 0; }
.print-row { display: flex; justify-content: space-between; font-size: 8pt; }
.print-table { width: 100%; border-collapse: collapse; font-size: 8pt; }
.print-table th { border-bottom: 1px solid #000; padding: 2px 0; text-align: left; font-size: 7pt; text-transform: uppercase; }
.print-table td { padding: 1px 0; }
.print-table .qty { text-align: center; }
.print-table .price { text-align: right; }
.print-table .total { text-align: right; }
.print-totals { margin-top: 4px; }
.print-totals .line { display: flex; justify-content: space-between; font-size: 8pt; }
.print-totals .grand-total { font-size: 10pt; font-weight: bold; border-top: 1px solid #000; padding-top: 2px; margin-top: 2px; }
.print-footer { text-align: center; margin-top: 8px; font-size: 7pt; }
.barcode-placeholder { text-align: center; margin: 6px 0; }
.print-qr { text-align: center; margin: 4px 0; }
.print-qr .qr-box { display: inline-block; width: 60px; height: 60px; border: 1px dashed #666; }
</style>

<div class="no-print mb-3">
    <button class="btn btn-primary" onclick="window.print()"><i class="bi bi-printer"></i> Imprimir</button>
    <a href="view.php?id=<?= $id ?>" class="btn btn-outline-secondary"><i class="bi bi-arrow-left"></i> Volver</a>
</div>

<div class="print-header">
    <h4><?= $taller_nombre ?></h4>
    <p>RUC: <?= $taller_ruc ?></p>
    <p><?= $taller_direccion ?></p>
    <p>Tel: <?= $taller_telefono ?></p>
</div>

<div class="print-divider"></div>

<div class="print-header">
    <strong><?= $inv['tipo'] ?> ELECTRÓNICA</strong><br>
    <strong style="font-size:12pt"><?= $inv['numero'] ?></strong><br>
    <span>Fecha: <?= date('d/m/Y H:i', strtotime($inv['created_at'])) ?></span>
</div>

<div class="print-divider"></div>

<div>
    <strong>Cliente:</strong> <?= $inv['customer_name'] ?><br>
    <strong><?= $inv['tipo_documento'] ?>:</strong> <?= $inv['numero_documento'] ?><br>
    <strong>Dirección:</strong> <?= $inv['customer_direccion'] ?><br>
    <strong>Vehículo:</strong> <?= $inv['placa'] ?> <?= $inv['marca'] ?> <?= $inv['modelo'] ?>
</div>

<div class="print-divider"></div>

<table class="print-table">
    <thead>
        <tr>
            <th style="width:50%">DESCRIPCIÓN</th>
            <th style="width:12%" class="qty">CANT</th>
            <th style="width:18%" class="price">P.UNIT</th>
            <th style="width:20%" class="total">TOTAL</th>
        </tr>
    </thead>
    <tbody>
        <?php foreach ($detalles as $d): ?>
        <tr>
            <td><?= $d['descripcion'] ?></td>
            <td class="qty"><?= $d['cantidad'] ?></td>
            <td class="price"><?= $moneda ?><?= number_format($d['precio_unitario'], 2) ?></td>
            <td class="total"><?= $moneda ?><?= number_format($d['subtotal'], 2) ?></td>
        </tr>
        <?php endforeach; ?>
    </tbody>
</table>

<div class="print-divider"></div>

<div class="print-totals">
    <div class="line"><span>Subtotal:</span><span><?= $moneda ?> <?= number_format($inv['subtotal'], 2) ?></span></div>
    <div class="line"><span>IGV (18%):</span><span><?= $moneda ?> <?= number_format($inv['igv'], 2) ?></span></div>
    <div class="grand-total line"><span>TOTAL:</span><span><?= $moneda ?> <?= number_format($inv['total'], 2) ?></span></div>
</div>

<div class="print-divider"></div>

<div class="print-row">
    <span>Pago: <?= $inv['forma_pago'] ?></span>
    <?php if ($inv['monto_recibido']): ?>
    <span>Recibido: <?= $moneda ?><?= number_format($inv['monto_recibido'], 2) ?></span>
    <span>Vuelto: <?= $moneda ?><?= number_format($inv['vuelto'], 2) ?></span>
    <?php endif; ?>
</div>

<div class="print-qr">
    <img src="<?= BASE_URL ?>/modules/invoicing/qr_generator.php?text=<?= urlencode($inv['numero']) ?>&size=80" width="80" height="80" alt="QR">
    <br>
    <small>Código de Verificación:</small><br>
    <small><strong><?= $inv['codigo_verificacion'] ?? $inv['numero'] ?></strong></small>
</div>

<div class="barcode-placeholder">
    <small><?= $inv['numero'] ?></small>
</div>

<div class="print-footer">
    <div class="print-divider"></div>
    <p>Representación de Impresión de Comprobante Electrónico</p>
    <p>Generado por: <?= $inv['user_nombre'] . ' ' . $inv['user_apellidos'] ?></p>
    <p><?= $inv['created_at'] ?></p>
</div>

<script>
window.onload = function() {
    setTimeout(function() { window.print(); }, 500);
};
</script>
<?php require_once '../../includes/footer.php'; ?>
