<?php
$page_title = 'Producción del Mecánico';
require_once '../../includes/header.php';

$db = getDB();
$id = $_GET['id'] ?? 0;

$stmt = $db->prepare("SELECT * FROM users WHERE id = ? AND rol IN ('mecanico','ayudante')");
$stmt->execute([$id]);
$worker = $stmt->fetch();

if (!$worker) {
    $_SESSION['error'] = 'Trabajador no encontrado';
    header('Location: list.php');
    exit;
}

$fecha_desde = $_GET['desde'] ?? date('Y-m-01');
$fecha_hasta = $_GET['hasta'] ?? date('Y-m-d');

$cargo = $worker['rol'] == 'mecanico' ? 'Mecánico' : 'Ayudante';
$id_field = $worker['rol'] == 'mecanico' ? 'mecanico_id' : 'ayudante_id';

$hoy = date('Y-m-d');

$servicios_hoy = $db->prepare("SELECT COUNT(*) FROM work_orders WHERE $id_field = ? AND DATE(fecha_ingreso) = ? AND estado IN ('FINALIZADO','ENTREGADO','EN_PROCESO')");
$servicios_hoy->execute([$id, $hoy]);
$servicios_hoy_count = $servicios_hoy->fetchColumn();

$servicios_mes = $db->prepare("SELECT COUNT(*) FROM work_orders WHERE $id_field = ? AND MONTH(fecha_ingreso) = MONTH(CURDATE()) AND YEAR(fecha_ingreso) = YEAR(CURDATE()) AND estado IN ('FINALIZADO','ENTREGADO')");
$servicios_mes->execute([$id]);
$servicios_mes_count = $servicios_mes->fetchColumn();

$ingresos_mes = $db->prepare("SELECT COALESCE(SUM(total), 0) FROM work_orders WHERE $id_field = ? AND MONTH(fecha_ingreso) = MONTH(CURDATE()) AND YEAR(fecha_ingreso) = YEAR(CURDATE()) AND estado IN ('FINALIZADO','ENTREGADO')");
$ingresos_mes->execute([$id]);
$ingresos_mes_total = $ingresos_mes->fetchColumn();

$comision_estimada = $ingresos_mes_total * ($worker['comision'] / 100);

$daily_sql = "SELECT DATE(fecha_ingreso) as fecha,
    COUNT(*) as servicios,
    COUNT(DISTINCT id) as ot_count,
    SUM(total) as ingresos
    FROM work_orders
    WHERE $id_field = ? AND DATE(fecha_ingreso) BETWEEN ? AND ? AND estado IN ('FINALIZADO','ENTREGADO')
    GROUP BY DATE(fecha_ingreso)
    ORDER BY fecha DESC";
$daily_stmt = $db->prepare($daily_sql);
$daily_stmt->execute([$id, $fecha_desde, $fecha_hasta]);
$daily = $daily_stmt->fetchAll();

$vehicles_sql = "SELECT wo.numero, wo.fecha_ingreso, wo.estado, wo.total,
    v.placa, v.marca, v.modelo, v.tipo,
    COALESCE(c.razon_social, CONCAT(c.nombres, ' ', c.apellidos)) AS customer_name
    FROM work_orders wo
    LEFT JOIN vehicles v ON wo.vehicle_id = v.id
    LEFT JOIN customers c ON wo.customer_id = c.id
    WHERE wo.$id_field = ? AND DATE(wo.fecha_ingreso) BETWEEN ? AND ?
    ORDER BY wo.fecha_ingreso DESC";
$vehicles_stmt = $db->prepare($vehicles_sql);
$vehicles_stmt->execute([$id, $fecha_desde, $fecha_hasta]);
$vehicles = $vehicles_stmt->fetchAll();

$ranking_sql = "SELECT u.id,
    COALESCE(SUM(wo.total), 0) as total_ingresos,
    RANK() OVER (ORDER BY COALESCE(SUM(wo.total), 0) DESC) as posicion
    FROM users u
    LEFT JOIN work_orders wo ON ($id_field = u.id AND MONTH(wo.fecha_ingreso) = MONTH(CURDATE()) AND YEAR(wo.fecha_ingreso) = YEAR(CURDATE()) AND wo.estado IN ('FINALIZADO','ENTREGADO'))
    WHERE u.rol IN ('mecanico','ayudante') AND u.activo = 1
    GROUP BY u.id";
$ranking_stmt = $db->query($ranking_sql);
$ranking = $ranking_stmt->fetchAll();
$posicion = '-';
foreach ($ranking as $r) {
    if ($r['id'] == $id) {
        $posicion = $r['posicion'];
        break;
    }
}

