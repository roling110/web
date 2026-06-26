<?php
$page_title = 'Reportes';
require_once '../../includes/header.php';
$db = getDB();

$tab = $_GET['tab'] ?? 'ventas';

$fecha_inicio = $_GET['fecha_inicio'] ?? date('Y-m-01');
$fecha_fin = $_GET['fecha_fin'] ?? date('Y-m-d');
$tipo_filtro = $_GET['tipo_filtro'] ?? 'daily';
?>
<div class="fade-in">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h5 class="mb-0"><i class="bi bi-graph-up"></i> Reportes</h5>
    </div>

    <ul class="nav nav-tabs mb-3" id="reportTabs">
        <li class="nav-item">
            <a class="nav-link <?= $tab == 'ventas' ? 'active' : '' ?>" href="?tab=ventas&fecha_inicio=<?= $fecha_inicio ?>&fecha_fin=<?= $fecha_fin ?>&tipo_filtro=<?= $tipo_filtro ?>"><i class="bi bi-cart"></i> Ventas</a>
        </li>
        <li class="nav-item">
            <a class="nav-link <?= $tab == 'inventario' ? 'active' : '' ?>" href="?tab=inventario"><i class="bi bi-box-seam"></i> Inventario</a>
        </li>
        <li class="nav-item">
            <a class="nav-link <?= $tab == 'taller' ? 'active' : '' ?>" href="?tab=taller"><i class="bi bi-wrench"></i> Taller</a>
        </li>
        <li class="nav-item">
            <a class="nav-link <?= $tab == 'mecanicos' ? 'active' : '' ?>" href="?tab=mecanicos"><i class="bi bi-person-gear"></i> Mecánicos</a>
        </li>
        <li class="nav-item">
            <a class="nav-link <?= $tab == 'finanzas' ? 'active' : '' ?>" href="?tab=finanzas"><i class="bi bi-cash"></i> Finanzas</a>
        </li>
    </ul>

<?php if ($tab == 'ventas'): ?>
<?php
$where = "WHERE i.created_at >= ? AND i.created_at <= ?";
$params = [$fecha_inicio . ' 00:00:00', $fecha_fin . ' 23:59:59'];

$stmt = $db->prepare("SELECT COUNT(*) as total_facturas, COALESCE(SUM(i.total),0) as total_ventas, COALESCE(SUM(i.igv),0) as total_igv FROM invoices i $where");
$stmt->execute($params);
$ventas = $stmt->fetch();

$dias = max(1, floor((strtotime($fecha_fin) - strtotime($fecha_inicio)) / 86400) + 1);
$promedio_dia = $dias > 0 ? $ventas['total_ventas'] / $dias : 0;

$stmt = $db->prepare("SELECT det.descripcion, SUM(det.cantidad) as total_q, SUM(det.subtotal) as total_monto FROM invoice_details det JOIN invoices i ON det.invoice_id = i.id $where GROUP BY det.descripcion ORDER BY total_q DESC LIMIT 10");
$stmt->execute($params);
$productos_vendidos = $stmt->fetchAll();

$stmt = $db->prepare("SELECT wod.descripcion, COUNT(DISTINCT wo.id) as total_ots, SUM(wod.cantidad) as total_q, SUM(wod.subtotal) as total_monto FROM work_order_details wod JOIN work_orders wo ON wod.work_order_id = wo.id WHERE wo.created_at >= ? AND wo.created_at <= ? AND wod.tipo = 'SERVICIO' GROUP BY wod.descripcion ORDER BY total_q DESC LIMIT 10");
$stmt->execute([$fecha_inicio . ' 00:00:00', $fecha_fin . ' 23:59:59']);
$servicios = $stmt->fetchAll();

