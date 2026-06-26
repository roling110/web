<?php
$page_title = 'Enviar a SUNAT';
require_once '../../includes/header.php';

$db = getDB();
$id = $_GET['id'] ?? 0;

$stmt = $db->prepare("SELECT i.*,
        COALESCE(c.razon_social, CONCAT(c.nombres, ' ', c.apellidos)) AS customer_name,
        c.numero_documento AS customer_doc
        FROM invoices i
        LEFT JOIN customers c ON i.customer_id = c.id AND c.activo = 1
        WHERE i.id = ?");
$stmt->execute([$id]);
$inv = $stmt->fetch();

if (!$inv) {
    $_SESSION['error'] = 'Comprobante no encontrado';
    header('Location: list.php');
    exit;
}

if ($inv['estado_sunat'] !== 'GENERADO' && $inv['estado_sunat'] !== 'ENVIADO') {
    $_SESSION['error'] = 'El comprobante ya fue procesado por SUNAT';
    header('Location: view.php?id=' . $id);
    exit;
}

$config = getAllConfig();
$sunat_ambiente = $config['sunat_ambiente'] ?? 'PRUEBAS';
?>
<style>
.sunat-send-container { max-width: 600px; margin: 40px auto; }
.step-item { display: flex; align-items: center; padding: 12px 16px; margin-bottom: 8px; border-radius: 8px; background: #f8f9fa; transition: all 0.3s; }
.step-item.active { background: #fff3cd; border-left: 4px solid #ffc107; }
.step-item.completed { background: #d1e7dd; border-left: 4px solid #198754; }
.step-item.error { background: #f8d7da; border-left: 4px solid #dc3545; }
.step-icon { width: 32px; height: 32px; border-radius: 50%; display: flex; align-items: center; justify-content: center; margin-right: 12px; font-weight: bold; font-size: 14px; }
.step-icon.pending { background: #e9ecef; color: #6c757d; }
.step-icon.running { background: #ffc107; color: #000; }
.step-icon.done { background: #198754; color: #fff; }
.step-icon.fail { background: #dc3545; color: #fff; }
.step-text { flex: 1; }
.step-status { font-size: 18px; }
</style>

<div class="fade-in">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h5 class="mb-0"><i class="bi bi-cloud-upload"></i> Enviar a SUNAT</h5>
        <a href="view.php?id=<?= $id ?>" class="btn btn-outline-secondary"><i class="bi bi-arrow-left"></i> Volver</a>
    </div>

    <div class="card mb-3">
        <div class="card-body">
            <div class="row">
                <div class="col-md-6">
                    <p class="mb-1"><strong>Comprobante:</strong> <?= $inv['numero'] ?></p>
                    <p class="mb-1"><strong>Cliente:</strong> <?= $inv['customer_name'] ?> (<?= $inv['customer_doc'] ?>)</p>
                </div>
                <div class="col-md-6 text-md-end">
                    <p class="mb-1"><strong>Ambiente:</strong>
                        <span class="badge <?= $sunat_ambiente === 'PRUEBAS' ? 'bg-warning text-dark' : 'bg-success' ?>"><?= $sunat_ambiente ?></span>
                    </p>
                    <p class="mb-1"><strong>Total:</strong> S/ <?= number_format($inv['total'], 2) ?></p>
                </div>
            </div>
        </div>
    </div>

    <div class="card">
        <div class="card-header"><i class="bi bi-arrow-repeat"></i> Proceso de Envío</div>
        <div class="card-body">
            <div class="sunat-send-container">
                <div id="step1" class="step-item active">
                    <div class="step-icon running" id="icon1"><i class="bi bi-hourglass-split"></i></div>
                    <div class="step-text">
                        <strong>Generando XML</strong><br>
                        <small class="text-muted">Creando archivo XML del comprobante</small>
                    </div>
                    <div class="step-status" id="status1"></div>
                </div>
                <div id="step2" class="step-item">
                    <div class="step-icon pending" id="icon2"><i class="bi bi-hourglass"></i></div>
                    <div class="step-text">
                        <strong>Firmando XML</strong><br>
                        <small class="text-muted">Aplicando firma digital</small>
                    </div>
                    <div class="step-status" id="status2"></div>
                </div>
                <div id="step3" class="step-item">
                    <div class="step-icon pending" id="icon3"><i class="bi bi-hourglass"></i></div>
                    <div class="step-text">
                        <strong>Enviando a OSE</strong><br>
                        <small class="text-muted">Transmitiendo a SUNAT/OSE</small>
                    </div>
                    <div class="step-status" id="status3"></div>
                </div>
                <div id="step4" class="step-item">
                    <div class="step-icon pending" id="icon4"><i class="bi bi-hourglass"></i></div>
                    <div class="step-text">
                        <strong>CDR recibido</strong><br>
                        <small class="text-muted">Procesando constancia de recepción</small>
                    </div>
                    <div class="step-status" id="status4"></div>
                </div>
            </div>

            <div id="resultMessage" class="alert d-none mt-3"></div>

            <div class="d-grid mt-3">
                <button id="btnSend" class="btn btn-success btn-lg" onclick="startSend()">
                    <i class="bi bi-cloud-upload"></i> Iniciar Envío a SUNAT
                </button>
                <button id="btnRetry" class="btn btn-warning btn-lg d-none" onclick="startSend()">
                    <i class="bi bi-arrow-clockwise"></i> Reintentar
                </button>
            </div>
        </div>
    </div>
</div>

<script>
function startSend() {
    $('#btnSend').prop('disabled', true).html('<span class="spinner-border spinner-border-sm"></span> Enviando...');
    $('#btnRetry').addClass('d-none');
    $('#resultMessage').addClass('d-none');

    resetSteps();
    simulateStep(1, 1500, function() {
        simulateStep(2, 1200, function() {
            simulateStep(3, 2000, function() {
                simulateStep(4, 1800, function() {
                    completeSend();
                });
            });
        });
    });
}

function resetSteps() {
    for (let i = 1; i <= 4; i++) {
        $(`#step${i}`).removeClass('completed error').addClass('active');
        $(`#icon${i}`).removeClass('done fail pending running').addClass('running').html('<i class="bi bi-hourglass-split"></i>');
        $(`#status${i}`).html('');
    }
}

function simulateStep(step, delay, callback) {
    setTimeout(function() {
        if (step === 4) {
            $.ajax({
                url: 'sunat_process.php',
                method: 'POST',
                data: { id: <?= $id ?>, action: 'send' },
                dataType: 'json',
                success: function(res) {
                    if (res.success) {
                        $(`#step${step}`).removeClass('active').addClass('completed');
                        $(`#icon${step}`).removeClass('running').addClass('done').html('<i class="bi bi-check-lg"></i>');
                        $(`#status${step}`).html('<span class="text-success"><i class="bi bi-check-circle"></i> ACEPTADO</span>');
                        if (callback) callback();
                    } else {
                        $(`#step${step}`).removeClass('active').addClass('error');
                        $(`#icon${step}`).removeClass('running').addClass('fail').html('<i class="bi bi-x-lg"></i>');
                        $(`#status${step}`).html('<span class="text-danger"><i class="bi bi-exclamation-circle"></i> RECHAZADO</span>');
                        showResult('error', 'El comprobante fue rechazado por SUNAT: ' + (res.message || 'Error'));
                    }
                },
                error: function() {
                    $(`#step${step}`).removeClass('active').addClass('error');
                    $(`#icon${step}`).removeClass('running').addClass('fail').html('<i class="bi bi-x-lg"></i>');
                    $(`#status${step}`).html('<span class="text-danger"><i class="bi bi-exclamation-circle"></i> ERROR</span>');
                    showResult('error', 'Error de conexión al procesar el envío');
                }
            });
        } else {
            $(`#step${step}`).removeClass('active').addClass('completed');
            $(`#icon${step}`).removeClass('running').addClass('done').html('<i class="bi bi-check-lg"></i>');
            $(`#status${step}`).html('<span class="text-success"><i class="bi bi-check-circle"></i> OK</span>');
            if (step < 3) {
                $(`#step${step + 1}`).addClass('active');
                $(`#icon${step + 1}`).removeClass('pending').addClass('running').html('<i class="bi bi-hourglass-split"></i>');
            }
            if (callback) callback();
        }
    }, delay);
}

function completeSend() {
    showResult('success', 'Comprobante enviado y ACEPTADO por SUNAT correctamente.');
    $('#btnSend').prop('disabled', false).html('<i class="bi bi-check-circle"></i> Envío Completado');
    setTimeout(function() {
        window.location.href = 'view.php?id=<?= $id ?>';
    }, 2000);
}

function showResult(type, message) {
    const alert = $('#resultMessage');
    alert.removeClass('d-none alert-success alert-danger').addClass(type === 'success' ? 'alert-success' : 'alert-danger');
    alert.html(message);
    $('#btnSend').prop('disabled', false).html('<i class="bi bi-cloud-upload"></i> Iniciar Envío a SUNAT');
    $('#btnRetry').removeClass('d-none');
}
</script>
<?php require_once '../../includes/footer.php'; ?>
