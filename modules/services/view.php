<?php
$page_title = 'Detalle de Orden de Trabajo';
require_once '../../includes/header.php';

$db = getDB();
$id = $_GET['id'] ?? 0;

$stmt = $db->prepare("SELECT wo.*, 
        COALESCE(c.razon_social, CONCAT(c.nombres, ' ', c.apellidos)) AS customer_name,
        c.celular AS customer_celular, c.direccion AS customer_direccion,
        c.numero_documento AS customer_doc,
        v.placa, v.marca, v.modelo, v.anio, v.color, v.tipo AS vehicle_tipo, v.kilometraje,
        u.nombre AS user_nombre, u.apellidos AS user_apellidos,
        m.nombre AS mecanico_nombre, m.apellidos AS mecanico_apellidos,
        a.nombre AS ayudante_nombre, a.apellidos AS ayudante_apellidos
        FROM work_orders wo
        LEFT JOIN customers c ON wo.customer_id = c.id AND c.activo = 1
        LEFT JOIN vehicles v ON wo.vehicle_id = v.id AND v.activo = 1
        LEFT JOIN users u ON wo.user_id = u.id
        LEFT JOIN users m ON wo.mecanico_id = m.id
        LEFT JOIN users a ON wo.ayudante_id = a.id
        WHERE wo.id = ?");
$stmt->execute([$id]);
$wo = $stmt->fetch();

if (!$wo) {
    $_SESSION['error'] = 'Orden de trabajo no encontrada';
    header('Location: list.php');
    exit;
}

$stmt = $db->prepare("SELECT * FROM work_order_details WHERE work_order_id = ? ORDER BY id");
$stmt->execute([$id]);
$detalles = $stmt->fetchAll();

$user = getCurrentUser();

$badge_class = match($wo['estado']) {
    'PENDIENTE' => 'bg-warning text-dark',
    'EN_PROCESO' => 'bg-info',
    'FINALIZADO' => 'bg-success',
    'ENTREGADO' => 'bg-secondary',
    default => 'bg-secondary'
};
$estado_label = match($wo['estado']) {
    'PENDIENTE' => 'Pendiente',
    'EN_PROCESO' => 'En Proceso',
    'FINALIZADO' => 'Finalizado',
    'ENTREGADO' => 'Entregado',
    default => $wo['estado']
};
$prioridad_class = match($wo['prioridad']) {
    'Normal' => 'bg-success',
    'Urgente' => 'bg-danger',
    'Alta' => 'bg-warning text-dark',
    default => 'bg-secondary'
};

$servicios = array_filter($detalles, fn($d) => $d['tipo'] === 'SERVICIO');
$repuestos = array_filter($detalles, fn($d) => in_array($d['tipo'], ['REPUESTO', 'MANUAL']));
?>
<div class="fade-in">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h5 class="mb-0"><i class="bi bi-wrench"></i> OT <?= $wo['numero'] ?></h5>
        <div class="d-flex gap-2">
            <a href="list.php" class="btn btn-outline-secondary"><i class="bi bi-arrow-left"></i> Volver</a>
            <?php if ($wo['estado'] !== 'ENTREGADO'): ?>
            <a href="form.php?id=<?= $wo['id'] ?>" class="btn btn-warning"><i class="bi bi-pencil"></i> Editar</a>
            <?php endif; ?>
            <?php if ($wo['estado'] === 'PENDIENTE' && $user['rol'] !== 'cajera'): ?>
            <button class="btn btn-primary" onclick="cambiarEstado('EN_PROCESO')"><i class="bi bi-play-fill"></i> Iniciar</button>
            <?php endif; ?>
            <?php if ($wo['estado'] === 'EN_PROCESO' && $user['rol'] !== 'cajera'): ?>
            <button class="btn btn-success" onclick="cambiarEstado('FINALIZADO')"><i class="bi bi-check-all"></i> Completar Servicio</button>
            <?php endif; ?>
            <?php if ($wo['estado'] === 'FINALIZADO'): ?>
            <button class="btn btn-info" onclick="cambiarEstado('ENTREGADO')"><i class="bi bi-truck"></i> Entregar</button>
            <button class="btn btn-success" onclick="facturar()"><i class="bi bi-receipt"></i> Facturar</button>
            <?php endif; ?>
        </div>
    </div>

    <div class="row">
        <div class="col-md-8">
            <div class="card mb-3">
                <div class="card-body">
                    <div class="row">
                        <div class="col-md-6">
                            <strong>Cliente:</strong>
                            <p class="mb-1"><?= $wo['customer_name'] ?> (<?= $wo['customer_doc'] ?>)</p>
                            <p class="mb-1 text-muted"><i class="bi bi-telephone"></i> <?= $wo['customer_celular'] ?></p>
                            <p class="mb-0 text-muted"><i class="bi bi-geo-alt"></i> <?= $wo['customer_direccion'] ?></p>
                        </div>
                        <div class="col-md-6">
                            <strong>Vehículo:</strong>
                            <p class="mb-1"><?= $wo['placa'] ?> - <?= $wo['marca'] ?> <?= $wo['modelo'] ?> (<?= $wo['anio'] ?>)</p>
                            <p class="mb-1 text-muted">Color: <?= $wo['color'] ?> | Tipo: <?= $wo['vehicle_tipo'] ?></p>
                            <p class="mb-0 text-muted">Kilometraje: <?= number_format($wo['kilometraje']) ?> km</p>
                        </div>
                    </div>
                </div>
            </div>

            <div class="card mb-3">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <span><i class="bi bi-gear"></i> Servicios (<?= count($servicios) ?>)</span>
                </div>
                <div class="card-body p-0">
                    <table class="table table-striped mb-0">
                        <thead>
                            <tr>
                                <th>Descripción</th>
                                <th style="width:100px">P. Unit.</th>
                                <th style="width:100px">Subtotal</th>
                                <th style="width:150px">Progreso</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($servicios as $d): ?>
                            <tr>
                                <td><?= $d['descripcion'] ?></td>
                                <td>S/ <?= number_format($d['precio_unitario'], 2) ?></td>
                                <td>S/ <?= number_format($d['subtotal'], 2) ?></td>
                                <td>
                                    <div class="d-flex align-items-center gap-2">
                                        <div class="progress flex-grow-1" style="height:6px">
                                            <div class="progress-bar <?= $d['progreso'] >= 100 ? 'bg-success' : 'bg-primary' ?>" style="width:<?= $d['progreso'] ?>%"></div>
                                        </div>
                                        <small><?= $d['progreso'] ?>%</small>
                                        <?php if ($wo['estado'] === 'EN_PROCESO'): ?>
                                        <button class="btn btn-sm btn-outline-primary" onclick="updateDetalleProgreso(<?= $d['id'] ?>)"><i class="bi bi-arrow-up"></i></button>
                                        <?php endif; ?>
                                    </div>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <div class="card mb-3">
                <div class="card-header"><span><i class="bi bi-box-seam"></i> Repuestos y Materiales (<?= count($repuestos) ?>)</span></div>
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
                            <?php foreach ($repuestos as $d): ?>
                            <tr>
                                <td><?= $d['descripcion'] ?></td>
                                <td><?= $d['cantidad'] ?></td>
                                <td>S/ <?= number_format($d['precio_unitario'], 2) ?></td>
                                <td>S/ <?= number_format($d['subtotal'], 2) ?></td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <?php if ($wo['observaciones']): ?>
            <div class="card mb-3">
                <div class="card-header"><i class="bi bi-chat-dots"></i> Observaciones</div>
                <div class="card-body">
                    <p class="mb-0"><?= nl2br($wo['observaciones']) ?></p>
                </div>
            </div>
            <?php endif; ?>
        </div>

        <div class="col-md-4">
            <div class="card mb-3">
                <div class="card-header"><i class="bi bi-info-square"></i> Información</div>
                <div class="card-body">
                    <table class="table table-sm">
                        <tr><td>N° OT</td><td><strong><?= $wo['numero'] ?></strong></td></tr>
                        <tr><td>Estado</td><td><span class="badge <?= $badge_class ?> badge-status"><?= $estado_label ?></span></td></tr>
                        <tr><td>Prioridad</td><td><span class="badge <?= $prioridad_class ?>"><?= $wo['prioridad'] ?></span></td></tr>
                        <tr><td>Progreso</td>
                            <td>
                                <div class="d-flex align-items-center gap-2">
                                    <div class="progress flex-grow-1" style="height:8px">
                                        <div class="progress-bar <?= $wo['progreso'] >= 100 ? 'bg-success' : 'bg-primary' ?>" style="width:<?= $wo['progreso'] ?>%"></div>
                                    </div>
                                    <small><?= $wo['progreso'] ?>%</small>
                                </div>
                            </td>
                        </tr>
                        <tr><td>Mecánico</td><td><?= $wo['mecanico_nombre'] ? $wo['mecanico_nombre'] . ' ' . $wo['mecanico_apellidos'] : '-' ?></td></tr>
                        <tr><td>Ayudante</td><td><?= $wo['ayudante_nombre'] ? $wo['ayudante_nombre'] . ' ' . $wo['ayudante_apellidos'] : '-' ?></td></tr>
                        <tr><td>Fecha Ingreso</td><td><?= date('d/m/Y H:i', strtotime($wo['fecha_ingreso'])) ?></td></tr>
                        <tr><td>Fecha Estimada</td><td><?= $wo['fecha_estimada'] ? date('d/m/Y', strtotime($wo['fecha_estimada'])) : '-' ?></td></tr>
                        <tr><td>Registrado por</td><td><?= $wo['user_nombre'] . ' ' . $wo['user_apellidos'] ?></td></tr>
                    </table>
                </div>
            </div>

            <div class="card">
                <div class="card-header"><i class="bi bi-calculator"></i> Totales</div>
                <div class="card-body">
                    <div class="d-flex justify-content-between mb-2">
                        <span>Servicios:</span>
                        <strong>S/ <?= number_format($wo['total_servicios'], 2) ?></strong>
                    </div>
                    <div class="d-flex justify-content-between mb-2">
                        <span>Repuestos:</span>
                        <strong>S/ <?= number_format($wo['total_repuestos'], 2) ?></strong>
                    </div>
                    <hr>
                    <div class="d-flex justify-content-between mb-2">
                        <span>Subtotal:</span>
                        <strong>S/ <?= number_format($wo['subtotal'], 2) ?></strong>
                    </div>
                    <?php if ($wo['descuento'] > 0): ?>
                    <div class="d-flex justify-content-between mb-2 text-danger">
                        <span>Descuento:</span>
                        <strong>- S/ <?= number_format($wo['descuento'], 2) ?></strong>
                    </div>
                    <?php endif; ?>
                    <div class="d-flex justify-content-between mb-2">
                        <span>IGV (18%):</span>
                        <strong>S/ <?= number_format(($wo['total'] - $wo['subtotal'] + $wo['descuento']), 2) ?></strong>
                    </div>
                    <hr>
                    <div class="d-flex justify-content-between">
                        <span class="h5">Total:</span>
                        <strong class="h5 text-primary">S/ <?= number_format($wo['total'], 2) ?></strong>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
function cambiarEstado(estado) {
    const labels = { 'EN_PROCESO': 'iniciar', 'FINALIZADO': 'completar', 'ENTREGADO': 'entregar' };
    Swal.fire({
        title: '¿Estás seguro?',
        text: `¿Deseas ${labels[estado] || 'cambiar estado'} esta orden de trabajo?`,
        icon: 'question',
        showCancelButton: true,
        confirmButtonText: 'Sí, ' + (labels[estado] || 'cambiar'),
        cancelButtonText: 'Cancelar',
        input: 'textarea',
        inputPlaceholder: 'Observaciones (opcional)',
        inputAttributes: { rows: 3 }
    }).then((result) => {
        if (result.isConfirmed) {
            $.ajax({
                url: 'update_status.php',
                method: 'POST',
                data: {
                    id: <?= $wo['id'] ?>,
                    estado: estado,
                    progreso: estado === 'FINALIZADO' ? 100 : (estado === 'ENTREGADO' ? 100 : 50),
                    observaciones: result.value || ''
                },
                dataType: 'json',
                success: function(res) {
                    if (res.success) {
                        Swal.fire('Éxito', res.message, 'success').then(() => location.reload());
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

function updateDetalleProgreso(detalleId) {
    Swal.fire({
        title: 'Actualizar progreso',
        input: 'range',
        inputAttributes: { min: 0, max: 100, step: 10 },
        inputValue: 50,
        showCancelButton: true,
        confirmButtonText: 'Actualizar',
        cancelButtonText: 'Cancelar'
    }).then((result) => {
        if (result.isConfirmed) {
            $.ajax({
                url: 'update_status.php',
                method: 'POST',
                data: {
                    action: 'update_detalle_progreso',
                    detalle_id: detalleId,
                    progreso: result.value,
                    work_order_id: <?= $wo['id'] ?>
                },
                dataType: 'json',
                success: function(res) {
                    if (res.success) {
                        Swal.fire('Éxito', res.message, 'success').then(() => location.reload());
                    } else {
                        Swal.fire('Error', res.message, 'error');
                    }
                }
            });
        }
    });
}

function facturar() {
    window.location.href = '../invoicing/form.php?work_order_id=<?= $wo['id'] ?>';
}
</script>
<?php require_once '../../includes/footer.php'; ?>