$stmt = $db->prepare("SELECT DATE(i.created_at) as fecha, COUNT(*) as facturas, SUM(i.total) as total FROM invoices i $where GROUP BY DATE(i.created_at) ORDER BY fecha");
$stmt->execute($params);
$ventas_diarias = $stmt->fetchAll();
?>
<div class="row mb-3">
    <div class="col-md-12">
        <div class="card">
            <div class="card-body">
                <form method="GET" action="" class="row g-2 align-items-end">
                    <input type="hidden" name="tab" value="ventas">
                    <div class="col-auto">
                        <label class="form-label small">Tipo</label>
                        <select name="tipo_filtro" class="form-select form-select-sm" onchange="this.form.submit()">
                            <option value="daily" <?= $tipo_filtro == 'daily' ? 'selected' : '' ?>>Diario</option>
                            <option value="weekly" <?= $tipo_filtro == 'weekly' ? 'selected' : '' ?>>Semanal</option>
                            <option value="monthly" <?= $tipo_filtro == 'monthly' ? 'selected' : '' ?>>Mensual</option>
                            <option value="yearly" <?= $tipo_filtro == 'yearly' ? 'selected' : '' ?>>Anual</option>
                        </select>
                    </div>
                    <div class="col-auto">
                        <label class="form-label small">Desde</label>
                        <input type="date" name="fecha_inicio" class="form-control form-control-sm" value="<?= $fecha_inicio ?>">
                    </div>
                    <div class="col-auto">
                        <label class="form-label small">Hasta</label>
                        <input type="date" name="fecha_fin" class="form-control form-control-sm" value="<?= $fecha_fin ?>">
                    </div>
                    <div class="col-auto">
                        <button type="submit" class="btn btn-sm btn-primary"><i class="bi bi-filter"></i> Filtrar</button>
                    </div>
                    <div class="col-auto">
                        <a href="?tab=ventas&fecha_inicio=<?= $fecha_inicio ?>&fecha_fin=<?= $fecha_fin ?>&tipo_filtro=<?= $tipo_filtro ?>&export=1" class="btn btn-sm btn-success"><i class="bi bi-file-earmark-excel"></i> Exportar Excel</a>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<div class="row mb-3">
    <div class="col-md-3">
        <div class="stat-card bg-primary-gradient">
            <i class="bi bi-cash-stack stat-icon"></i>
            <div class="stat-number"><?= number_format($ventas['total_ventas'], 2) ?></div>
            <div class="stat-label">Total Ventas</div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="stat-card bg-success-gradient">
            <i class="bi bi-receipt stat-icon"></i>
            <div class="stat-number"><?= $ventas['total_facturas'] ?></div>
            <div class="stat-label">Facturas Emitidas</div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="stat-card bg-info-gradient">
            <i class="bi bi-calendar-check stat-icon"></i>
            <div class="stat-number"><?= number_format($promedio_dia, 2) ?></div>
            <div class="stat-label">Promedio / Día</div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="stat-card bg-warning-gradient">
            <i class="bi bi-percent stat-icon"></i>
            <div class="stat-number"><?= number_format($ventas['total_igv'], 2) ?></div>
            <div class="stat-label">IGV Total</div>
        </div>
    </div>
</div>

