<?php
$page_title = 'Detalle de Comprobante';
require_once '../../includes/header.php';

$db = getDB();
$id = $_GET['id'] ?? 0;

$stmt = $db->prepare("SELECT i.*,
        COALESCE(c.razon_social, CONCAT(c.nombres, ' ', c.apellidos)) AS customer_name,
        c.tipo_documento, c.numero_documento, c.direccion AS customer_direccion, c.celular AS customer_celular, c.email AS customer_email,
        v.placa, v.marca, v.modelo, v.anio, v.color, v.tipo AS vehicle_tipo,
        m.nombre AS mecanico_nombre, m.apellidos AS mecanico_apellidos,
        u.nombre AS user_nombre, u.apellidos AS user_apellidos
        FROM invoices i
        LEFT JOIN customers c ON i.customer_id = c.id AND c.activo = 1
        LEFT JOIN work_orders wo ON i.work_order_id = wo.id
        LEFT JOIN vehicles v ON wo.vehicle_id = v.id AND v.activo = 1
        LEFT JOIN users m ON wo.mecanico_id = m.id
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
$taller_correo = $config['taller_correo'] ?? '';

$sunat_badge = match($inv['estado_sunat']) {
    'GENERADO' => 'bg-secondary',
    'ENVIADO' => 'bg-warning text-dark',
    'ACEPTADO' => 'bg-success',
    'RECHAZADO' => 'bg-danger',
    default => 'bg-secondary'
};
?>
<style>
@media print {
    .no-print { display: none !important; }
    .print-only { display: block !important; }
    body { font-size: 10pt; }
    .receipt-box { border: none !important; box-shadow: none !important; }
}
.print-only { display: none; }
.receipt-box {
    max-width: 800px; margin: 0 auto;
    border: 1px solid #ddd; border-radius: 8px;
    padding: 30px; background: #fff;
}
.receipt-header { text-align: center; border-bottom: 2px solid #333; padding-bottom: 15px; margin-bottom: 20px; }
.receipt-header h3 { margin-bottom: 2px; }
.receipt-header small { color: #666; }
.qr-placeholder {
    width: 120px; height: 120px;
    border: 2px dashed #aaa; border-radius: 8px;
    display: flex; align-items: center; justify-content: center;
    color: #aaa; font-size: 12px; text-align: center;
    margin: 0 auto;
}
</style>

<div class="fade-in">
    <div class="d-flex justify-content-between align-items-center mb-3 no-print">
        <h5 class="mb-0"><i class="bi bi-receipt"></i> Comprobante <?= $inv['numero'] ?></h5>
        <div class="d-flex gap-2">
            <a href="list.php" class="btn btn-outline-secondary"><i class="bi bi-arrow-left"></i> Volver</a>
            <button class="btn btn-info" onclick="window.open('print.php?id=<?= $inv['id'] ?>', '_blank')"><i class="bi bi-printer"></i> Imprimir</button>
            <?php if ($inv['customer_celular']): ?>
            <button class="btn btn-success" onclick="enviarWhatsApp()"><i class="bi bi-whatsapp"></i> WhatsApp</button>
            <?php endif; ?>
            <?php if ($inv['customer_email']): ?>
            <button class="btn btn-primary" onclick="enviarCorreo()"><i class="bi bi-envelope"></i> Correo</button>
            <?php endif; ?>
            <button class="btn btn-outline-warning" onclick="descargarXML(<?= $inv['id'] ?>)"><i class="bi bi-filetype-xml"></i> XML</button>
            <?php if ($inv['cdr_path']): ?>
            <button class="btn btn-outline-success" onclick="descargarCDR(<?= $inv['id'] ?>)"><i class="bi bi-file-check"></i> CDR</button>
            <?php endif; ?>
        </div>
    </div>

    <div class="receipt-box">
        <div class="receipt-header">
            <h3><i class="bi bi-tools"></i> <?= $taller_nombre ?></h3>
            <p class="mb-1">RUC: <?= $taller_ruc ?></p>
            <p class="mb-1"><?= $taller_direccion ?></p>
            <p class="mb-1">Tel: <?= $taller_telefono ?> | Email: <?= $taller_correo ?></p>
            <hr>
            <h4 class="mb-0"><?= $inv['tipo'] ?> ELECTRÓNICA</h4>
            <h4 class="text-primary fw-bold"><?= $inv['numero'] ?></h4>
            <p class="mb-0 text-muted">Fecha Emisión: <?= date('d/m/Y', strtotime($inv['created_at'])) ?> | Hora: <?= date('H:i:s', strtotime($inv['created_at'])) ?></p>
        </div>

        <div class="row mb-3">
            <div class="col-6">
                <strong>Señor(es):</strong>
                <p class="mb-1"><?= $inv['customer_name'] ?></p>
                <p class="mb-1"><?= $inv['tipo_documento'] ?>: <?= $inv['numero_documento'] ?></p>
                <p class="mb-1">Dirección: <?= $inv['customer_direccion'] ?></p>
            </div>
            <div class="col-6">
                <strong>Vehículo:</strong>
                <p class="mb-1"><?= $inv['placa'] ?> - <?= $inv['marca'] ?> <?= $inv['modelo'] ?></p>
                <p class="mb-1 text-muted">Mecánico: <?= $inv['mecanico_nombre'] ? $inv['mecanico_nombre'] . ' ' . $inv['mecanico_apellidos'] : '-' ?></p>
            </div>
        </div>

        <table class="table table-bordered table-sm">
            <thead class="table-dark">
                <tr>
                    <th style="width:60%">Descripción</th>
                    <th style="width:10%" class="text-center">Cant.</th>
                    <th style="width:15%" class="text-end">P. Unit.</th>
                    <th style="width:15%" class="text-end">Subtotal</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($detalles as $d): ?>
                <tr>
                    <td><?= $d['descripcion'] ?></td>
                    <td class="text-center"><?= $d['cantidad'] ?></td>
                    <td class="text-end"><?= $moneda ?> <?= number_format($d['precio_unitario'], 2) ?></td>
                    <td class="text-end"><?= $moneda ?> <?= number_format($d['subtotal'], 2) ?></td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>

        <div class="row">
            <div class="col-6">
                <div class="qr-placeholder">
                    <img src="<?= BASE_URL ?>/modules/invoicing/qr_generator.php?text=<?= urlencode($inv['numero']) ?>&size=100" width="100" height="100" alt="QR">
                </div>
                <?php if ($inv['codigo_verificacion']): ?>
                <p class="mt-2 mb-0 small">Código de Verificación:<br><strong><?= $inv['codigo_verificacion'] ?></strong></p>
                <?php endif; ?>
            </div>
            <div class="col-6">
                <table class="table table-sm table-borderless">
                    <tr>
                        <td class="text-end">Subtotal:</td>
                        <td class="text-end fw-bold"><?= $moneda ?> <?= number_format($inv['subtotal'], 2) ?></td>
                    </tr>
                    <tr>
                        <td class="text-end">IGV (18%):</td>
                        <td class="text-end fw-bold"><?= $moneda ?> <?= number_format($inv['igv'], 2) ?></td>
                    </tr>
                    <tr>
                        <td class="text-end h5">Total:</td>
                        <td class="text-end h5 text-primary fw-bold"><?= $moneda ?> <?= number_format($inv['total'], 2) ?></td>
                    </tr>
                </table>
            </div>
        </div>

        <hr>
        <div class="row">
            <div class="col-6">
                <p class="mb-1"><strong>Forma de Pago:</strong> <?= $inv['forma_pago'] ?></p>
                <?php if ($inv['monto_recibido']): ?>
                <p class="mb-1">Monto Recibido: <?= $moneda ?> <?= number_format($inv['monto_recibido'], 2) ?></p>
                <p class="mb-1">Vuelto: <?= $moneda ?> <?= number_format($inv['vuelto'], 2) ?></p>
                <?php endif; ?>
            </div>
            <div class="col-6 text-end">
                <p class="mb-1"><strong>Estado SUNAT:</strong> <span class="badge <?= $sunat_badge ?> badge-status"><?= $inv['estado_sunat'] ?></span></p>
                <p class="mb-1 small text-muted">Generado por: <?= $inv['user_nombre'] . ' ' . $inv['user_apellidos'] ?></p>
            </div>
        </div>

        <div class="text-center mt-3 text-muted small">
            <p class="mb-0">Representación de Impresión de Comprobante Electrónico</p>
            <p class="mb-0">Este documento no es una factura oficial, solo una representación visual</p>
        </div>
    </div>
</div>

<script>
function enviarWhatsApp() {
    const celular = '<?= $inv['customer_celular'] ?>';
    if (!celular) {
        Swal.fire('Aviso', 'El cliente no tiene celular registrado', 'warning');
        return;
    }
    const num = '<?= $inv['numero'] ?>';
    const total = '<?= $moneda ?> <?= number_format($inv['total'], 2) ?>';
    const cliente = '<?= $inv['customer_name'] ?>';
    const msg = encodeURIComponent(`Hola *${cliente}*, su comprobante *${num}* por ${total} ha sido emitido. Atte. <?= $taller_nombre ?>`);
    window.open(`https://wa.me/51${celular}?text=${msg}`, '_blank');
}

function enviarCorreo() {
    const email = '<?= $inv['customer_email'] ?>';
    if (!email) {
        Swal.fire('Aviso', 'El cliente no tiene correo registrado', 'warning');
        return;
    }
    Swal.fire({
        title: 'Enviar Comprobante',
        text: `Se enviará el comprobante a ${email}`,
        icon: 'info',
        confirmButtonText: 'Enviar'
    }).then((result) => {
        if (result.isConfirmed) {
            $.ajax({
                url: 'send_email.php',
                method: 'POST',
                data: { id: <?= $inv['id'] ?> },
                dataType: 'json',
                success: function(res) {
                    if (res.success) {
                        Swal.fire('Enviado', 'Comprobante enviado correctamente', 'success');
                    } else {
                        Swal.fire('Error', res.message, 'error');
                    }
                },
                error: function() {
                    Swal.fire('Error', 'Error al enviar correo', 'error');
                }
            });
        }
    });
}

function descargarXML(id) {
    window.open('download.php?type=xml&id=' + id, '_blank');
}

function descargarCDR(id) {
    window.open('download.php?type=cdr&id=' + id, '_blank');
}
</script>
<?php require_once '../../includes/footer.php'; ?>
