<?php
$page_title = 'Detalle del Cliente';
require_once '../../includes/header.php';

$db = getDB();

if (!isset($_GET['id'])) {
    header('Location: list.php');
    exit;
}

$stmt = $db->prepare("SELECT * FROM customers WHERE id = ? AND activo = 1");
$stmt->execute([$_GET['id']]);
$c = $stmt->fetch();

if (!$c) {
    $_SESSION['error'] = 'Cliente no encontrado';
    header('Location: list.php');
    exit;
}

$stmt = $db->prepare("SELECT * FROM vehicles WHERE customer_id = ? AND activo = 1 ORDER BY created_at DESC");
$stmt->execute([$c['id']]);
$vehicles = $stmt->fetchAll();

$stmt = $db->prepare("SELECT wo.*, v.placa, v.marca, v.modelo FROM work_orders wo LEFT JOIN vehicles v ON wo.vehicle_id = v.id WHERE wo.customer_id = ? ORDER BY wo.created_at DESC");
$stmt->execute([$c['id']]);
$orders = $stmt->fetchAll();

$stmt = $db->prepare("SELECT COALESCE(SUM(total), 0) FROM work_orders WHERE customer_id = ? AND estado IN ('FINALIZADO', 'ENTREGADO')");
$stmt->execute([$c['id']]);
$total_gastado = $stmt->fetchColumn();

$stmt = $db->prepare("SELECT COUNT(*) FROM work_orders WHERE customer_id = ?");
$stmt->execute([$c['id']]);
$total_visitas = $stmt->fetchColumn();

$stmt = $db->prepare("SELECT MAX(fecha_ingreso) FROM work_orders WHERE customer_id = ?");
$stmt->execute([$c['id']]);
$ultima_visita = $stmt->fetchColumn();
?>
<div class="fade-in">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h5 class="mb-0"><i class="bi bi-person-vcard"></i> <?= $c['razon_social'] ?: $c['nombres'] . ' ' . $c['apellidos'] ?></h5>
        <div class="d-flex gap-2">
            <a href="form.php?id=<?= $c['id'] ?>" class="btn btn-warning"><i class="bi bi-pencil"></i> Editar</a>
            <a href="list.php" class="btn btn-outline-secondary"><i class="bi bi-arrow-left"></i> Volver</a>
        </div>
    </div>

    <div class="row mb-4">
        <div class="col-md-3">
            <div class="stat-card bg-primary-gradient">
                <i class="bi bi-currency-dollar stat-icon"></i>
                <div class="stat-label">Total Gastado</div>
                <div class="stat-number">S/ <?= number_format($total_gastado, 2) ?></div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="stat-card bg-success-gradient">
                <i class="bi bi-car-front stat-icon"></i>
                <div class="stat-label">Vehículos</div>
                <div class="stat-number"><?= count($vehicles) ?></div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="stat-card bg-warning-gradient">
                <i class="bi bi-clock-history stat-icon"></i>
                <div class="stat-label">Visitas</div>
                <div class="stat-number"><?= $total_visitas ?></div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="stat-card bg-info-gradient">
                <i class="bi bi-calendar-check stat-icon"></i>
                <div class="stat-label">Última Visita</div>
                <div class="stat-number" style="font-size:18px"><?= $ultima_visita ? date('d/m/Y', strtotime($ultima_visita)) : '---' ?></div>
            </div>
        </div>
    </div>

    <div class="row">
        <div class="col-md-6">
            <div class="card">
                <div class="card-header"><i class="bi bi-person-lines-fill"></i> Datos Personales</div>
                <div class="card-body">
                    <table class="table table-sm table-borderless">
                        <tr>
                            <td class="fw-semibold" style="width:140px">Tipo Doc.</td>
                            <td><span class="badge bg-secondary"><?= $c['tipo_documento'] ?></span></td>
                        </tr>
                        <tr>
                            <td class="fw-semibold">N° Documento</td>
                            <td><?= $c['numero_documento'] ?></td>
                        </tr>
                        <?php if ($c['nombres'] || $c['apellidos']): ?>
                        <tr>
                            <td class="fw-semibold">Nombre</td>
                            <td><?= $c['nombres'] . ' ' . $c['apellidos'] ?></td>
                        </tr>
                        <?php endif; ?>
                        <?php if ($c['razon_social']): ?>
                        <tr>
                            <td class="fw-semibold">Razón Social</td>
                            <td><?= $c['razon_social'] ?></td>
                        </tr>
                        <?php endif; ?>
                        <?php if ($c['direccion']): ?>
                        <tr>
                            <td class="fw-semibold">Dirección</td>
                            <td><?= $c['direccion'] ?></td>
                        </tr>
                        <?php endif; ?>
                        <?php if ($c['direccion_referencia']): ?>
                        <tr>
                            <td class="fw-semibold">Referencia</td>
                            <td><?= $c['direccion_referencia'] ?></td>
                        </tr>
                        <?php endif; ?>
                        <?php if ($c['celular']): ?>
                        <tr>
                            <td class="fw-semibold">Celular</td>
                            <td><?= $c['celular'] ?></td>
                        </tr>
                        <?php endif; ?>
                        <?php if ($c['email']): ?>
                        <tr>
                            <td class="fw-semibold">Email</td>
                            <td><?= $c['email'] ?></td>
                        </tr>
                        <?php endif; ?>
                        <?php if ($c['distrito'] || $c['provincia'] || $c['departamento']): ?>
                        <tr>
                            <td class="fw-semibold">Ubicación</td>
                            <td><?= implode(', ', array_filter([$c['distrito'], $c['provincia'], $c['departamento']])) ?></td>
                        </tr>
                        <?php endif; ?>
                        <tr>
                            <td class="fw-semibold">Estado SUNAT</td>
                            <td>
                                <?php if ($c['estado_sunat'] == 'ACTIVO'): ?>
                                    <span class="badge bg-success">Activo</span>
                                <?php elseif ($c['estado_sunat']): ?>
                                    <span class="badge bg-warning text-dark"><?= $c['estado_sunat'] ?></span>
                                <?php else: ?>
                                    <span class="badge bg-secondary">No consultado</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                        <tr>
                            <td class="fw-semibold">Registrado</td>
                            <td><?= date('d/m/Y H:i', strtotime($c['created_at'])) ?></td>
                        </tr>
                    </table>
                </div>
            </div>
        </div>

        <div class="col-md-6">
            <div class="card">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <span><i class="bi bi-car-front"></i> Vehículos</span>
                    <button class="btn btn-sm btn-primary" data-bs-toggle="modal" data-bs-target="#vehicleModal"><i class="bi bi-plus-circle"></i> Agregar</button>
                </div>
                <div class="card-body p-0">
                    <?php if (count($vehicles) > 0): ?>
                    <div class="table-responsive">
                        <table class="table table-hover mb-0">
                            <thead>
                                <tr>
                                    <th>Placa</th>
                                    <th>Marca</th>
                                    <th>Modelo</th>
                                    <th>Año</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($vehicles as $v): ?>
                                <tr>
                                    <td><strong><?= $v['placa'] ?></strong></td>
                                    <td><?= $v['marca'] ?></td>
                                    <td><?= $v['modelo'] ?></td>
                                    <td><?= $v['anio'] ?></td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                    <?php else: ?>
                    <div class="text-center text-muted py-4">No tiene vehículos registrados</div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    <div class="card mt-3">
        <div class="card-header"><i class="bi bi-clock-history"></i> Historial de Servicios</div>
        <div class="card-body">
            <?php if (count($orders) > 0): ?>
            <table class="table datatable table-hover">
                <thead>
                    <tr>
                        <th>OT</th>
                        <th>Fecha Ingreso</th>
                        <th>Vehículo</th>
                        <th>Estado</th>
                        <th>Total</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($orders as $o):
                    ?>
                    <tr>
                        <td><strong>#<?= $o['numero'] ?></strong></td>
                        <td><?= date('d/m/Y', strtotime($o['fecha_ingreso'])) ?></td>
                        <td><?= $o['marca'] ? $o['marca'] . ' ' . $o['modelo'] . ' - ' . $o['placa'] : '---' ?></td>
                        <td>
                            <?php
                            $badge = match($o['estado']) {
                                'PENDIENTE' => 'bg-secondary',
                                'EN_PROCESO' => 'bg-primary',
                                'FINALIZADO' => 'bg-success',
                                'ENTREGADO' => 'bg-info',
                                default => 'bg-secondary'
                            };
                            ?>
                            <span class="badge <?= $badge ?>"><?= $o['estado'] ?></span>
                        </td>
                        <td>S/ <?= number_format($o['total'], 2) ?></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
            <?php else: ?>
            <div class="text-center text-muted py-4">No tiene servicios registrados</div>
            <?php endif; ?>
        </div>
    </div>
