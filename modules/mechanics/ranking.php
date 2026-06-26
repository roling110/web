<?php
$page_title = 'Ranking de Mecánicos';
require_once '../../includes/header.php';

$db = getDB();
$mes = $_GET['mes'] ?? date('m');
$anio = $_GET['anio'] ?? date('Y');

$ranking_sql = "SELECT u.*,
    COALESCE(wo_stats.servicios, 0) as total_servicios,
    COALESCE(wo_stats.ingresos, 0) as total_ingresos,
    COALESCE(wo_stats.comision, 0) as total_comision
    FROM users u
    LEFT JOIN (
        SELECT
            CASE WHEN wo.mecanico_id IS NOT NULL AND wo.mecanico_id = u_inner.id THEN wo.mecanico_id
                 WHEN wo.ayudante_id IS NOT NULL AND wo.ayudante_id = u_inner.id THEN wo.ayudante_id
            END as worker_id,
            COUNT(*) as servicios,
            SUM(wo.total) as ingresos,
            SUM(wo.total * u_inner.comision / 100) as comision
        FROM work_orders wo
        CROSS JOIN users u_inner
        WHERE MONTH(wo.fecha_ingreso) = ? AND YEAR(wo.fecha_ingreso) = ?
        AND wo.estado IN ('FINALIZADO','ENTREGADO')
        AND (wo.mecanico_id = u_inner.id OR wo.ayudante_id = u_inner.id)
        GROUP BY worker_id
    ) wo_stats ON u.id = wo_stats.worker_id
    WHERE u.rol IN ('mecanico','ayudante') AND u.activo = 1
    ORDER BY total_ingresos DESC";
$stmt = $db->prepare($ranking_sql);
$stmt->execute([$mes, $anio]);
$ranking = $stmt->fetchAll();

$medals = ['', '🥇', '🥈', '🥉'];

$vehiculos_sql = "SELECT
    CASE WHEN wo.mecanico_id = u.id THEN wo.mecanico_id
         WHEN wo.ayudante_id = u.id THEN wo.ayudante_id
    END as worker_id,
    v.tipo,
    COUNT(*) as total,
    SUM(wo.total) as ingresos
    FROM work_orders wo
    CROSS JOIN users u
    LEFT JOIN vehicles v ON wo.vehicle_id = v.id
    WHERE MONTH(wo.fecha_ingreso) = ? AND YEAR(wo.fecha_ingreso) = ?
    AND wo.estado IN ('FINALIZADO','ENTREGADO')
    AND (wo.mecanico_id = u.id OR wo.ayudante_id = u.id)
    GROUP BY worker_id, v.tipo
    ORDER BY worker_id, total DESC";
$veh_stmt = $db->prepare($vehiculos_sql);
$veh_stmt->execute([$mes, $anio]);
$vehiculos_data = $veh_stmt->fetchAll();

$vehiculos_agrupado = [];
foreach ($vehiculos_data as $vd) {
    $vehiculos_agrupado[$vd['worker_id']][$vd['tipo']] = $vd;
}
?>
<div class="fade-in">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h5 class="mb-0"><i class="bi bi-trophy"></i> Ranking Mensual</h5>
        <div>
            <button onclick="printContent('rankingContent')" class="btn btn-outline-secondary"><i class="bi bi-printer"></i> Exportar</button>
            <a href="list.php" class="btn btn-outline-secondary"><i class="bi bi-arrow-left"></i> Volver</a>
        </div>
    </div>

    <div class="card mb-4">
        <div class="card-body py-2">
            <form method="GET" class="row g-2 align-items-center">
                <div class="col-md-4">
                    <label class="form-label small">Mes</label>
                    <select name="mes" class="form-select form-select-sm">
                        <?php for ($m = 1; $m <= 12; $m++): ?>
                        <option value="<?= str_pad($m, 2, '0', STR_PAD_LEFT) ?>" <?= $mes == str_pad($m, 2, '0', STR_PAD_LEFT) ? 'selected' : '' ?>><?= date('F', mktime(0, 0, 0, $m, 1)) ?></option>
                        <?php endfor; ?>
                    </select>
                </div>
                <div class="col-md-3">
                    <label class="form-label small">Año</label>
                    <select name="anio" class="form-select form-select-sm">
                        <?php for ($a = date('Y'); $a >= date('Y') - 5; $a--): ?>
                        <option value="<?= $a ?>" <?= $anio == $a ? 'selected' : '' ?>><?= $a ?></option>
                        <?php endfor; ?>
                    </select>
                </div>
                <div class="col-md-3 d-flex align-items-end">
                    <button type="submit" class="btn btn-sm btn-primary"><i class="bi bi-funnel"></i> Filtrar</button>
                </div>
                <div class="col-md-2 text-end text-muted small d-flex align-items-end justify-content-end">
                    Total: <?= count($ranking) ?> trabajadores
                </div>
            </form>
        </div>
    </div>

    <div id="rankingContent">
        <div class="table-container">
            <table class="table datatable table-hover">
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Trabajador</th>
                        <th>Cargo</th>
                        <th>Servicios</th>
                        <th>Ingresos</th>
                        <th>Comisión</th>
                        <th>Motos</th>
                        <th>Autos</th>
                        <th>Motokares</th>
                    </tr>
                </thead>
                <tbody>
                    <?php $i = 1; foreach ($ranking as $r): ?>
                    <?php
                    $medal = isset($medals[$i]) ? $medals[$i] : '';
                    $cargo = $r['rol'] == 'mecanico' ? 'Mecánico' : 'Ayudante';
                    $vt = $vehiculos_agrupado[$r['id']] ?? [];
                    ?>
                    <tr>
                        <td><strong><?= $medal ? "$medal $i" : $i ?></strong></td>
                        <td>
                            <a href="production.php?id=<?= $r['id'] ?>" class="text-decoration-none fw-semibold">
                                <?= $r['nombre'] . ' ' . $r['apellidos'] ?>
                            </a>
                        </td>
                        <td><?= $cargo ?></td>
                        <td><?= $r['total_servicios'] ?></td>
                        <td><strong>S/ <?= number_format($r['total_ingresos'], 2) ?></strong></td>
                        <td>S/ <?= number_format($r['total_comision'], 2) ?></td>
                        <td><?= isset($vt['Moto']) ? $vt['Moto']['total'] : 0 ?></td>
                        <td><?= isset($vt['Auto']) ? $vt['Auto']['total'] : 0 ?></td>
                        <td><?= isset($vt['Motokar']) ? $vt['Motokar']['total'] : 0 ?></td>
                    </tr>
                    <?php $i++; endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
<?php require_once '../../includes/footer.php'; ?>