<div class="row">
    <div class="col-md-6">
        <div class="card">
            <div class="card-header"><i class="bi bi-box"></i> Productos Más Vendidos</div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover mb-0">
                        <thead><tr><th>Producto</th><th class="text-center">Cant</th><th class="text-end">Total</th></tr></thead>
                        <tbody>
                            <?php foreach ($productos_vendidos as $p): ?>
                            <tr><td><?= $p['descripcion'] ?></td><td class="text-center"><?= $p['total_q'] ?></td><td class="text-end"><?= number_format($p['total_monto'], 2) ?></td></tr>
                            <?php endforeach; ?>
                            <?php if (empty($productos_vendidos)): ?><tr><td colspan="3" class="text-center text-muted">Sin datos</td></tr><?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
    <div class="col-md-6">
        <div class="card">
            <div class="card-header"><i class="bi bi-wrench"></i> Servicios Más Solicitados</div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover mb-0">
                        <thead><tr><th>Servicio</th><th class="text-center">OTs</th><th class="text-end">Total</th></tr></thead>
                        <tbody>
                            <?php foreach ($servicios as $s): ?>
                            <tr><td><?= $s['descripcion'] ?></td><td class="text-center"><?= $s['total_ots'] ?></td><td class="text-end"><?= number_format($s['total_monto'], 2) ?></td></tr>
                            <?php endforeach; ?>
                            <?php if (empty($servicios)): ?><tr><td colspan="3" class="text-center text-muted">Sin datos</td></tr><?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="card mt-3">
    <div class="card-header"><i class="bi bi-calendar3"></i> Ventas por Día</div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table datatable table-hover mb-0">
                <thead><tr><th>Fecha</th><th class="text-center">Facturas</th><th class="text-end">Total</th></tr></thead>
                <tbody>
                    <?php foreach ($ventas_diarias as $vd): ?>
                    <tr><td><?= date('d/m/Y', strtotime($vd['fecha'])) ?></td><td class="text-center"><?= $vd['facturas'] ?></td><td class="text-end"><?= number_format($vd['total'], 2) ?></td></tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php elseif ($tab == 'inventario'): ?>
<?php
$stmt = $db->query("SELECT COUNT(*) as total_prods, COALESCE(SUM(stock),0) as total_stock, COALESCE(SUM(stock * precio_compra),0) as valor_compra, COALESCE(SUM(stock * precio_venta),0) as valor_venta FROM products WHERE activo = 1");
$inv = $stmt->fetch();

$stmt = $db->query("SELECT * FROM products WHERE activo = 1 AND stock <= stock_minimo ORDER BY stock ASC");
$bajo_stock = $stmt->fetchAll();

$stmt = $db->query("SELECT categoria, COUNT(*) as total, COALESCE(SUM(stock),0) as stock, COALESCE(SUM(stock * precio_compra),0) as valor FROM products WHERE activo = 1 GROUP BY categoria ORDER BY valor DESC");
$categorias = $stmt->fetchAll();

$stmt = $db->query("SELECT tipo, COUNT(*) as movs, COALESCE(SUM(cantidad),0) as total_q, COALESCE(SUM(total),0) as total_monto FROM kardex GROUP BY tipo");
$kardex = $stmt->fetchAll();
$kardex_map = [];
foreach ($kardex as $k) $kardex_map[$k['tipo']] = $k;
?>
<div class="row mb-3">
    <div class="col-md-3">
        <div class="stat-card bg-primary-gradient">
            <i class="bi bi-boxes stat-icon"></i>
            <div class="stat-number"><?= $inv['total_prods'] ?></div>
            <div class="stat-label">Productos Activos</div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="stat-card bg-success-gradient">
            <i class="bi bi-box stat-icon"></i>
            <div class="stat-number"><?= $inv['total_stock'] ?></div>
            <div class="stat-label">Stock Total (uds)</div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="stat-card bg-info-gradient">
            <i class="bi bi-coin stat-icon"></i>
            <div class="stat-number"><?= number_format($inv['valor_compra'], 2) ?></div>
            <div class="stat-label">Valor (Compra)</div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="stat-card bg-warning-gradient">
            <i class="bi bi-graph-up-arrow stat-icon"></i>
            <div class="stat-number"><?= number_format($inv['valor_venta'], 2) ?></div>
            <div class="stat-label">Valor (Venta)</div>
        </div>
    </div>
</div>

