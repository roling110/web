<?php
$page_title = 'Dashboard';
require_once __DIR__ . '/includes/header.php';

$db = getDB();
$user = getCurrentUser();

// Stats
$stmt = $db->query("SELECT COUNT(*) FROM work_orders WHERE DATE(fecha_ingreso) = CURDATE()");
$servicios_hoy = $stmt->fetchColumn();

$stmt = $db->query("SELECT COALESCE(SUM(total), 0) FROM work_orders WHERE DATE(fecha_ingreso) = CURDATE() AND estado IN ('FINALIZADO', 'ENTREGADO')");
$ventas_hoy = $stmt->fetchColumn();

$stmt = $db->query("SELECT COALESCE(SUM(total), 0) FROM work_orders WHERE MONTH(fecha_ingreso) = MONTH(CURDATE()) AND YEAR(fecha_ingreso) = YEAR(CURDATE()) AND estado IN ('FINALIZADO', 'ENTREGADO')");
$ventas_mes = $stmt->fetchColumn();

$stmt = $db->query("SELECT COUNT(*) FROM work_orders WHERE estado = 'EN_PROCESO'");
$en_proceso = $stmt->fetchColumn();

$stmt = $db->query("SELECT COUNT(*) FROM products WHERE stock <= stock_minimo AND stock > 0");
$stock_bajo = $stmt->fetchColumn();

$stmt = $db->query("SELECT COUNT(*) FROM products WHERE stock = 0");
$agotados = $stmt->fetchColumn();

$stmt = $db->query("SELECT COUNT(*) FROM quotations WHERE estado = 'BORRADOR'");
$cotizaciones_pendientes = $stmt->fetchColumn();

// Cash register
$stmt = $db->query("SELECT * FROM cash_register WHERE fecha = CURDATE() AND estado = 'ABIERTA'");
$caja = $stmt->fetch();