$total_ingresos_periodo = array_sum(array_column($daily, 'ingresos'));
$total_ots = count($daily);
?>
<div class="fade-in">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h5 class="mb-0"><i class="bi bi-person-gear"></i> Producción: <?= $worker['nombre'] . ' ' . $worker['apellidos'] ?></h5>
        <div>
            <span class="badge bg-secondary me-1"><?= $cargo ?></span>
            <span class="badge bg-info me-1"><?= $worker['especialidad'] ?></span>
            <a href="list.php" class="btn btn-outline-secondary"><i class="bi bi-arrow-left"></i> Volver</a>
        </div>
    </div>

    <div class="row g-3 mb-4">
        <div class="col-md-3">
            <div class="card text-bg-primary">
                <div class="card-body">
                    <h6 class="card-title"><i class="bi bi-calendar-day"></i> Servicios Hoy</h6>
                    <h3><?= $servicios_hoy_count ?></h3>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card text-bg-success">
                <div class="card-body">
                    <h6 class="card-title"><i class="bi bi-calendar-month"></i> Servicios del Mes</h6>
                    <h3><?= $servicios_mes_count ?></h3>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card text-bg-warning">
                <div class="card-body">
                    <h6 class="card-title"><i class="bi bi-cash-coin"></i> Ingresos Generados</h6>
                    <h3>S/ <?= number_format($ingresos_mes_total, 2) ?></h3>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card text-bg-info">
                <div class="card-body">
                    <h6 class="card-title"><i class="bi bi-piggy-bank"></i> Comisión Estimada</h6>
                    <h3>S/ <?= number_format($comision_estimada, 2) ?></h3>
                    <small class="opacity-75"><?= number_format($worker['comision'], 1) ?>% de S/ <?= number_format($ingresos_mes_total, 2) ?></small>
                </div>
            </div>
        </div>
    </div>

    <div class="card mb-4">
        <div class="card-body py-2">
            <form method="GET" class="row g-2 align-items-center">
                <input type="hidden" name="id" value="<?= $id ?>">
                <div class="col-md-4">
                    <label class="form-label small">Desde</label>
                    <input type="date" name="desde" class="form-control form-control-sm" value="<?= $fecha_desde ?>">
                </div>
                <div class="col-md-4">
                    <label class="form-label small">Hasta</label>
                    <input type="date" name="hasta" class="form-control form-control-sm" value="<?= $fecha_hasta ?>">
                </div>
                <div class="col-md-4 d-flex align-items-end gap-2">
                    <button type="submit" class="btn btn-sm btn-primary"><i class="bi bi-funnel"></i> Filtrar</button>
                    <span class="text-muted small">Ranking mensual: #<?= $posicion ?></span>
                </div>
            </form>
        </div>
    </div>

    <div class="card mb-4">
        <div class="card-header"><strong><i class="bi bi-table"></i> Detalle Diario</strong></div>
        <div class="card-body p-0">
            <table class="table table-hover mb-0">
                <thead>
                    <tr>
                        <th>Fecha</th>
                        <th>Servicios</th>
                        <th>OTs</th>
                        <th>Ingresos</th>
                        <th>Eficiencia</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($daily)): ?>
                    <tr><td colspan="5" class="text-center text-muted py-3">Sin datos en el período seleccionado</td></tr>
                    <?php else: ?>
                    <?php $max_ingresos = max(array_column($daily, 'ingresos')) ?: 1; ?>
                    <?php foreach ($daily as $d): ?>
                    <?php $eficiencia = $total_ots > 0 ? round(($d['ingresos'] / $total_ingresos_periodo) * 100, 1) : 0; ?>
                    <tr>
                        <td><?= date('d/m/Y', strtotime($d['fecha'])) ?></td>
                        <td><?= $d['servicios'] ?></td>
                        <td><?= $d['ot_count'] ?></td>
                        <td><strong>S/ <?= number_format($d['ingresos'], 2) ?></strong></td>
                        <td>
                            <div class="d-flex align-items-center">
                                <div class="progress flex-grow-1 me-2" style="height:6px">
                                    <div class="progress-bar" style="width:<?= $eficiencia ?>%"></div>
                                </div>
                                <small><?= $eficiencia ?>%</small>
                            </div>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
                <tfoot>
                    <tr class="fw-bold">
                        <td>Total</td>
                        <td><?= array_sum(array_column($daily, 'servicios')) ?></td>
                        <td><?= $total_ots ?></td>
                        <td>S/ <?= number_format($total_ingresos_periodo, 2) ?></td>
                        <td>100%</td>
                    </tr>
                </tfoot>
            </table>
        </div>
    </div>

    <div class="card">
        <div class="card-header"><strong><i class="bi bi-truck"></i> Vehículos Atendidos</strong></div>
        <div class="card-body p-0">
            <table class="table table-hover datatable mb-0">
                <thead>
                    <tr>
                        <th>OT</th>
                        <th>Cliente</th>
                        <th>Vehículo</th>
                        <th>Tipo</th>
                        <th>Total</th>
                        <th>Estado</th>
                        <th>Fecha</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($vehicles as $v): ?>
                    <?php
                    $badge = match($v['estado']) {
                        'PENDIENTE' => 'bg-warning text-dark',
                        'EN_PROCESO' => 'bg-info',
                        'FINALIZADO' => 'bg-success',
                        'ENTREGADO' => 'bg-secondary',
                        default => 'bg-secondary'
                    };
                    ?>
                    <tr>
                        <td><strong><?= $v['numero'] ?></strong></td>
                        <td><?= $v['customer_name'] ?></td>
                        <td><?= $v['placa'] ?> - <?= $v['marca'] ?> <?= $v['modelo'] ?></td>
                        <td><span class="badge bg-secondary"><?= $v['tipo'] ?></span></td>
                        <td>S/ <?= number_format($v['total'], 2) ?></td>
                        <td><span class="badge <?= $badge ?>"><?= $v['estado'] ?></span></td>
                        <td><?= date('d/m/Y', strtotime($v['fecha_ingreso'])) ?></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
<?php require_once '../../includes/footer.php'; ?>