</div>

<div class="modal fade" id="vehicleModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <form method="POST" action="../../modules/vehicles/save.php">
                <div class="modal-header">
                    <h5 class="modal-title"><i class="bi bi-car-front"></i> Agregar Vehículo</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <input type="hidden" name="customer_id" value="<?= $c['id'] ?>">
                    <div class="mb-3">
                        <label class="form-label">Placa</label>
                        <input type="text" name="placa" class="form-control text-uppercase" required>
                    </div>
                    <div class="row mb-3">
                        <div class="col-md-6">
                            <label class="form-label">Marca</label>
                            <input type="text" name="marca" class="form-control" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Modelo</label>
                            <input type="text" name="modelo" class="form-control" required>
                        </div>
                    </div>
                    <div class="row mb-3">
                        <div class="col-md-4">
                            <label class="form-label">Año</label>
                            <input type="number" name="anio" class="form-control">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Color</label>
                            <input type="text" name="color" class="form-control">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Tipo</label>
                            <select name="tipo" class="form-select">
                                <option value="Moto">Moto</option>
                                <option value="Auto">Auto</option>
                                <option value="Motokar">Motokar</option>
                            </select>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancelar</button>
                    <button type="submit" class="btn btn-primary"><i class="bi bi-floppy"></i> Guardar</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
$(document).ready(function() {
    $('.datatable').DataTable({
        language: { url: '//cdn.datatables.net/plug-ins/1.13.6/i18n/es-ES.json' },
        pageLength: 25,
        order: []
    });
});
</script>
<?php require_once '../../includes/footer.php'; ?>
