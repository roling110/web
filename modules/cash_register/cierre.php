<?php
$page_title = 'Cierre de Caja';
require_once '../../includes/header.php';

$db = getDB();
$user = getCurrentUser();
$caja_id = $_GET['id'] ?? '';

$stmt = $db->prepare("SELECT cr.*, ua.nombre as ua_nombre, ua.apellidos as ua_apellidos FROM cash_register cr JOIN users ua ON cr.user_id_apertura = ua.id WHERE cr.id = ? AND cr.estado = 'ABIERTA'");
$stmt->execute([$caja_id]);
$caja = $stmt->fetch();

if (!$caja) {
    $_SESSION['error'] = 'Caja no encontrada o ya está cerrada';
    header('Location: index.php');
    exit;
}

$stmt = $db->prepare("SELECT cm.*, u.nombre as un, u.apellidos as ua FROM cash_movements cm JOIN users u ON cm.user_id = u.id WHERE cm.cash_register_id = ? ORDER BY cm.created_at ASC");
$stmt->execute([$caja_id]);
$movimientos = $stmt->fetchAll();

$total_ingresos = 0;
$total_egresos = 0;
$por_forma_pago = [];
foreach ($movimientos as $m) {
    if ($m['tipo'] == 'INGRESO') {
        $total_ingresos += $m['monto'];
        $por_forma_pago[$m['forma_pago']] = ($por_forma_pago[$m['forma_pago']] ?? 0) + $m['monto'];
    } else {
        $total_egresos += $m['monto'];
    }
}
$saldo_teorico = $caja['monto_inicial'] + $total_ingresos - $total_egresos;

