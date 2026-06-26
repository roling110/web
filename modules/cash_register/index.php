<?php
$page_title = 'Caja Chica';
require_once '../../includes/header.php';

$db = getDB();
$user = getCurrentUser();
$hoy = date('Y-m-d');

$stmt = $db->prepare("SELECT cr.*, u.nombre as ua_nombre, u.apellidos as ua_apellidos FROM cash_register cr JOIN users u ON cr.user_id_apertura = u.id WHERE cr.fecha = ? AND cr.estado = 'ABIERTA'");
$stmt->execute([$hoy]);
$caja = $stmt->fetch();

if (!$caja):
?>
<div class="fade-in">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h5 class="mb-0"><i class="bi bi-cash"></i> Caja Chica</h5>
    </div>
    <div class="card">
        <div class="card-body">
            <div class="text-center py-5">
                <i class="bi bi-cash-stack display-1 text-muted"></i>
                <h4 class="mt-3">No hay caja abierta hoy</h4>
                <p class="text-muted">Registre la apertura para comenzar las operaciones del día</p>
                <a href="agape.php" class="btn btn-success btn-lg"><i class="bi bi-box-arrow-in-right"></i> Abrir Caja</a>
            </div>
        </div>
    </div>
</div>
<?php else:
$stmt = $db->prepare("SELECT cm.*, u.nombre as unombre, u.apellidos as uapellidos FROM cash_movements cm JOIN users u ON cm.user_id = u.id WHERE cm.cash_register_id = ? ORDER BY cm.created_at DESC");
$stmt->execute([$caja['id']]);
$movimientos = $stmt->fetchAll();

$total_ingresos = 0;
$total_egresos = 0;
foreach ($movimientos as $m) {
    if ($m['tipo'] == 'INGRESO') $total_ingresos += $m['monto'];
    else $total_egresos += $m['monto'];
}
$saldo_teorico = $caja['monto_inicial'] + $total_ingresos - $total_egresos;
?>
<div class="fade-in">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h5 class="mb-0"><i class="bi bi-cash"></i> Caja Chica - <?= date('d/m/Y') ?></h5>
        <div>
            <a href="movimiento.php?caja_id=<?= $caja['id'] ?>&tipo=INGRESO" class="btn btn-success"><i class="bi bi-plus-circle"></i> Agregar Ingreso</a>
            <a href="movimiento.php?caja_id=<?= $caja['id'] ?>&tipo=EGRESO" class="btn btn-danger"><i class="bi bi-dash-circle"></i> Agregar Egreso</a>
            <a href="cierre.php?id=<?= $caja['id'] ?>" class="btn btn-secondary"><i class="bi bi-lock"></i> Cerrar Caja</a>
        </div>
    </div>

    <div class="row mb-4">
        <div class="col-md-3">
            <div class="card bg-primary text-white">
                <div class="card-body text-center">
                    <i class="bi bi-cash-stack fs-2"></i>
                    <h6 class="mt-2">Saldo Inicial</h6>
                    <h3><?= number_format($caja['monto_inicial'], 2) ?></h3>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card bg-success text-white">
                <div class="card-body text-center">
                    <i class="bi bi-arrow-up-circle fs-2"></i>
                    <h6 class="mt-2">Total Ingresos</h6>
                    <h3><?= number_format($total_ingresos, 2) ?></h3>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card bg-danger text-white">
                <div class="card-body text-center">
                    <i class="bi bi-arrow-down-circle fs-2"></i>
                    <h6 class="mt-2">Total Egresos</h6>
                    <h3><?= number_format($total_egresos, 2) ?></h3>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card bg-info text-white">
                <div class="card-body text-center">
                    <i class="bi bi-calculator fs-2"></i>
                    <h6 class="mt-2">Saldo Actual</h6>
                    <h3><?= number_format($saldo_teorico, 2) ?></h3>
                </div>
            </div>
        </div>
    </div>

    <div class="card">
        <div class="card-header d-flex justify-content-between align-items-center">
            <span><i class="bi bi-list"></i> Movimientos del Día</span>
            <span class="badge bg-primary"><?= count($movimientos) ?> registros</span>
        </div>
        <div class="card-body">
            <table class="table datatable table-hover">
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Hora</th>
                        <th>Tipo</th>
                        <th>Descripción</th>
                        <th>Forma Pago</th>
                        <th>Referencia</th>
                        <th>Monto</th>
                        <th>Usuario</th>
                    </tr>
                </thead>
                <tbody>
                    <?php $i = 1; foreach ($movimientos as $m): ?>
                    <tr>
                        <td><?= $i++ ?></td>
                        <td><?= date('H:i', strtotime($m['created_at'])) ?></td>
                        <td>
                            <?php if ($m['tipo'] == 'INGRESO'): ?>
                                <span class="badge bg-success"><i class="bi bi-arrow-up"></i> INGRESO</span>
                            <?php else: ?>
                                <span class="badge bg-danger"><i class="bi bi-arrow-down"></i> EGRESO</span>
                            <?php endif; ?>
                        </td>
                        <td><?= $m['descripcion'] ?></td>
                        <td><?= $m['forma_pago'] ?></td>
                        <td><?= $m['referencia_tipo'] && $m['referencia_id'] ? $m['referencia_tipo'] . ' #' . $m['referencia_id'] : '-' ?></td>
                        <td class="<?= $m['tipo'] == 'INGRESO' ? 'text-success fw-bold' : 'text-danger fw-bold' ?>">
                            <?= ($m['tipo'] == 'INGRESO' ? '+' : '-') . number_format($m['monto'], 2) ?>
                        </td>
                        <td><?= $m['unombre'] . ' ' . $m['uapellidos'] ?></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
                <tfoot>
                    <tr class="fw-bold">
                        <td colspan="6" class="text-end">Totales:</td>
                        <td class="text-success">+<?= number_format($total_ingresos, 2) ?></td>
                        <td></td>
                    </tr>
                    <tr class="fw-bold">
                        <td colspan="6" class="text-end"></td>
                        <td class="text-danger">-<?= number_format($total_egresos, 2) ?></td>
                        <td></td>
                    </tr>
                </tfoot>
            </table>
        </div>
    </div>
</div>
<?php endif;
require_once '../../includes/footer.php'; ?>