<div class="row">
    <div class="col-md-6">
        <div class="card">
            <div class="card-header"><i class="bi bi-exclamation-triangle text-danger"></i> Productos con Stock Bajo</div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover mb-0">
                        <thead><tr><th>Producto</th><th class="text-center">Stock</th><th class="text-center">Mínimo</th><th class="text-end">P. Venta</th></tr></thead>
                        <tbody>
                            <?php foreach ($bajo_stock as $b): ?>
                            <tr>
                                <td><?= $b['nombre'] ?></td>
                                <td class="text-center"><span class="badge bg-danger"><?= $b['stock'] ?></span></td>
                                <td class="text-center"><?= $b['stock_minimo'] ?></td>
                                <td class="text-end"><?= number_format($b['precio_venta'], 2) ?></td>
                            </tr>
                            <?php endforeach; ?>
                            <?php if (empty($bajo_stock)): ?><tr><td colspan="4" class="text-center text-muted">No hay productos con stock bajo</td></tr><?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
    <div class="col-md-6">
        <div class="card">
            <div class="card-header"><i class="bi bi-tags"></i> Resumen por Categoría</div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover mb-0">
                        <thead><tr><th>Categoría</th><th class="text-center">Prod.</th><th class="text-center">Stock</th><th class="text-end">Valor</th></tr></thead>
                        <tbody>
                            <?php foreach ($categorias as $c): ?>
                            <tr><td><?= $c['categoria'] ?></td><td class="text-center"><?= $c['total'] ?></td><td class="text-center"><?= $c['stock'] ?></td><td class="text-end"><?= number_format($c['valor'], 2) ?></td></tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="card mt-3">
    <div class="card-header"><i class="bi bi-journal-text"></i> Resumen Kardex</div>
    <div class="card-body">
        <div class="row">
            <div class="col-md-6">
                <div class="card bg-success text-white">
                    <div class="card-body text-center">
                        <h5><i class="bi bi-arrow-down-circle"></i> Entradas</h5>
                        <h3><?= number_format($kardex_map['ENTRADA']['total_q'] ?? 0, 0) ?></h3>
                        <small>Total: <?= number_format($kardex_map['ENTRADA']['total_monto'] ?? 0, 2) ?></small>
                    </div>
                </div>
            </div>
            <div class="col-md-6">
                <div class="card bg-danger text-white">
                    <div class="card-body text-center">
                        <h5><i class="bi bi-arrow-up-circle"></i> Salidas</h5>
                        <h3><?= number_format($kardex_map['SALIDA']['total_q'] ?? 0, 0) ?></h3>
                        <small>Total: <?= number_format($kardex_map['SALIDA']['total_monto'] ?? 0, 2) ?></small>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<?php elseif ($tab == 'taller'): ?>
<?php
$stmt = $db->query("SELECT COUNT(*) as total_ots FROM work_orders");
$total_ots = $stmt->fetch()['total_ots'];

$stmt = $db->query("SELECT COUNT(DISTINCT vehicle_id) as total_vehiculos FROM work_orders");
$total_vehiculos = $stmt->fetch()['total_vehiculos'];

$stmt = $db->query("SELECT estado, COUNT(*) as total FROM work_orders GROUP BY estado");
$estados = $stmt->fetchAll();
$estados_map = [];
foreach ($estados as $e) $estados_map[$e['estado']] = $e['total'];

$stmt = $db->query("SELECT sc.nombre, COUNT(wod.id) as total_veces, SUM(wod.subtotal) as total_monto FROM work_order_details wod JOIN services_catalog sc ON wod.descripcion = sc.nombre WHERE wod.tipo = 'SERVICIO' GROUP BY sc.nombre ORDER BY total_veces DESC LIMIT 10");
$servicios_taller = $stmt->fetchAll();