$config = getAllConfig();
$moneda = $config['moneda'] ?? 'S/';
?>
<div class="fade-in">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h5 class="mb-0"><i class="bi bi-lock"></i> Cierre de Caja</h5>
        <a href="index.php" class="btn btn-outline-secondary"><i class="bi bi-arrow-left"></i> Volver</a>
    </div>

    <div class="row">
        <div class="col-md-8">
            <div class="card mb-3">
                <div class="card-header"><i class="bi bi-file-text"></i> Resumen del Día - <?= date('d/m/Y', strtotime($caja['fecha'])) ?></div>
                <div class="card-body">
                    <table class="table table-bordered">
                        <tr>
                            <td class="fw-semibold" style="width:200px">Saldo Inicial</td>
                            <td class="text-end fw-bold"><?= $moneda ?> <?= number_format($caja['monto_inicial'], 2) ?></td>
                        </tr>
                        <tr>
                            <td class="fw-semibold">Total Ingresos</td>
                            <td class="text-end text-success fw-bold"><?= $moneda ?> <?= number_format($total_ingresos, 2) ?></td>
                        </tr>
                        <?php foreach ($por_forma_pago as $fp => $monto): ?>
                        <tr>
                            <td class="ps-4 text-muted">└ <?= $fp ?></td>
                            <td class="text-end text-success"><?= $moneda ?> <?= number_format($monto, 2) ?></td>
                        </tr>
                        <?php endforeach; ?>
                        <tr>
                            <td class="fw-semibold">Total Egresos</td>
                            <td class="text-end text-danger fw-bold"><?= $moneda ?> -<?= number_format($total_egresos, 2) ?></td>
                        </tr>
                        <tr class="table-info">
                            <td class="fw-bold">Saldo Final Teórico</td>
                            <td class="text-end fw-bold fs-5"><?= $moneda ?> <?= number_format($saldo_teorico, 2) ?></td>
                        </tr>
                    </table>
                </div>
            </div>
        </div>

        <div class="col-md-4">
            <form id="cierreForm" method="POST" action="save_cierre.php">
                <input type="hidden" name="cash_register_id" value="<?= $caja_id ?>">
                <input type="hidden" name="saldo_final_teorico" value="<?= $saldo_teorico ?>">

                <div class="card">
                    <div class="card-header"><i class="bi bi-check-circle"></i> Confirmar Cierre</div>
                    <div class="card-body">
                        <div class="mb-3">
                            <label class="form-label">Saldo Final Real <span class="text-danger">*</span></label>
                            <div class="input-group">
                                <span class="input-group-text"><?= $moneda ?></span>
                                <input type="number" name="saldo_final_real" id="saldo_final_real" class="form-control form-control-lg" step="0.01" min="0" required>
                            </div>
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Diferencia</label>
                            <div class="input-group">
                                <span class="input-group-text"><?= $moneda ?></span>
                                <input type="text" id="diferencia" class="form-control form-control-lg" readonly>
                            </div>
                            <div id="diferenciaMsg" class="mt-1"></div>
                        </div>

                        <button type="submit" class="btn btn-secondary w-100 btn-lg"><i class="bi bi-lock-fill"></i> Confirmar Cierre</button>
                    </div>
                </div>
            </form>
        </div>
    </div>

    <div class="card mt-3">
        <div class="card-header"><i class="bi bi-printer"></i> Vista Previa Ticket de Cierre</div>
        <div class="card-body" id="ticketPreview">
            <div class="border p-3" style="max-width:350px;margin:0 auto;font-family:monospace;font-size:13px;">
                <div class="text-center mb-2">
                    <strong><?= $config['taller_nombre'] ?? APP_NAME ?></strong><br>
                    <?= $config['taller_direccion'] ?? '' ?><br>
                    RUC: <?= $config['taller_ruc'] ?? '' ?><br>
                    <?= str_repeat('=', 40) ?><br>
                    <strong>CIERRE DE CAJA</strong><br>
                    Fecha: <?= date('d/m/Y', strtotime($caja['fecha'])) ?><br>
                    Abierto por: <?= $caja['ua_nombre'] . ' ' . $caja['ua_apellidos'] ?><br>
                    <?= str_repeat('-', 40) ?><br>
                    Saldo Inicial: <?= $moneda ?> <?= number_format($caja['monto_inicial'], 2) ?><br>
                    Total Ingresos: <?= $moneda ?> <?= number_format($total_ingresos, 2) ?><br>
                    Total Egresos: <?= $moneda ?> <?= number_format($total_egresos, 2) ?><br>
                    <?= str_repeat('-', 40) ?><br>
                    Saldo Teórico: <?= $moneda ?> <?= number_format($saldo_teorico, 2) ?><br>
                    <?= str_repeat('=', 40) ?><br>
                    <em>Ticket generado el <?= date('d/m/Y H:i:s') ?></em>
                </div>
            </div>
            <div class="text-center mt-3">
                <button class="btn btn-outline-primary" onclick="window.print()"><i class="bi bi-printer"></i> Imprimir</button>
            </div>
        </div>
    </div>
</div>

<script>
$(document).ready(function() {
    var teorico = <?= $saldo_teorico ?>;

    $('#saldo_final_real').on('input', function() {
        var real = parseFloat($(this).val()) || 0;
        var diff = real - teorico;
        $('#diferencia').val(diff.toFixed(2));

        var msg = $('#diferenciaMsg');
        if (Math.abs(diff) < 0.01) {
            msg.html('<span class="badge bg-success fs-6">CUADRADA ✓</span>');
        } else {
            msg.html('<span class="badge bg-warning text-dark fs-6">Diferencia: ' + (diff > 0 ? '+' : '') + diff.toFixed(2) + '</span>');
        }
    });
});

$('#cierreForm').on('submit', function(e) {
    e.preventDefault();
    var form = this;
    var real = $('#saldo_final_real').val();
    if (!real || parseFloat(real) < 0) {
        Swal.fire('Error', 'Ingrese un saldo final real válido', 'error');
        return;
    }
    Swal.fire({
        title: '¿Confirmar cierre?',
        text: 'Una vez cerrada no podrá agregar más movimientos',
        icon: 'warning',
        showCancelButton: true,
        confirmButtonText: 'Sí, cerrar caja',
        cancelButtonText: 'Cancelar'
    }).then(function(result) {
        if (result.isConfirmed) {
            form.submit();
        }
    });
});
</script>
<?php require_once '../../includes/footer.php'; ?>