// Rank mechanics
$stmt = $db->query("SELECT u.id, u.nombre, u.apellidos, 
    COUNT(wo.id) as total_servicios, 
    COALESCE(SUM(wo.total), 0) as total_ingresos
    FROM users u 
    LEFT JOIN work_orders wo ON wo.mecanico_id = u.id AND MONTH(wo.fecha_ingreso) = MONTH(CURDATE()) AND YEAR(wo.fecha_ingreso) = YEAR(CURDATE())
    WHERE u.rol IN ('mecanico', 'ayudante') AND u.activo = 1
    GROUP BY u.id 
    ORDER BY total_ingresos DESC 
    LIMIT 5");
$ranking = $stmt->fetchAll();

// Low stock alerts
$stmt = $db->query("SELECT * FROM products WHERE stock <= stock_minimo ORDER BY stock ASC LIMIT 5");
$alertas_stock = $stmt->fetchAll();
?>
<div class="fade-in">
    <div class="row mb-4">
        <div class="col-md-3">
            <div class="stat-card bg-primary-gradient">
                <i class="bi bi-cash-stack stat-icon"></i>
                <div class="stat-label">Ventas Hoy</div>
                <div class="stat-number">S/ <?= number_format($ventas_hoy, 2) ?></div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="stat-card bg-success-gradient">
                <i class="bi bi-graph-up-arrow stat-icon"></i>
                <div class="stat-label">Ventas del Mes</div>
                <div class="stat-number">S/ <?= number_format($ventas_mes, 2) ?></div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="stat-card bg-warning-gradient">
                <i class="bi bi-wrench stat-icon"></i>
                <div class="stat-label">En Proceso</div>
                <div class="stat-number"><?= $en_proceso ?></div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="stat-card bg-info-gradient">
                <i class="bi bi-tools stat-icon"></i>
                <div class="stat-label">Servicios Hoy</div>
                <div class="stat-number"><?= $servicios_hoy ?></div>
            </div>
        </div>
    </div>

    <div class="row mb-3">
        <div class="col-12">
            <div class="card">
                <div class="card-body py-2">
                    <div class="d-flex flex-wrap gap-2">
                        <a href="<?= BASE_URL ?>/modules/customers/form.php" class="btn btn-primary btn-sm"><i class="bi bi-person-plus"></i> Nuevo Cliente</a>
                        <a href="<?= BASE_URL ?>/modules/vehicles/form.php" class="btn btn-success btn-sm"><i class="bi bi-car-front"></i> Nuevo Vehículo</a>
                        <a href="<?= BASE_URL ?>/modules/services/form.php" class="btn btn-warning btn-sm text-white"><i class="bi bi-wrench"></i> Nueva OT</a>
                        <a href="<?= BASE_URL ?>/modules/quotations/form.php" class="btn btn-info btn-sm text-white"><i class="bi bi-file-text"></i> Nueva Cotización</a>
                        <a href="<?= BASE_URL ?>/modules/invoicing/form.php" class="btn btn-danger btn-sm"><i class="bi bi-receipt"></i> Nueva Factura</a>
                        <a href="<?= BASE_URL ?>/modules/inventory/barcode.php" class="btn btn-secondary btn-sm"><i class="bi bi-upc-scan"></i> Escanear</a>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="row mb-4">
        <div class="col-md-8">
            <div class="card">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <span><i class="bi bi-clock-history"></i> Últimas Órdenes de Trabajo</span>
                    <a href="<?= BASE_URL ?>/modules/services/list.php" class="btn btn-outline-primary btn-sm">Ver todas</a>
                </div>
                <div class="card-body">
                    <table class="table">
                        <thead>
                            <tr>
                                <th>OT</th>
                                <th>Cliente</th>
                                <th>Vehículo</th>
                                <th>Mecánico</th>
                                <th>Estado</th>
                                <th>Total</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php
                            $stmt = $db->query("SELECT wo.*, c.nombres, c.apellidos, c.numero_documento, v.placa, v.marca, v.modelo, 
                                CONCAT(u.nombre, ' ', u.apellidos) as mecanico_nombre
                                FROM work_orders wo
                                JOIN customers c ON wo.customer_id = c.id
                                JOIN vehicles v ON wo.vehicle_id = v.id
                                LEFT JOIN users u ON wo.mecanico_id = u.id
                                ORDER BY wo.id DESC LIMIT 10");
                            while ($row = $stmt->fetch()):
                            ?>
                            <tr>
                                <td><strong>#<?= $row['numero'] ?></strong></td>
                                <td><?= $row['nombres'] . ' ' . $row['apellidos'] ?></td>
                                <td><?= $row['marca'] . ' ' . $row['modelo'] ?> - <?= $row['placa'] ?></td>
                                <td><?= $row['mecanico_nombre'] ?? 'Sin asignar' ?></td>
                                <td>
                                    <?php
                                    $badge = match($row['estado']) {
                                        'PENDIENTE' => 'bg-secondary',
                                        'EN_PROCESO' => 'bg-primary',
                                        'FINALIZADO' => 'bg-success',
                                        'ENTREGADO' => 'bg-info',
                                        default => 'bg-secondary'
                                    };
                                    ?>
                                    <span class="badge <?= $badge ?>"><?= $row['estado'] ?></span>
                                </td>
                                <td>S/ <?= number_format($row['total'], 2) ?></td>
                            </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card mb-3">
                <div class="card-header"><i class="bi bi-trophy"></i> Ranking Mecánicos (Mes)</div>
                <div class="card-body p-0">
                    <ul class="list-group list-group-flush">
                        <?php $pos = 1; foreach ($ranking as $m): ?>
                        <li class="list-group-item d-flex justify-content-between align-items-center">
                            <span>
                                <?= $pos == 1 ? '🥇' : ($pos == 2 ? '🥈' : ($pos == 3 ? '🥉' : $pos . '.')) ?>
                                <?= $m['nombre'] . ' ' . $m['apellidos'] ?>
                            </span>
                            <span class="text-muted">S/ <?= number_format($m['total_ingresos'], 0) ?></span>
                        </li>
                        <?php $pos++; endforeach; ?>
                    </ul>
                </div>
            </div>
            <div class="card">
                <div class="card-header"><i class="bi bi-exclamation-triangle"></i> Alertas</div>
                <div class="card-body p-0">
                    <ul class="list-group list-group-flush">
                        <?php if ($caja): ?>
                        <li class="list-group-item list-group-item-success">
                            <a href="<?= BASE_URL ?>/modules/cash_register/index.php" class="text-success text-decoration-none stretched-link">
                                💰 Caja abierta - S/ <?= number_format($caja['monto_inicial'], 2) ?>
                            </a>
                        </li>
                        <?php elseif (hasPermission('cash_register')): ?>
                        <li class="list-group-item list-group-item-warning">
                            <a href="<?= BASE_URL ?>/modules/cash_register/index.php" class="text-warning text-decoration-none stretched-link">
                                ⚠️ Caja no abierta hoy — Abrir Caja
                            </a>
                        </li>
                        <?php else: ?>
                        <li class="list-group-item list-group-item-warning">
                            ⚠️ Caja no abierta hoy — Solicite al administrador
                        </li>
                        <?php endif; ?>
                        <li class="list-group-item list-group-item-<?= $stock_bajo > 0 ? 'danger' : 'success' ?>">
                            📦 Stock bajo: <?= $stock_bajo ?> productos
                        </li>
                        <li class="list-group-item list-group-item-<?= $cotizaciones_pendientes > 0 ? 'warning' : 'success' ?>">
                            📋 Cotizaciones pendientes: <?= $cotizaciones_pendientes ?>
                        </li>
                        <?php if ($user['rol'] == 'dueño'): ?>
                        <li class="list-group-item">
                            🔧 OT en proceso: <?= $en_proceso ?>
                        </li>
                        <?php endif; ?>
                    </ul>
                </div>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