$stmt = $db->query("SELECT TIMESTAMPDIFF(HOUR, fecha_ingreso, updated_at) as horas FROM work_orders WHERE estado IN ('FINALIZADO','ENTREGADO') AND fecha_ingreso IS NOT NULL");
$tiempos = $stmt->fetchAll();
$total_horas = 0;
foreach ($tiempos as $t) $total_horas += $t['horas'];
$promedio_horas = count($tiempos) > 0 ? round($total_horas / count($tiempos), 1) : 0;
?>
<div class="row mb-3">
    <div class="col-md-3">
        <div class="stat-card bg-primary-gradient">
            <i class="bi bi-clipboard-check stat-icon"></i>
            <div class="stat-number"><?= $total_ots ?></div>
            <div class="stat-label">Total Órdenes</div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="stat-card bg-success-gradient">
            <i class="bi bi-car-front stat-icon"></i>
            <div class="stat-number"><?= $total_vehiculos ?></div>
            <div class="stat-label">Vehículos Atendidos</div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="stat-card bg-info-gradient">
            <i class="bi bi-clock-history stat-icon"></i>
            <div class="stat-number"><?= $promedio_horas ?>h</div>
            <div class="stat-label">Promedio Finalización</div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="stat-card bg-warning-gradient">
            <i class="bi bi-check2-all stat-icon"></i>
            <div class="stat-number"><?= ($estados_map['FINALIZADO'] ?? 0) + ($estados_map['ENTREGADO'] ?? 0) ?></div>
            <div class="stat-label">Completadas</div>
        </div>
    </div>
</div>

<div class="row">
    <div class="col-md-4">
        <div class="card">
            <div class="card-header"><i class="bi bi-pie-chart"></i> Órdenes por Estado</div>
            <div class="card-body">
                <?php $total_e = array_sum($estados_map) ?: 1; ?>
                <?php foreach ($estados_map as $est => $cnt): ?>
                <?php
                $pct = round(($cnt / $total_e) * 100, 1);
                $badge = match($est) {
                    'PENDIENTE' => 'warning',
                    'EN_PROCESO' => 'info',
                    'FINALIZADO' => 'primary',
                    'ENTREGADO' => 'success',
                    default => 'secondary'
                };
                ?>
                <div class="mb-2">
                    <div class="d-flex justify-content-between">
                        <span><?= str_replace('_', ' ', $est) ?></span>
                        <span class="badge bg-<?= $badge ?>"><?= $cnt ?> (<?= $pct ?>%)</span>
                    </div>
                    <div class="progress" style="height:6px">
                        <div class="progress-bar bg-<?= $badge ?>" style="width:<?= $pct ?>%"></div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
    </div>
    <div class="col-md-8">
        <div class="card">
            <div class="card-header"><i class="bi bi-wrench"></i> Servicios por Tipo</div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover mb-0">
                        <thead><tr><th>Servicio</th><th class="text-center">Veces</th><th class="text-end">Total</th></tr></thead>
                        <tbody>
                            <?php foreach ($servicios_taller as $s): ?>
                            <tr><td><?= $s['nombre'] ?></td><td class="text-center"><?= $s['total_veces'] ?></td><td class="text-end"><?= number_format($s['total_monto'], 2) ?></td></tr>
                            <?php endforeach; ?>
                            <?php if (empty($servicios_taller)): ?><tr><td colspan="3" class="text-center text-muted">Sin datos</td></tr><?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<?php elseif ($tab == 'mecanicos'): ?>
<?php
$stmt = $db->query("SELECT u.id, u.nombre, u.apellidos, u.especialidad, u.comision, u.rol, COUNT(wo.id) as total_ots, COALESCE(SUM(wo.total),0) as total_facturado, COUNT(CASE WHEN wo.estado IN ('FINALIZADO','ENTREGADO') THEN 1 END) as completadas FROM users u LEFT JOIN work_orders wo ON u.id = wo.mecanico_id WHERE u.rol IN ('mecanico','ayudante') AND u.activo = 1 GROUP BY u.id ORDER BY completadas DESC, total_facturado DESC");
$mecanicos = $stmt->fetchAll();

