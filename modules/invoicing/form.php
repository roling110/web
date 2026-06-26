<?php
$page_title = 'Nueva Factura';
require_once '../../includes/header.php';

$db = getDB();
$user = getCurrentUser();

$wo_id = $_GET['work_order_id'] ?? 0;
$work_order = null;
$detalles = [];

if ($wo_id) {
    $stmt = $db->prepare("SELECT wo.*,
            COALESCE(c.razon_social, CONCAT(c.nombres, ' ', c.apellidos)) AS customer_name,
            c.tipo_documento, c.numero_documento, c.direccion AS customer_direccion, c.celular AS customer_celular, c.email AS customer_email,
            v.placa, v.marca, v.modelo, v.anio, v.color, v.tipo AS vehicle_tipo, v.kilometraje,
            m.nombre AS mecanico_nombre, m.apellidos AS mecanico_apellidos
            FROM work_orders wo
            LEFT JOIN customers c ON wo.customer_id = c.id AND c.activo = 1
            LEFT JOIN vehicles v ON wo.vehicle_id = v.id AND v.activo = 1
            LEFT JOIN users m ON wo.mecanico_id = m.id
            WHERE wo.id = ? AND wo.estado IN ('FINALIZADO', 'ENTREGADO')");
    $stmt->execute([$wo_id]);
    $work_order = $stmt->fetch();

    if ($work_order) {
        $stmt = $db->prepare("SELECT * FROM work_order_details WHERE work_order_id = ? ORDER BY id");
        $stmt->execute([$wo_id]);
        $detalles = $stmt->fetchAll();
    }
}

$stmt = $db->query("SELECT wo.id, wo.numero,
        COALESCE(c.razon_social, CONCAT(c.nombres, ' ', c.apellidos)) AS customer_name,
        v.placa
        FROM work_orders wo
        LEFT JOIN customers c ON wo.customer_id = c.id AND c.activo = 1
        LEFT JOIN vehicles v ON wo.vehicle_id = v.id AND v.activo = 1
        WHERE wo.estado IN ('FINALIZADO', 'ENTREGADO')
        ORDER BY wo.created_at DESC");
$work_orders = $stmt->fetchAll();

$igv_percent = floatval(getConfig('igv') ?: 18);
$moneda = getConfig('moneda') ?: 'S/';
?>
<div class="fade-in">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h5 class="mb-0"><i class="bi bi-receipt"></i> Nueva Factura</h5>
        <a href="list.php" class="btn btn-outline-secondary"><i class="bi bi-arrow-left"></i> Volver</a>
    </div>

    <form id="invoiceForm" method="POST" action="save.php">
        <div class="row">
            <div class="col-md-8">
                <div class="card mb-3">
                    <div class="card-header"><i class="bi bi-info-circle"></i> Datos del Comprobante</div>
                    <div class="card-body">
                        <div class="row mb-3">
                            <div class="col-md-8">
                                <label class="form-label">Orden de Trabajo <span class="text-danger">*</span></label>
                                <select name="work_order_id" id="work_order_id" class="form-select select2" required>
                                    <option value="">Seleccione una OT finalizada</option>
                                    <?php foreach ($work_orders as $wo): ?>
                                    <option value="<?= $wo['id'] ?>" <?= $wo_id == $wo['id'] ? 'selected' : '' ?>>
                                        <?= $wo['numero'] ?> - <?= $wo['customer_name'] ?> (<?= $wo['placa'] ?>)
                                    </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label">Tipo Comprobante</label>
                                <div class="mt-2">
                                    <div class="form-check form-check-inline">
                                        <input class="form-check-input" type="radio" name="tipo" id="tipoBoleta" value="BOLETA" checked>
                                        <label class="form-check-label" for="tipoBoleta">BOLETA</label>
                                    </div>
                                    <div class="form-check form-check-inline">
                                        <input class="form-check-input" type="radio" name="tipo" id="tipoFactura" value="FACTURA">
                                        <label class="form-check-label" for="tipoFactura">FACTURA</label>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="card mb-3">
                    <div class="card-header"><i class="bi bi-person"></i> Datos del Cliente</div>
                    <div class="card-body" id="customerData">
                        <p class="text-muted mb-0"><em>Seleccione una orden de trabajo para cargar datos del cliente</em></p>
                    </div>
                </div>

                <div class="card mb-3">
                    <div class="card-header"><i class="bi bi-truck"></i> Vehículo y Mecánico</div>
                    <div class="card-body" id="vehicleData">
                        <p class="text-muted mb-0"><em>Seleccione una orden de trabajo para cargar datos</em></p>
                    </div>
                </div>

                <div class="card mb-3">
                    <div class="card-header"><i class="bi bi-list-check"></i> Detalle de Servicios / Repuestos</div>
                    <div class="card-body p-0">
                        <div class="table-responsive">
                            <table class="table table-striped mb-0" id="detailTable">
                                <thead>
                                    <tr>
                                        <th>Descripción</th>
                                        <th style="width:80px">Cant.</th>
                                        <th style="width:120px">P. Unit.</th>
                                        <th style="width:120px">Subtotal</th>
                                    </tr>
                                </thead>
                                <tbody id="detailBody">
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-md-4">
                <div class="card mb-3 position-sticky" style="top:20px;">
                    <div class="card-header"><i class="bi bi-calculator"></i> Totales</div>
                    <div class="card-body">
                        <div class="d-flex justify-content-between mb-2">
                            <span>Subtotal:</span>
                            <strong id="displaySubtotal"><?= $moneda ?> 0.00</strong>
                        </div>
                        <div class="d-flex justify-content-between mb-2">
                            <span>IGV (<?= $igv_percent ?>%):</span>
                            <strong id="displayIgv"><?= $moneda ?> 0.00</strong>
                        </div>
                        <hr>
                        <div class="d-flex justify-content-between mb-3">
                            <span class="h5">Total:</span>
                            <strong class="h5 text-primary" id="displayTotal"><?= $moneda ?> 0.00</strong>
                        </div>

                        <input type="hidden" name="subtotal" id="inputSubtotal" value="0">
                        <input type="hidden" name="igv" id="inputIgv" value="0">
                        <input type="hidden" name="total" id="inputTotal" value="0">

                        <hr>
                        <div class="mb-3">
                            <label class="form-label">Forma de Pago</label>
                            <select name="forma_pago" class="form-select" id="formaPago">
                                <option value="EFECTIVO">EFECTIVO</option>
                                <option value="TARJETA">TARJETA</option>
                                <option value="TRANSFERENCIA">TRANSFERENCIA</option>
                                <option value="YAPE">YAPE</option>
                                <option value="PLIN">PLIN</option>
                                <option value="CREDITO">CRÉDITO</option>
                            </select>
                        </div>

                        <div class="mb-3" id="montoRecibidoGroup">
                            <label class="form-label">Monto Recibido</label>
                            <input type="number" step="0.01" name="monto_recibido" id="montoRecibido" class="form-control" value="0" min="0">
                        </div>

                        <div class="d-flex justify-content-between mb-3" id="vueltoGroup">
                            <span>Vuelto:</span>
                            <strong class="text-success" id="displayVuelto"><?= $moneda ?> 0.00</strong>
                        </div>

                        <div class="d-grid">
                            <button type="submit" class="btn btn-success btn-lg"><i class="bi bi-cloud-upload"></i> Generar y Enviar a SUNAT</button>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </form>
</div>

<script>
$(document).ready(function() {
    initSelect2();

    $('.select2').on('select2:select', function(e) {
        const woId = $(this).val();
        if (woId) {
            loadWorkOrderData(woId);
        }
    });

    if ($('#work_order_id').val()) {
        $('#work_order_id').trigger('select2:select');
    }

    $(document).on('input', '#montoRecibido', function() {
        calcVuelto();
    });

    $('#formaPago').on('change', function() {
        if ($(this).val() === 'CREDITO') {
            $('#montoRecibidoGroup').hide();
            $('#vueltoGroup').hide();
        } else {
            $('#montoRecibidoGroup').show();
            $('#vueltoGroup').show();
            calcVuelto();
        }
    });
});

function initSelect2() {
    if (typeof $.fn.select2 !== 'undefined') {
        $('.select2').select2({ theme: 'bootstrap-5', width: '100%' });
    }
}

function loadWorkOrderData(woId) {
    $.ajax({
        url: 'ajax_get_work_order.php',
        method: 'GET',
        data: { id: woId },
        dataType: 'json',
        success: function(res) {
            if (res.success) {
                renderCustomerData(res.data);
                renderVehicleData(res.data);
                renderDetails(res.data.detalles);
                renderCheckTipo(res.data);
                calcTotals(res.data.detalles);
            } else {
                Swal.fire('Error', res.message, 'error');
            }
        },
        error: function() {
            Swal.fire('Error', 'No se pudo cargar la orden de trabajo', 'error');
        }
    });
}

function renderCustomerData(data) {
    const docType = data.tipo_documento || 'DNI';
    const docNum = data.numero_documento || '-';
    const name = data.customer_name || '-';
    const dir = data.customer_direccion || '-';
    const cel = data.customer_celular || '-';
    const email = data.customer_email || '-';
    $('#customerData').html(`
        <div class="row">
            <div class="col-md-6">
                <p class="mb-1"><strong>${name}</strong></p>
                <p class="mb-1 text-muted">${docType}: ${docNum}</p>
                <p class="mb-1 text-muted"><i class="bi bi-geo-alt"></i> ${dir}</p>
            </div>
            <div class="col-md-6">
                <p class="mb-1 text-muted"><i class="bi bi-telephone"></i> ${cel}</p>
                <p class="mb-1 text-muted"><i class="bi bi-envelope"></i> ${email}</p>
            </div>
        </div>
    `);
}

function renderVehicleData(data) {
    const mech = data.mecanico_nombre ? data.mecanico_nombre + ' ' + data.mecanico_apellidos : '-';
    $('#vehicleData').html(`
        <div class="row">
            <div class="col-md-6">
                <p class="mb-1"><strong>${data.placa || '-'}</strong> - ${data.marca || '-'} ${data.modelo || '-'}</p>
                <p class="mb-1 text-muted">${data.vehicle_tipo || '-'} | ${data.anio || '-'} | ${data.color || '-'}</p>
            </div>
            <div class="col-md-6">
                <p class="mb-1 text-muted"><i class="bi bi-person-gear"></i> Mecánico: ${mech}</p>
            </div>
        </div>
    `);
}

function renderDetails(detalles) {
    let html = '';
    if (!detalles || detalles.length === 0) {
        html = '<tr><td colspan="4" class="text-center text-muted">Sin servicios registrados</td></tr>';
    } else {
        detalles.forEach(function(d) {
            html += `<tr>
                <td>${d.descripcion}</td>
                <td class="text-center">${d.cantidad}</td>
                <td class="text-end">S/ ${parseFloat(d.precio_unitario).toFixed(2)}</td>
                <td class="text-end fw-bold">S/ ${parseFloat(d.subtotal).toFixed(2)}</td>
            </tr>`;
        });
    }
    $('#detailBody').html(html);
}

function renderCheckTipo(data) {
    if (data.tipo_documento === 'RUC') {
        $('#tipoFactura').prop('disabled', false);
        $('#tipoFactura').prop('checked', true);
    } else {
        $('#tipoFactura').prop('disabled', true);
        $('#tipoBoleta').prop('checked', true);
    }
}

function calcTotals(detalles) {
    let subtotal = 0;
    if (detalles) {
        detalles.forEach(function(d) {
            subtotal += parseFloat(d.subtotal) || 0;
        });
    }
    const igvRate = <?= $igv_percent ?> / 100;
    const igv = subtotal * igvRate;
    const total = subtotal + igv;

    $('#displaySubtotal').text('<?= $moneda ?> ' + subtotal.toFixed(2));
    $('#displayIgv').text('<?= $moneda ?> ' + igv.toFixed(2));
    $('#displayTotal').text('<?= $moneda ?> ' + total.toFixed(2));

    $('#inputSubtotal').val(subtotal.toFixed(2));
    $('#inputIgv').val(igv.toFixed(2));
    $('#inputTotal').val(total.toFixed(2));

    calcVuelto();
}

function calcVuelto() {
    const total = parseFloat($('#inputTotal').val()) || 0;
    const recibido = parseFloat($('#montoRecibido').val()) || 0;
    const vuelto = Math.max(0, recibido - total);
    $('#displayVuelto').text('<?= $moneda ?> ' + vuelto.toFixed(2));
}
</script>
<?php require_once '../../includes/footer.php'; ?>
