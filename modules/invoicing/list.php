<?php
$page_title = 'Facturación Electrónica';
require_once '../../includes/header.php';

$db = getDB();
$filtro_estado_sunat = $_GET['estado_sunat'] ?? '';
$filtro_tipo = $_GET['tipo'] ?? '';

$sql = "SELECT i.*,
        COALESCE(c.razon_social, CONCAT(c.nombres, ' ', c.apellidos)) AS customer_name,
        c.numero_documento AS customer_doc,
        v.placa,
        u.nombre AS user_nombre, u.apellidos AS user_apellidos
        FROM invoices i
        LEFT JOIN customers c ON i.customer_id = c.id AND c.activo = 1
        LEFT JOIN vehicles v ON i.work_order_id IS NOT NULL AND v.id = (SELECT vehicle_id FROM work_orders WHERE id = i.work_order_id)
        LEFT JOIN users u ON i.user_id = u.id
        WHERE 1=1";
$params = [];

if ($filtro_estado_sunat !== '') {
    $sql .= " AND i.estado_sunat = ?";
    $params[] = $filtro_estado_sunat;
}
if ($filtro_tipo !== '') {
    $sql .= " AND i.tipo = ?";
    $params[] = $filtro_tipo;
}

$sql .= " ORDER BY i.created_at DESC";
$stmt = $db->prepare($sql);
$stmt->execute($params);
$invoices = $stmt->fetchAll();
?>
<div class="fade-in">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h5 class="mb-0"><i class="bi bi-receipt"></i> Facturación Electrónica</h5>
        <a href="form.php" class="btn btn-primary"><i class="bi bi-plus-circle"></i> Nueva Factura</a>
    </div>

    <div class="card mb-3">
        <div class="card-body py-2">
            <form method="GET" class="row g-2 align-items-center">
                <div class="col-md-3">
                    <select name="tipo" class="form-select" onchange="this.form.submit()">
                        <option value="">Todos los tipos</option>
                        <option value="FACTURA" <?= $filtro_tipo === 'FACTURA' ? 'selected' : '' ?>>Factura</option>
                        <option value="BOLETA" <?= $filtro_tipo === 'BOLETA' ? 'selected' : '' ?>>Boleta</option>
                    </select>
                </div>
                <div class="col-md-3">
                    <select name="estado_sunat" class="form-select" onchange="this.form.submit()">
                        <option value="">Todos los estados SUNAT</option>
                        <option value="GENERADO" <?= $filtro_estado_sunat === 'GENERADO' ? 'selected' : '' ?>>Generado</option>
                        <option value="ENVIADO" <?= $filtro_estado_sunat === 'ENVIADO' ? 'selected' : '' ?>>Enviado</option>
                        <option value="ACEPTADO" <?= $filtro_estado_sunat === 'ACEPTADO' ? 'selected' : '' ?>>Aceptado</option>
                        <option value="RECHAZADO" <?= $filtro_estado_sunat === 'RECHAZADO' ? 'selected' : '' ?>>Rechazado</option>
                    </select>
                </div>
                <div class="col-md-6 text-end">
                    <span class="text-muted">Total: <?= count($invoices) ?> comprobante(s)</span>
                </div>
            </form>
        </div>
    </div>

    <div class="table-container">
        <table class="table datatable table-hover">
            <thead>
                <tr>
                    <th>N° Comprobante</th>
                    <th>Tipo</th>
                    <th>Cliente</th>
                    <th>Total</th>
                    <th>Estado SUNAT</th>
                    <th>Fecha</th>
                    <th style="width:100px">Acciones</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($invoices as $inv): ?>
                <?php
                $tipo_badge = $inv['tipo'] === 'FACTURA' ? 'bg-primary' : 'bg-info';
                $sunat_badge = match($inv['estado_sunat']) {
                    'GENERADO' => 'bg-secondary',
                    'ENVIADO' => 'bg-warning text-dark',
                    'ACEPTADO' => 'bg-success',
                    'RECHAZADO' => 'bg-danger',
                    default => 'bg-secondary'
                };
                ?>
                <tr>
                    <td><strong><?= $inv['numero'] ?></strong></td>
                    <td><span class="badge <?= $tipo_badge ?> badge-status"><?= $inv['tipo'] ?></span></td>
                    <td>
                        <span class="fw-semibold"><?= $inv['customer_name'] ?></span>
                        <br><small class="text-muted"><?= $inv['customer_doc'] ?></small>
                    </td>
                    <td><strong>S/ <?= number_format($inv['total'], 2) ?></strong></td>
                    <td><span class="badge <?= $sunat_badge ?> badge-status"><?= $inv['estado_sunat'] ?></span></td>
                    <td><?= date('d/m/Y H:i', strtotime($inv['created_at'])) ?></td>
                    <td>
                        <a href="view.php?id=<?= $inv['id'] ?>" class="btn btn-sm btn-info" title="Ver detalle"><i class="bi bi-eye"></i></a>
                        <?php if ($inv['estado_sunat'] === 'GENERADO'): ?>
                        <a href="sunat_send.php?id=<?= $inv['id'] ?>" class="btn btn-sm btn-success" title="Enviar a SUNAT"><i class="bi bi-cloud-upload"></i></a>
                        <?php endif; ?>
                        <a href="print.php?id=<?= $inv['id'] ?>" class="btn btn-sm btn-outline-secondary" title="Imprimir" target="_blank"><i class="bi bi-printer"></i></a>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
<script>
function deleteConfirm(formId, msg) {
    Swal.fire({
        title: '¿Estás seguro?',
        text: msg,
        icon: 'warning',
        showCancelButton: true,
        confirmButtonText: 'Sí, eliminar',
        cancelButtonText: 'Cancelar'
    }).then((result) => {
        if (result.isConfirmed) {
            document.getElementById(formId).submit();
        }
    });
}
</script>
<?php require_once '../../includes/footer.php'; ?>