$total_mecanicos = count($mecanicos);
$total_ots_mec = array_sum(array_column($mecanicos, 'total_ots'));
$total_fact_mec = array_sum(array_column($mecanicos, 'total_facturado'));
?>
<div class="row mb-3">
    <div class="col-md-3">
        <div class="stat-card bg-primary-gradient">
            <i class="bi bi-people stat-icon"></i>
            <div class="stat-number"><?= $total_mecanicos ?></div>
            <div class="stat-label">Trabajadores Activos</div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="stat-card bg-success-gradient">
            <i class="bi bi-clipboard-check stat-icon"></i>
            <div class="stat-number"><?= $total_ots_mec ?></div>
            <div class="stat-label">Órdenes Atendidas</div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="stat-card bg-info-gradient">
            <i class="bi bi-cash-coin stat-icon"></i>
            <div class="stat-number"><?= number_format($total_fact_mec, 2) ?></div>
            <div class="stat-label">Total Facturado</div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="stat-card bg-warning-gradient">
            <i class="bi bi-trophy stat-icon"></i>
            <div class="stat-number"><?= $mecanicos[0]['nombre'] ?? '-' ?></div>
            <div class="stat-label">Mejor Mecánico</div>
        </div>
    </div>
</div>

<div class="card">
    <div class="card-header"><i class="bi bi-trophy"></i> Ranking de Producción</div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table datatable table-hover mb-0">
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Nombre</th>
                        <th>Rol</th>
                        <th>Especialidad</th>
                        <th class="text-center">Órdenes</th>
                        <th class="text-center">Completadas</th>
                        <th class="text-end">Total Facturado</th>
                        <th class="text-end">Comisión</th>
                        <th class="text-end">Ganancia Comisión</th>
                    </tr>
                </thead>
                <tbody>
                    <?php $i = 1; foreach ($mecanicos as $m): ?>
                    <?php $comision_ganancia = $m['total_facturado'] * ($m['comision'] / 100); ?>
                    <tr>
                        <td><?= $i++ ?></td>
                        <td><strong><?= $m['nombre'] . ' ' . $m['apellidos'] ?></strong></td>
                        <td><?= ucfirst($m['rol']) ?></td>
                        <td><?= $m['especialidad'] ?></td>
                        <td class="text-center"><?= $m['total_ots'] ?></td>
                        <td class="text-center"><?= $m['completadas'] ?></td>
                        <td class="text-end"><?= number_format($m['total_facturado'], 2) ?></td>
                        <td class="text-end"><?= number_format($m['comision'], 1) ?>%</td>
                        <td class="text-end fw-bold text-success"><?= number_format($comision_ganancia, 2) ?></td>
                    </tr>
                    <?php endforeach; ?>
                    <?php if (empty($mecanicos)): ?><tr><td colspan="9" class="text-center text-muted">Sin trabajadores activos</td></tr><?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php elseif ($tab == 'finanzas'): ?>
<?php
$stmt = $db->query("SELECT COUNT(*) as total_cierres, COALESCE(SUM(monto_inicial),0) as total_inicial, COALESCE(SUM(total_ingresos),0) as total_ingresos, COALESCE(SUM(total_egresos),0) as total_egresos, COALESCE(SUM(saldo_final_real),0) as total_real FROM cash_register WHERE estado = 'CERRADA'");
$fin = $stmt->fetch();

$stmt = $db->query("SELECT cr.*, ua.nombre as ua_nombre, ua.apellidos as ua_apellidos, uc.nombre as uc_nombre, uc.apellidos as uc_apellidos FROM cash_register cr JOIN users ua ON cr.user_id_apertura = ua.id LEFT JOIN users uc ON cr.user_id_cierre = uc.id ORDER BY cr.fecha DESC, cr.hora_apertura DESC LIMIT 50");
$cajas = $stmt->fetchAll();

$stmt = $db->query("SELECT cm.tipo, cm.forma_pago, COUNT(*) as total_movs, COALESCE(SUM(cm.monto),0) as total_monto FROM cash_movements cm JOIN cash_register cr ON cm.cash_register_id = cr.id WHERE cr.estado = 'CERRADA' GROUP BY cm.tipo, cm.forma_pago ORDER BY cm.tipo, total_monto DESC");
$gastos = $stmt->fetchAll();

