<?php
$page_title = 'Detalle del Vehículo';
require_once '../../includes/header.php';

$db = getDB();

if (!isset($_GET['id'])) {
    header('Location: list.php');
    exit;
}

$stmt = $db->prepare("SELECT v.*, 
        COALESCE(c.razon_social, CONCAT(c.nombres, ' ', c.apellidos)) AS customer_name,
        c.celular AS customer_celular,
        c.numero_documento AS customer_doc,
        c.direccion AS customer_direccion
        FROM vehicles v 
        LEFT JOIN customers c ON v.customer_id = c.id AND c.activo = 1
        WHERE v.id = ? AND v.activo = 1");
$stmt->execute([$_GET['id']]);
$v = $stmt->fetch();

if (!$v) {
    $_SESSION['error'] = 'Vehículo no encontrado';
    header('Location: list.php');
    exit;
}

$stmt = $db->prepare("SELECT * FROM work_orders WHERE vehicle_id = ? ORDER BY created_at DESC");
$stmt->execute([$v['id']]);
$orders = $stmt->fetchAll();

$stmt = $db->prepare("SELECT COUNT(*) FROM work_orders WHERE vehicle_id = ? AND estado IN ('FINALIZADO', 'ENTREGADO')");
$stmt->execute([$v['id']]);
$service_count = $stmt->fetchColumn();

$stmt = $db->prepare("SELECT MAX(fecha_ingreso) FROM work_orders WHERE vehicle_id = ? AND estado IN ('FINALIZADO', 'ENTREGADO')");
$stmt->execute([$v['id']]);
$last_service = $stmt->fetchColumn();

$next_maintenance = $last_service ? date('d/m/Y', strtotime($last_service . ' +3 months')) : '---';

$stmt = $db->prepare("SELECT SUM(total) FROM work_orders WHERE vehicle_id = ? AND estado IN ('FINALIZADO', 'ENTREGADO')");
$stmt->execute([$v['id']]);
$total_spent = $stmt->fetchColumn() ?: 0;
?>
<div class="fade-in">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h5 class="mb-0"><i class="bi bi-car-front"></i> <?= $v['marca'] ?> <?= $v['modelo'] ?> - <span class="text-uppercase"><?= $v['placa'] ?></span></h5>
        <div class="d-flex gap-2">
            <a href="form.php?id=<?= $v['id'] ?>" class="btn btn-warning"><i class="bi bi-pencil"></i> Editar</a>
            <a href="list.php" class="btn btn-outline-secondary"><i class="bi bi-arrow-left"></i> Volver</a>
        </div>
    </div>

    <div class="row mb-4">
        <div class="col-md-3">
            <div class="stat-card bg-primary-gradient">
                <i class="bi bi-tools stat-icon"></i>
                <div class="stat-label">Servicios Realizados</div>
                <div class="stat-number"><?= $service_count ?></div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="stat-card bg-success-gradient">
                <i class="bi bi-currency-dollar stat-icon"></i>
                <div class="stat-label">Total Invertido</div>
                <div class="stat-number">S/ <?= number_format($total_spent, 2) ?></div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="stat-card bg-info-gradient">
                <i class="bi bi-calendar-check stat-icon"></i>
                <div class="stat-label">Último Servicio</div>
                <div class="stat-number" style="font-size:18px"><?= $last_service ? date('d/m/Y', strtotime($last_service)) : '---' ?></div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="stat-card bg-warning-gradient">
                <i class="bi bi-clock-fill stat-icon"></i>
                <div class="stat-label">Próximo Mantenimiento</div>
                <div class="stat-number" style="font-size:18px"><?= $next_maintenance ?></div>
            </div>
        </div>
    </div>

    <div class="row">
        <div class="col-md-6">
            <div class="card">
                <div class="card-header"><i class="bi bi-info-circle"></i> Ficha Técnica</div>
                <div class="card-body">
                    <table class="table table-sm table-borderless">
                        <tr>
                            <td class="fw-semibold" style="width:140px">Placa</td>
                            <td><span class="badge bg-dark text-uppercase" style="font-size:14px"><?= $v['placa'] ?></span></td>
                        </tr>
                        <tr>
                            <td class="fw-semibold">Marca</td>
                            <td><?= $v['marca'] ?></td>
                        </tr>
                        <tr>
                            <td class="fw-semibold">Modelo</td>
                            <td><?= $v['modelo'] ?></td>
                        </tr>
                        <tr>
                            <td class="fw-semibold">Año</td>
                            <td><?= $v['anio'] ?></td>
                        </tr>
                        <tr>
                            <td class="fw-semibold">Color</td>
                            <td><span class="badge" style="background:<?= $v['color'] ?>;color:#fff"><?= $v['color'] ?></span></td>
                        </tr>
                        <tr>
                            <td class="fw-semibold">Tipo</td>
                            <td><span class="badge bg-info"><?= $v['tipo'] ?></span></td>
                        </tr>
                        <tr>
                            <td class="fw-semibold">Cilindrada</td>
                            <td><?= $v['cilindrada'] ? $v['cilindrada'] . ' cc' : '---' ?></td>
                        </tr>
                        <tr>
                            <td class="fw-semibold">N° Motor</td>
                            <td><?= $v['num_motor'] ?: '---' ?></td>
                        </tr>
                        <tr>
                            <td class="fw-semibold">N° Chasis</td>
                            <td><?= $v['num_chasis'] ?: '---' ?></td>
                        </tr>
                        <tr>
                            <td class="fw-semibold">Kilometraje</td>
                            <td><?= number_format($v['kilometraje'], 0) ?> km</td>
                        </tr>
                        <tr>
                            <td class="fw-semibold">Registrado</td>
                            <td><?= date('d/m/Y H:i', strtotime($v['created_at'])) ?></td>
                        </tr>
                    </table>
                </div>
            </div>
        </div>

        <div class="col-md-6">
            <div class="card">
                <div class="card-header"><i class="bi bi-person-badge"></i> Datos del Propietario</div>
                <div class="card-body">
                    <table class="table table-sm table-borderless">
                        <tr>
                            <td class="fw-semibold" style="width:140px">Nombre</td>
                            <td><?= $v['customer_name'] ?></td>
                        </tr>
                        <tr>
                            <td class="fw-semibold">N° Documento</td>
                            <td><?= $v['customer_doc'] ?></td>
                        </tr>
                        <tr>
                            <td class="fw-semibold">Celular</td>
                            <td><?= $v['customer_celular'] ?: '---' ?></td>
                        </tr>
                        <tr>
                            <td class="fw-semibold">Dirección</td>
                            <td><?= $v['customer_direccion'] ?: '---' ?></td>
                        </tr>
                    </table>
                    <a href="../customers/history.php?id=<?= $v['customer_id'] ?>" class="btn btn-outline-primary btn-sm mt-2"><i class="bi bi-person-vcard"></i> Ver ficha del cliente</a>
                </div>
            </div>

            <div class="card mt-3">
                <div class="card-header"><i class="bi bi-clock-fill"></i> Próximo Mantenimiento Sugerido</div>
                <div class="card-body">
                    <?php if ($last_service): ?>
                    <div class="text-center py-2">
                        <i class="bi bi-calendar-event" style="font-size:2rem;color:var(--bs-warning)"></i>
                        <h6 class="mt-2">Fecha sugerida: <strong><?= $next_maintenance ?></strong></h6>
                        <p class="text-muted mb-0 small">(3 meses después del último servicio: <?= date('d/m/Y', strtotime($last_service)) ?>)</p>
                    </div>
                    <?php else: ?>
                    <div class="text-center text-muted py-3">No hay servicios previos para calcular el próximo mantenimiento</div>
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
                        <th>Estado</th>
                        <th>Servicios Realizados</th>
                        <th>Repuestos Usados</th>
                        <th>Total</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($orders as $o):
                        $stmt = $db->prepare("SELECT s.nombre FROM work_order_details wod JOIN services s ON wod.service_id = s.id WHERE wod.work_order_id = ?");
                        $stmt->execute([$o['id']]);
                        $services_list = $stmt->fetchAll(PDO::FETCH_COLUMN);

                        $stmt = $db->prepare("SELECT p.nombre, wop.cantidad, wop.precio_unitario FROM work_order_parts wop JOIN parts p ON wop.part_id = p.id WHERE wop.work_order_id = ?");
                        $stmt->execute([$o['id']]);
                        $parts_list = $stmt->fetchAll();
                    ?>
                    <tr>
                        <td><strong>#<?= $o['numero'] ?></strong></td>
                        <td><?= date('d/m/Y', strtotime($o['fecha_ingreso'])) ?></td>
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
                            <span class="badge <?= $badge ?>"><?= str_replace('_', ' ', $o['estado']) ?></span>
                        </td>
                        <td>
                            <?php if (count($services_list) > 0): ?>
                                <ul class="list-unstyled mb-0 small">
                                <?php foreach ($services_list as $sn): ?>
                                    <li><i class="bi bi-check2 text-success"></i> <?= $sn ?></li>
                                <?php endforeach; ?>
                                </ul>
                            <?php else: ?>
                                <span class="text-muted">---</span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <?php if (count($parts_list) > 0): ?>
                                <ul class="list-unstyled mb-0 small">
                                <?php foreach ($parts_list as $p): ?>
                                    <li><i class="bi bi-gear text-warning"></i> <?= $p['nombre'] ?> x<?= $p['cantidad'] ?> (S/ <?= number_format($p['precio_unitario'], 2) ?>)</li>
                                <?php endforeach; ?>
                                </ul>
                            <?php else: ?>
                                <span class="text-muted">---</span>
                            <?php endif; ?>
                        </td>
                        <td class="fw-semibold">S/ <?= number_format($o['total'], 2) ?></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
            <?php else: ?>
            <div class="text-center text-muted py-4">
                <i class="bi bi-inbox" style="font-size:2rem"></i>
                <p class="mt-2">Este vehículo no tiene servicios registrados</p>
            </div>
            <?php endif; ?>
        </div>
    </div>
</div>
<?php require_once '../../includes/footer.php'; ?>
