<?php
$page_title = 'Detalle de Cotización';
require_once '../../includes/header.php';

$db = getDB();
$id = $_GET['id'] ?? 0;

$stmt = $db->prepare("SELECT q.*,
        COALESCE(c.razon_social, CONCAT(c.nombres, ' ', c.apellidos)) AS customer_name,
        c.celular AS customer_celular, c.direccion AS customer_direccion,
        c.numero_documento AS customer_doc,
        v.placa, v.marca, v.modelo, v.anio, v.color, v.tipo AS vehicle_tipo, v.kilometraje,
        u.nombre AS user_nombre, u.apellidos AS user_apellidos
        FROM quotations q
        LEFT JOIN customers c ON q.customer_id = c.id AND c.activo = 1
        LEFT JOIN vehicles v ON q.vehicle_id = v.id AND v.activo = 1
        LEFT JOIN users u ON q.user_id = u.id
        WHERE q.id = ?");
$stmt->execute([$id]);
$q = $stmt->fetch();

if (!$q) {
    $_SESSION['error'] = 'Cotización no encontrada';
    header('Location: list.php');
    exit;
}

$stmt = $db->prepare("SELECT * FROM quotation_details WHERE quotation_id = ? ORDER BY id");
$stmt->execute([$id]);
$detalles = $stmt->fetchAll();

$stmt = $db->prepare("SELECT pch.*, u.nombre AS user_nombre, u.apellidos AS user_apellidos FROM price_change_history pch LEFT JOIN users u ON pch.user_id = u.id WHERE pch.quotation_id = ? ORDER BY pch.created_at DESC");
$stmt->execute([$id]);
$priceChanges = $stmt->fetchAll();

$user = getCurrentUser();

$badge_class = match($q['estado']) {
    'BORRADOR' => 'bg-secondary',
    'ENVIADA' => 'bg-info',
    'APROBADA' => 'bg-success',
    'RECHAZADA' => 'bg-danger',
    default => 'bg-secondary'
};

$servicios = array_filter($detalles, fn($d) => $d['tipo'] === 'SERVICIO');
$repuestos = array_filter($detalles, fn($d) => $d['tipo'] === 'REPUESTO');
$manuales = array_filter($detalles, fn($d) => $d['tipo'] === 'MANUAL');
?>
<div class="fade-in">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h5 class="mb-0"><i class="bi bi-file-text"></i> Cotización <?= $q['numero'] ?></h5>
        <div class="d-flex gap-2">
            <a href="list.php" class="btn btn-outline-secondary"><i class="bi bi-arrow-left"></i> Volver</a>
            <?php if ($q['estado'] === 'BORRADOR'): ?>
            <a href="form.php?id=<?= $q['id'] ?>" class="btn btn-warning"><i class="bi bi-pencil"></i> Editar</a>
            <button class="btn btn-success" onclick="enviarWhatsApp()"><i class="bi bi-whatsapp"></i> Enviar WhatsApp</button>
            <button class="btn btn-primary" onclick="aprobarCotizacion(<?= $q['id'] ?>)"><i class="bi bi-check-circle"></i> Aprobar</button>
            <?php endif; ?>
            <?php if ($q['estado'] === 'ENVIADA'): ?>
            <button class="btn btn-primary" onclick="aprobarCotizacion(<?= $q['id'] ?>)"><i class="bi bi-check-circle"></i> Aprobar</button>
            <button class="btn btn-danger" onclick="rechazarCotizacion(<?= $q['id'] ?>)"><i class="bi bi-x-circle"></i> Rechazar</button>
            <?php endif; ?>
            <button class="btn btn-outline-info" onclick="window.print()"><i class="bi bi-printer"></i> Imprimir</button>
        </div>
    </div>

    <div class="row">
        <div class="col-md-8">
            <div class="card mb-3">
                <div class="card-body">
                    <div class="row">
                        <div class="col-md-6">
                            <strong>Cliente:</strong>
                            <p class="mb-1"><?= $q['customer_name'] ?> (<?= $q['customer_doc'] ?>)</p>
                            <p class="mb-1 text-muted"><i class="bi bi-telephone"></i> <?= $q['customer_celular'] ?></p>
                            <p class="mb-0 text-muted"><i class="bi bi-geo-alt"></i> <?= $q['customer_direccion'] ?></p>
                        </div>
                        <div class="col-md-6">
                            <strong>Vehículo:</strong>
                            <p class="mb-1"><?= $q['placa'] ?> - <?= $q['marca'] ?> <?= $q['modelo'] ?> (<?= $q['anio'] ?>)</p>
                            <p class="mb-1 text-muted">Color: <?= $q['color'] ?> | Tipo: <?= $q['vehicle_tipo'] ?></p>
                            <p class="mb-0 text-muted">Kilometraje: <?= number_format($q['kilometraje']) ?> km</p>
                        </div>
                    </div>
                </div>
            </div>

            <div class="card mb-3">
                <div class="card-header"><i class="bi bi-gear"></i> Servicios (<?= count($servicios) ?>)</div>
                <div class="card-body p-0">
                    <table class="table table-striped mb-0">
                        <thead>
                            <tr>
                                <th>Descripción</th>
                                <th style="width:100px">P. Original</th>
                                <th style="width:100px">P. Modificado</th>
                                <th style="width:100px">Subtotal</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($servicios as $d): ?>
                            <tr>
                                <td><?= $d['descripcion'] ?></td>
                                <td>S/ <?= number_format($d['precio_base'], 2) ?></td>
                                <td class="<?= ($d['precio_modificado'] && $d['precio_modificado'] != $d['precio_base']) ? 'text-success fw-bold' : '' ?>">
                                    <?= $d['precio_modificado'] ? 'S/ ' . number_format($d['precio_modificado'], 2) : '-' ?>
                                </td>
                                <td>S/ <?= number_format($d['subtotal'], 2) ?></td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <div class="card mb-3">
                <div class="card-header"><i class="bi bi-box-seam"></i> Repuestos (<?= count($repuestos) ?>)</div>
                <div class="card-body p-0">
                    <table class="table table-striped mb-0">
                        <thead>
                            <tr>
                                <th>Descripción</th>
                                <th style="width:60px">Cant.</th>
                                <th style="width:100px">P. Original</th>
                                <th style="width:100px">P. Modificado</th>
                                <th style="width:100px">Subtotal</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($repuestos as $d): ?>
                            <tr>
                                <td><?= $d['descripcion'] ?></td>
                                <td><?= $d['cantidad'] ?></td>
                                <td>S/ <?= number_format($d['precio_base'], 2) ?></td>
                                <td class="<?= ($d['precio_modificado'] && $d['precio_modificado'] != $d['precio_base']) ? 'text-success fw-bold' : '' ?>">
                                    <?= $d['precio_modificado'] ? 'S/ ' . number_format($d['precio_modificado'], 2) : '-' ?>
                                </td>
                                <td>S/ <?= number_format($d['subtotal'], 2) ?></td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <?php if (count($manuales) > 0): ?>
            <div class="card mb-3">
                <div class="card-header"><i class="bi bi-pencil-square"></i> Productos Manuales (<?= count($manuales) ?>)</div>
                <div class="card-body p-0">
                    <table class="table table-striped mb-0">
                        <thead>
                            <tr>
                                <th>Descripción</th>
                                <th style="width:60px">Cant.</th>
                                <th style="width:100px">P. Unit.</th>
                                <th style="width:100px">Subtotal</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($manuales as $d): ?>
                            <tr>
                                <td><?= $d['descripcion'] ?></td>
                                <td><?= $d['cantidad'] ?></td>
                                <td>S/ <?= number_format($d['precio_base'], 2) ?></td>
                                <td>S/ <?= number_format($d['subtotal'], 2) ?></td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
            <?php endif; ?>

            <?php if ($q['notas']): ?>
            <div class="card mb-3">
                <div class="card-header"><i class="bi bi-chat-dots"></i> Notas</div>
                <div class="card-body">
                    <p class="mb-0"><?= nl2br($q['notas']) ?></p>
                </div>
            </div>
            <?php endif; ?>

            <?php if (count($priceChanges) > 0): ?>
            <div class="card mb-3">
                <div class="card-header"><i class="bi bi-clock-history"></i> Historial de Cambios de Precio</div>
                <div class="card-body p-0">
                    <table class="table table-sm mb-0">
                        <thead>
                            <tr>
                                <th>Item</th>
                                <th>P. Anterior</th>
                                <th>P. Nuevo</th>
                                <th>Motivo</th>
                                <th>Usuario</th>
                                <th>Fecha</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($priceChanges as $pc): ?>
                            <tr>
                                <td><?= $pc['descripcion'] ?></td>
                                <td>S/ <?= number_format($pc['precio_anterior'], 2) ?></td>
                                <td class="text-success fw-bold">S/ <?= number_format($pc['precio_nuevo'], 2) ?></td>
                                <td><?= $pc['motivo'] ?></td>
                                <td><?= $pc['user_nombre'] . ' ' . $pc['user_apellidos'] ?></td>
                                <td><?= date('d/m/Y H:i', strtotime($pc['created_at'])) ?></td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
            <?php endif; ?>
        </div>

        <div class="col-md-4">
            <div class="card mb-3">
                <div class="card-header"><i class="bi bi-info-square"></i> Información</div>
                <div class="card-body">
                    <table class="table table-sm">
                        <tr><td>N° Cotización</td><td><strong><?= $q['numero'] ?></strong></td></tr>
                        <tr><td>Estado</td><td><span class="badge <?= $badge_class ?> badge-status"><?= $q['estado'] ?></span></td></tr>
                        <tr><td>Registrado por</td><td><?= $q['user_nombre'] . ' ' . $q['user_apellidos'] ?></td></tr>
                        <tr><td>Fecha Creación</td><td><?= date('d/m/Y H:i', strtotime($q['created_at'])) ?></td></tr>
                        <?php if ($q['updated_at'] != $q['created_at']): ?>
                        <tr><td>Última Actualización</td><td><?= date('d/m/Y H:i', strtotime($q['updated_at'])) ?></td></tr>
                        <?php endif; ?>
                    </table>
                </div>
            </div>

            <div class="card">
                <div class="card-header"><i class="bi bi-calculator"></i> Resumen de Totales</div>
                <div class="card-body">
                    <div class="d-flex justify-content-between mb-2">
                        <span>Servicios:</span>
                        <strong>S/ <?= number_format($q['total_servicios'], 2) ?></strong>
                    </div>
                    <div class="d-flex justify-content-between mb-2">
                        <span>Repuestos:</span>
                        <strong>S/ <?= number_format($q['total_repuestos'], 2) ?></strong>
                    </div>
                    <hr>
                    <div class="d-flex justify-content-between mb-2">
                        <span>Subtotal:</span>
                        <strong>S/ <?= number_format($q['subtotal'], 2) ?></strong>
                    </div>
                    <?php if ($q['descuento_global'] > 0): ?>
                    <div class="d-flex justify-content-between mb-2 text-danger">
                        <span>Descuento Global (<?= $q['tipo_descuento_global'] === 'porcentaje' ? $q['descuento_global'] . '%' : 'S/ ' . number_format($q['descuento_global'], 2) ?>):</span>
                        <strong>- S/ <?= number_format($q['descuento_global'], 2) ?></strong>
                    </div>
                    <?php if ($q['motivo_descuento_global']): ?>
                    <div class="text-muted small mb-2"><em><?= $q['motivo_descuento_global'] ?></em></div>
                    <?php endif; ?>
                    <?php endif; ?>
                    <hr>
                    <div class="d-flex justify-content-between mb-2 text-muted">
                        <span>IGV (18%):</span>
                        <strong>S/ <?= number_format($q['subtotal'] * 0.18, 2) ?></strong>
                    </div>
                    <div class="d-flex justify-content-between mb-2">
                        <span class="h5">Total:</span>
                        <strong class="h5 text-primary">S/ <?= number_format($q['total'], 2) ?></strong>
                    </div>
                    <?php if ($q['ahorro_cliente'] > 0): ?>
                    <div class="d-flex justify-content-between text-success">
                        <span><i class="bi bi-gift"></i> Ahorro del Cliente:</span>
                        <strong>S/ <?= number_format($q['ahorro_cliente'], 2) ?></strong>
                    </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
function enviarWhatsApp() {
    const celular = '<?= $q['customer_celular'] ?>';
    if (!celular) {
        Swal.fire('Aviso', 'El cliente no tiene celular registrado', 'warning');
        return;
    }
    const num = '<?= $q['numero'] ?>';
    const total = 'S/ <?= number_format($q['total'], 2) ?>';
    const cliente = '<?= $q['customer_name'] ?>';
    const msg = encodeURIComponent(`Hola *${cliente}*, su Cotización *${num}* ha sido generada. Total: ${total}. Atte. Taller El Mecánico`);
    window.open(`https://wa.me/51${celular}?text=${msg}`, '_blank');
}

function aprobarCotizacion(id) {
    Swal.fire({
        title: '¿Aprobar cotización?',
        text: 'Se generará una Orden de Trabajo con los datos de esta cotización',
        icon: 'question',
        showCancelButton: true,
        confirmButtonText: 'Sí, Aprobar y Generar OT',
        cancelButtonText: 'Cancelar'
    }).then((result) => {
        if (result.isConfirmed) {
            window.location.href = 'approve.php?id=' + id;
        }
    });
}

function rechazarCotizacion(id) {
    Swal.fire({
        title: '¿Rechazar cotización?',
        text: 'Ingrese el motivo del rechazo',
        icon: 'warning',
        input: 'textarea',
        inputPlaceholder: 'Motivo del rechazo...',
        inputAttributes: { rows: 3 },
        showCancelButton: true,
        confirmButtonText: 'Sí, Rechazar',
        cancelButtonText: 'Cancelar'
    }).then((result) => {
        if (result.isConfirmed) {
            $.ajax({
                url: 'save.php',
                method: 'POST',
                data: { action: 'rechazar', id: id, motivo_rechazo: result.value || 'Sin motivo' },
                dataType: 'json',
                success: function(res) {
                    if (res.success) {
                        Swal.fire('Rechazada', res.message, 'success').then(() => location.reload());
                    } else {
                        Swal.fire('Error', res.message, 'error');
                    }
                },
                error: function() {
                    Swal.fire('Error', 'Error de conexión', 'error');
                }
            });
        }
    });
}
</script>
<?php require_once '../../includes/footer.php'; ?>