$stmt = $db->query("SELECT cr.fecha, (cr.saldo_final_real - cr.monto_inicial) as ganancia_diaria FROM cash_register cr WHERE cr.estado = 'CERRADA' ORDER BY cr.fecha DESC LIMIT 30");
$ganancias = $stmt->fetchAll();
$total_ganancias = array_sum(array_column($ganancias, 'ganancia_diaria'));
?>
<div class="row mb-3">
    <div class="col-md-3">
        <div class="stat-card bg-primary-gradient">
            <i class="bi bi-cash-coin stat-icon"></i>
            <div class="stat-number"><?= $fin['total_cierres'] ?></div>
            <div class="stat-label">Días Cerrados</div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="stat-card bg-success-gradient">
            <i class="bi bi-arrow-up-circle stat-icon"></i>
            <div class="stat-number"><?= number_format($fin['total_ingresos'], 2) ?></div>
            <div class="stat-label">Total Ingresos</div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="stat-card bg-danger-gradient">
            <i class="bi bi-arrow-down-circle stat-icon"></i>
            <div class="stat-number"><?= number_format($fin['total_egresos'], 2) ?></div>
            <div class="stat-label">Total Egresos</div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="stat-card bg-warning-gradient">
            <i class="bi bi-graph-up stat-icon"></i>
            <div class="stat-number"><?= number_format($total_ganancias, 2) ?></div>
            <div class="stat-label">Ganancia Total</div>
        </div>
    </div>
</div>

<div class="row">
    <div class="col-md-4">
        <div class="card">
            <div class="card-header"><i class="bi bi-pie-chart"></i> Desglose de Gastos</div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover mb-0">
                        <thead><tr><th>Tipo</th><th>Forma Pago</th><th class="text-center">Movs</th><th class="text-end">Monto</th></tr></thead>
                        <tbody>
                            <?php foreach ($gastos as $g): ?>
                            <tr>
                                <td><span class="badge bg-<?= $g['tipo'] == 'INGRESO' ? 'success' : 'danger' ?>"><?= $g['tipo'] ?></span></td>
                                <td><?= $g['forma_pago'] ?></td>
                                <td class="text-center"><?= $g['total_movs'] ?></td>
                                <td class="text-end <?= $g['tipo'] == 'INGRESO' ? 'text-success' : 'text-danger' ?>"><?= number_format($g['total_monto'], 2) ?></td>
                            </tr>
                            <?php endforeach; ?>
                            <?php if (empty($gastos)): ?><tr><td colspan="4" class="text-center text-muted">Sin datos</td></tr><?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
    <div class="col-md-8">
        <div class="card">
            <div class="card-header"><i class="bi bi-clock-history"></i> Historial de Caja</div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table datatable table-hover mb-0">
                        <thead>
                            <tr>
                                <th>Fecha</th>
                                <th>Apertura</th>
                                <th>Cierre</th>
                                <th class="text-end">Inicial</th>
                                <th class="text-end">Ingresos</th>
                                <th class="text-end">Egresos</th>
                                <th class="text-end">Real</th>
                                <th class="text-end">Ganancia</th>
                                <th>Abrió</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($cajas as $c): ?>
                            <?php $gan = $c['saldo_final_real'] - $c['monto_inicial']; ?>
                            <tr>
                                <td><?= date('d/m/Y', strtotime($c['fecha'])) ?></td>
                                <td><?= $c['hora_apertura'] ?></td>
                                <td><?= $c['hora_cierre'] ?? '-' ?></td>
                                <td class="text-end"><?= number_format($c['monto_inicial'], 2) ?></td>
                                <td class="text-end text-success"><?= number_format($c['total_ingresos'], 2) ?></td>
                                <td class="text-end text-danger"><?= number_format($c['total_egresos'], 2) ?></td>
                                <td class="text-end fw-bold"><?= number_format($c['saldo_final_real'], 2) ?></td>
                                <td class="text-end <?= $gan >= 0 ? 'text-success' : 'text-danger' ?>"><?= number_format($gan, 2) ?></td>
                                <td><?= $c['ua_nombre'] . ' ' . $c['ua_apellidos'] ?></td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<?php endif; ?>
</div>
<?php require_once '../../includes/footer.php'; ?>
