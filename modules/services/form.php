<?php
$page_title = 'Nueva Orden de Trabajo';
require_once '../../includes/header.php';

$db = getDB();
$editando = false;
$wo = [
    'id' => '', 'numero' => '', 'quotation_id' => '', 'customer_id' => '', 'vehicle_id' => '',
    'mecanico_id' => '', 'ayudante_id' => '', 'fecha_ingreso' => date('Y-m-d H:i'),
    'fecha_estimada' => '', 'prioridad' => 'Normal', 'estado' => 'PENDIENTE',
    'observaciones' => '', 'descuento' => 0
];
$detalles = [];
$next_numero = '';

if (isset($_GET['id'])) {
    $stmt = $db->prepare("SELECT * FROM work_orders WHERE id = ?");
    $stmt->execute([$_GET['id']]);
    $data = $stmt->fetch();
    if ($data) {
        $wo = $data;
        $editando = true;
        $page_title = 'Editar OT ' . $wo['numero'];

        $stmt = $db->prepare("SELECT * FROM work_order_details WHERE work_order_id = ? ORDER BY id");
        $stmt->execute([$wo['id']]);
        $detalles = $stmt->fetchAll();
    }
}

if (!$editando) {
    $stmt = $db->query("SELECT COUNT(*) FROM work_orders");
    $count = (int)$stmt->fetchColumn();
    $next_numero = 'OT-' . str_pad($count + 1, 6, '0', STR_PAD_LEFT);

    $user = getCurrentUser();
    $wo['fecha_ingreso'] = date('Y-m-d H:i');
}

$stmt = $db->query("SELECT id, COALESCE(razon_social, CONCAT(nombres, ' ', apellidos)) AS nombre, numero_documento, celular FROM customers WHERE activo = 1 ORDER BY nombre ASC");
$customers = $stmt->fetchAll();

$stmt = $db->query("SELECT id, placa, marca, modelo, customer_id FROM vehicles WHERE activo = 1 ORDER BY placa ASC");
$vehicles = $stmt->fetchAll();

$stmt = $db->query("SELECT id, nombre, apellidos, dni FROM users WHERE rol = 'mecanico' AND activo = 1 ORDER BY nombre ASC");
$mecanicos = $stmt->fetchAll();

$stmt = $db->query("SELECT id, nombre, apellidos, dni FROM users WHERE rol = 'ayudante' AND activo = 1 ORDER BY nombre ASC");
$ayudantes = $stmt->fetchAll();

$stmt = $db->query("SELECT * FROM services_catalog WHERE activo = 1 ORDER BY categoria, nombre");
$services_catalog = $stmt->fetchAll();

$stmt = $db->query("SELECT id, nombre, codigo_interno, precio_venta, stock FROM products WHERE activo = 1 AND stock > 0 ORDER BY nombre ASC");
$products = $stmt->fetchAll();
?>
<div class="fade-in">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h5 class="mb-0"><i class="bi bi-wrench"></i> <?= $editando ? 'Editar ' . $wo['numero'] : 'Nueva Orden de Trabajo' ?></h5>
        <a href="list.php" class="btn btn-outline-secondary"><i class="bi bi-arrow-left"></i> Volver</a>
    </div>

    <form id="woForm" method="POST" action="save.php">
        <input type="hidden" name="id" value="<?= $wo['id'] ?>">
        <input type="hidden" name="numero" value="<?= $editando ? $wo['numero'] : $next_numero ?>">

        <div class="row">
            <div class="col-md-8">
                <div class="card">
                    <div class="card-header"><i class="bi bi-info-circle"></i> Información General</div>
                    <div class="card-body">
                        <div class="row mb-3">
                            <div class="col-md-3">
                                <label class="form-label">N° OT</label>
                                <input type="text" class="form-control" value="<?= $editando ? $wo['numero'] : $next_numero ?>" readonly>
                            </div>
                            <div class="col-md-3">
                                <label class="form-label">Fecha Ingreso</label>
                                <input type="datetime-local" name="fecha_ingreso" class="form-control" value="<?= date('Y-m-d\TH:i', strtotime($wo['fecha_ingreso'])) ?>" readonly>
                            </div>
                            <div class="col-md-3">
                                <label class="form-label">Fecha Estimada Entrega</label>
                                <input type="date" name="fecha_estimada" class="form-control" value="<?= $wo['fecha_estimada'] ?>">
                            </div>
                            <div class="col-md-3">
                                <label class="form-label">Prioridad</label>
                                <div class="d-flex gap-3 mt-2">
                                    <div class="form-check">
                                        <input class="form-check-input" type="radio" name="prioridad" value="Normal" id="pNormal" <?= $wo['prioridad'] === 'Normal' ? 'checked' : '' ?>>
                                        <label class="form-check-label" for="pNormal"><span class="badge bg-success">Normal</span></label>
                                    </div>
                                    <div class="form-check">
                                        <input class="form-check-input" type="radio" name="prioridad" value="Urgente" id="pUrgente" <?= $wo['prioridad'] === 'Urgente' ? 'checked' : '' ?>>
                                        <label class="form-check-label" for="pUrgente"><span class="badge bg-danger">Urgente</span></label>
                                    </div>
                                    <div class="form-check">
                                        <input class="form-check-input" type="radio" name="prioridad" value="Alta" id="pAlta" <?= $wo['prioridad'] === 'Alta' ? 'checked' : '' ?>>
                                        <label class="form-check-label" for="pAlta"><span class="badge bg-warning text-dark">Alta</span></label>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="row mb-3">
                            <div class="col-md-6">
                                <label class="form-label">Cliente <span class="text-danger">*</span></label>
                                <select name="customer_id" id="customer_id" class="form-select select2" required>
                                    <option value="">Seleccione un cliente</option>
                                    <?php foreach ($customers as $c): ?>
                                    <option value="<?= $c['id'] ?>" data-celular="<?= $c['celular'] ?>" <?= $wo['customer_id'] == $c['id'] ? 'selected' : '' ?>>
                                        <?= $c['nombre'] ?> (<?= $c['numero_documento'] ?>)
                                    </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Vehículo <span class="text-danger">*</span></label>
                                <select name="vehicle_id" id="vehicle_id" class="form-select select2" required>
                                    <option value="">Seleccione un vehículo</option>
                                    <?php foreach ($vehicles as $v): ?>
                                    <option value="<?= $v['id'] ?>" data-customer="<?= $v['customer_id'] ?>" <?= $wo['vehicle_id'] == $v['id'] ? 'selected' : '' ?>>
                                        <?= $v['placa'] ?> - <?= $v['marca'] ?> <?= $v['modelo'] ?>
                                    </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        </div>

                        <div class="row mb-3">
                            <div class="col-md-6">
                                <label class="form-label">Mecánico</label>
                                <select name="mecanico_id" class="form-select select2">
                                    <option value="">Seleccione un mecánico</option>
                                    <?php foreach ($mecanicos as $m): ?>
                                    <option value="<?= $m['id'] ?>" <?= $wo['mecanico_id'] == $m['id'] ? 'selected' : '' ?>>
                                        <?= $m['nombre'] . ' ' . $m['apellidos'] ?> (<?= $m['dni'] ?>)
                                    </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Ayudante</label>
                                <select name="ayudante_id" class="form-select select2">
                                    <option value="">Seleccione un ayudante</option>
                                    <?php foreach ($ayudantes as $a): ?>
                                    <option value="<?= $a['id'] ?>" <?= $wo['ayudante_id'] == $a['id'] ? 'selected' : '' ?>>
                                        <?= $a['nombre'] . ' ' . $a['apellidos'] ?> (<?= $a['dni'] ?>)
                                    </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Observaciones</label>
                            <textarea name="observaciones" class="form-control" rows="2"><?= $wo['observaciones'] ?></textarea>
                        </div>
                    </div>
                </div>

                <div class="card">
                    <div class="card-header d-flex justify-content-between align-items-center">
                        <span><i class="bi bi-gear"></i> Servicios</span>
                        <div>
                            <input type="text" id="serviceSearch" class="form-control form-control-sm" style="width:200px;display:inline-block" placeholder="Buscar servicio...">
                        </div>
                    </div>
                    <div class="card-body">
                        <div id="servicesContainer">
                            <?php $svc_idx = 0; foreach ($services_catalog as $s): ?>
                            <?php
                            $checked = false;
                            $price_mod = $s['precio'];
                            foreach ($detalles as $d) {
                                if ($d['tipo'] === 'SERVICIO' && strpos($d['descripcion'], '[' . $s['codigo'] . ']') === 0) {
                                    $checked = true;
                                    $price_mod = $d['precio_unitario'];
                                    break;
                                }
                            }
                            ?>
                            <div class="service-item mb-1">
                                <div class="form-check">
                                    <input class="form-check-input service-check" type="checkbox" name="services[<?= $svc_idx ?>][id]" value="<?= $s['id'] ?>" data-precio="<?= $s['precio'] ?>" data-codigo="<?= $s['codigo'] ?>" data-nombre="<?= $s['nombre'] ?>" <?= $checked ? 'checked' : '' ?>>
                                    <label class="form-check-label fw-semibold service-label">
                                        <?= $s['codigo'] ?> - <?= $s['nombre'] ?>
                                        <small class="text-muted">(<?= $s['categoria'] ?>)</small>
                                    </label>
                                    <div class="d-inline-block ms-3">
                                        <span class="text-muted small">Precio:</span>
                                        <input type="number" step="0.01" name="services[<?= $svc_idx ?>][precio]" class="form-control form-control-sm d-inline-block service-price" style="width:100px" value="<?= $price_mod ?>" <?= $checked ? '' : 'disabled' ?>>
                                    </div>
                                </div>
                            </div>
                            <?php $svc_idx++; endforeach; ?>
                        </div>
                    </div>
                </div>

                <div class="card">
                    <div class="card-header d-flex justify-content-between align-items-center">
                        <span><i class="bi bi-box-seam"></i> Repuestos (Productos)</span>
                        <button type="button" class="btn btn-sm btn-outline-primary" onclick="addProductRow()"><i class="bi bi-plus-circle"></i> Agregar</button>
                    </div>
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table table-sm" id="productsTable">
                                <thead>
                                    <tr>
                                        <th style="width:40%">Producto</th>
                                        <th style="width:80px">Cant.</th>
                                        <th style="width:120px">P. Unit.</th>
                                        <th style="width:120px">Subtotal</th>
                                        <th style="width:40px"></th>
                                    </tr>
                                </thead>
                                <tbody id="productsBody">
                                    <?php
                                    $prod_idx = 0;
                                    foreach ($detalles as $d):
                                        if ($d['tipo'] === 'REPUESTO'):
                                    ?>
                                    <tr class="product-row">
                                        <td>
                                            <select name="products[<?= $prod_idx ?>][id]" class="form-select form-select-sm product-select">
                                                <option value="">Seleccionar</option>
                                                <?php foreach ($products as $p): ?>
                                                <option value="<?= $p['id'] ?>" data-nombre="<?= $p['nombre'] ?>" data-precio="<?= $p['precio_venta'] ?>" data-stock="<?= $p['stock'] ?>" <?= (isset($d['item_id']) && $d['item_id'] == $p['id']) ? 'selected' : '' ?>><?= $p['codigo_interno'] ?> - <?= $p['nombre'] ?></option>
                                                <?php endforeach; ?>
                                            </select>
                                        </td>
                                        <td><input type="number" name="products[<?= $prod_idx ?>][cantidad]" class="form-control form-control-sm product-qty" value="<?= $d['cantidad'] ?>" min="1"></td>
                                        <td><input type="number" step="0.01" name="products[<?= $prod_idx ?>][precio]" class="form-control form-control-sm product-price" value="<?= $d['precio_unitario'] ?>"></td>
                                        <td class="product-subtotal fw-bold">S/ <?= number_format($d['subtotal'], 2) ?></td>
                                        <td><button type="button" class="btn btn-sm btn-danger" onclick="this.closest('tr').remove();calcTotals();"><i class="bi bi-x"></i></button></td>
                                        <input type="hidden" name="products[<?= $prod_idx ?>][tipo]" value="REPUESTO">
                                    </tr>
                                    <?php
                                        $prod_idx++;
                                        endif;
                                    endforeach;
                                    ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>

                <div class="card">
                    <div class="card-header d-flex justify-content-between align-items-center">
                        <span><i class="bi bi-pencil-square"></i> Productos Manuales</span>
                        <button type="button" class="btn btn-sm btn-outline-primary" onclick="addManualRow()"><i class="bi bi-plus-circle"></i> Agregar</button>
                    </div>
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table table-sm" id="manualTable">
                                <thead>
                                    <tr>
                                        <th style="width:40%">Descripción</th>
                                        <th style="width:80px">Cant.</th>
                                        <th style="width:120px">P. Unit.</th>
                                        <th style="width:120px">Subtotal</th>
                                        <th style="width:40px"></th>
                                    </tr>
                                </thead>
                                <tbody id="manualBody">
                                    <?php
                                    $man_idx = 0;
                                    foreach ($detalles as $d):
                                        if ($d['tipo'] === 'MANUAL'):
                                    ?>
                                    <tr class="manual-row">
                                        <td><input type="text" name="manual[<?= $man_idx ?>][descripcion]" class="form-control form-control-sm" value="<?= $d['descripcion'] ?>" placeholder="Descripción"></td>
                                        <td><input type="number" name="manual[<?= $man_idx ?>][cantidad]" class="form-control form-control-sm manual-qty" value="<?= $d['cantidad'] ?>" min="1"></td>
                                        <td><input type="number" step="0.01" name="manual[<?= $man_idx ?>][precio]" class="form-control form-control-sm manual-price" value="<?= $d['precio_unitario'] ?>"></td>
                                        <td class="manual-subtotal fw-bold">S/ <?= number_format($d['subtotal'], 2) ?></td>
                                        <td><button type="button" class="btn btn-sm btn-danger" onclick="this.closest('tr').remove();calcTotals();"><i class="bi bi-x"></i></button></td>
                                    </tr>
                                    <?php
                                        $man_idx++;
                                        endif;
                                    endforeach;
                                    ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-md-4">
                <div class="card sticky-top" style="top:20px;">
                    <div class="card-header"><i class="bi bi-calculator"></i> Totales</div>
                    <div class="card-body">
                        <div class="mb-3">
                            <label class="form-label">Descuento (S/)</label>
                            <input type="number" step="0.01" name="descuento" id="descuento" class="form-control" value="<?= $wo['descuento'] ?>" min="0" oninput="calcTotals()">
                        </div>
                        <hr>
                        <div class="d-flex justify-content-between mb-2">
                            <span>Subtotal Servicios:</span>
                            <strong id="totalServicios">S/ 0.00</strong>
                        </div>
                        <div class="d-flex justify-content-between mb-2">
                            <span>Subtotal Repuestos:</span>
                            <strong id="totalRepuestos">S/ 0.00</strong>
                        </div>
                        <div class="d-flex justify-content-between mb-2">
                            <span>Subtotal:</span>
                            <strong id="subtotalDisplay">S/ 0.00</strong>
                        </div>
                        <div class="d-flex justify-content-between mb-2">
                            <span>Descuento:</span>
                            <strong id="descuentoDisplay">S/ 0.00</strong>
                        </div>
                        <div class="d-flex justify-content-between mb-2">
                            <span>IGV (18%):</span>
                            <strong id="igvDisplay">S/ 0.00</strong>
                        </div>
                        <hr>
                        <div class="d-flex justify-content-between mb-3">
                            <span class="h5">Total:</span>
                            <strong class="h5 text-primary" id="totalDisplay">S/ 0.00</strong>
                        </div>

                        <input type="hidden" name="total_servicios" id="input_total_servicios" value="0">
                        <input type="hidden" name="total_repuestos" id="input_total_repuestos" value="0">
                        <input type="hidden" name="subtotal" id="input_subtotal" value="0">
                        <input type="hidden" name="total" id="input_total" value="0">

                        <div class="d-grid gap-2">
                            <button type="submit" name="accion" value="borrador" class="btn btn-secondary"><i class="bi bi-save"></i> Guardar Borrador</button>
                            <button type="button" class="btn btn-success" onclick="enviarWhatsApp()"><i class="bi bi-whatsapp"></i> Enviar WhatsApp</button>
                            <button type="submit" name="accion" value="generar" class="btn btn-primary"><i class="bi bi-file-earmark-pdf"></i> Generar OT</button>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </form>
</div>

<script>
let prodIdx = <?= $prod_idx ?>;
let manIdx = <?= $man_idx ?>;

$(document).ready(function() {
    initSelect2();
    calcTotals();

    $('#customer_id').on('change', function() {
        const cid = $(this).val();
        $('#vehicle_id option').each(function() {
            if ($(this).data('customer') == cid || $(this).val() === '') {
                $(this).show();
            } else {
                $(this).hide();
            }
        });
        $('#vehicle_id').val('').trigger('change');
    });

    if ($('#customer_id').val()) {
        $('#customer_id').trigger('change');
    }

    $(document).on('change', '.service-check', function() {
        const priceInput = $(this).closest('.service-item').find('.service-price');
        priceInput.prop('disabled', !this.checked);
        if (this.checked) {
            priceInput.val($(this).data('precio'));
        }
        calcTotals();
    });

    $(document).on('input', '.service-price, .product-qty, .product-price, .manual-qty, .manual-price', function() {
        calcTotals();
    });

    $(document).on('change', '.product-select', function() {
        const opt = $(this).find(':selected');
        const row = $(this).closest('tr');
        if (opt.val()) {
            row.find('.product-price').val(opt.data('precio'));
        }
        calcTotals();
    });

    $(document).on('input', '.product-qty, .product-price', function() {
        calcTotals();
    });

    $('#serviceSearch').on('keyup', function() {
        const q = $(this).val().toLowerCase();
        $('.service-item').each(function() {
            const txt = $(this).find('.service-label').text().toLowerCase();
            $(this).toggle(txt.indexOf(q) > -1);
        });
    });
});

function initSelect2() {
    if (typeof $.fn.select2 !== 'undefined') {
        $('.select2').select2({ theme: 'bootstrap-5', width: '100%' });
    }
}

function addProductRow() {
    const html = `<tr class="product-row">
        <td>
            <select name="products[${prodIdx}][id]" class="form-select form-select-sm product-select">
                <option value="">Seleccionar</option>
                <?php foreach ($products as $p): ?>
                <option value="<?= $p['id'] ?>" data-nombre="<?= $p['nombre'] ?>" data-precio="<?= $p['precio_venta'] ?>" data-stock="<?= $p['stock'] ?>"><?= $p['codigo_interno'] ?> - <?= $p['nombre'] ?></option>
                <?php endforeach; ?>
            </select>
        </td>
        <td><input type="number" name="products[${prodIdx}][cantidad]" class="form-control form-control-sm product-qty" value="1" min="1"></td>
        <td><input type="number" step="0.01" name="products[${prodIdx}][precio]" class="form-control form-control-sm product-price" value="0"></td>
        <td class="product-subtotal fw-bold">S/ 0.00</td>
        <td><button type="button" class="btn btn-sm btn-danger" onclick="this.closest('tr').remove();calcTotals();"><i class="bi bi-x"></i></button></td>
        <input type="hidden" name="products[${prodIdx}][tipo]" value="REPUESTO">
    </tr>`;
    $('#productsBody').append(html);
    prodIdx++;
}

function addManualRow() {
    const html = `<tr class="manual-row">
        <td><input type="text" name="manual[${manIdx}][descripcion]" class="form-control form-control-sm" placeholder="Descripción"></td>
        <td><input type="number" name="manual[${manIdx}][cantidad]" class="form-control form-control-sm manual-qty" value="1" min="1"></td>
        <td><input type="number" step="0.01" name="manual[${manIdx}][precio]" class="form-control form-control-sm manual-price" value="0"></td>
        <td class="manual-subtotal fw-bold">S/ 0.00</td>
        <td><button type="button" class="btn btn-sm btn-danger" onclick="this.closest('tr').remove();calcTotals();"><i class="bi bi-x"></i></button></td>
    </tr>`;
    $('#manualBody').append(html);
    manIdx++;
}

function calcTotals() {
    let totalSvc = 0;
    $('.service-check:checked').each(function() {
        const price = parseFloat($(this).closest('.service-item').find('.service-price').val()) || 0;
        totalSvc += price;
    });

    let totalProd = 0;
    $('#productsBody tr').each(function() {
        const qty = parseInt($(this).find('.product-qty').val()) || 0;
        const price = parseFloat($(this).find('.product-price').val()) || 0;
        const sub = qty * price;
        $(this).find('.product-subtotal').text('S/ ' + sub.toFixed(2));
        totalProd += sub;
    });

    let totalMan = 0;
    $('#manualBody tr').each(function() {
        const qty = parseInt($(this).find('.manual-qty').val()) || 0;
        const price = parseFloat($(this).find('.manual-price').val()) || 0;
        const sub = qty * price;
        $(this).find('.manual-subtotal').text('S/ ' + sub.toFixed(2));
        totalMan += sub;
    });

    const subtotal = totalSvc + totalProd + totalMan;
    const descuento = parseFloat($('#descuento').val()) || 0;
    const baseImponible = subtotal - descuento;
    const igv = baseImponible * 0.18;
    const total = baseImponible + igv;

    $('#totalServicios').text('S/ ' + totalSvc.toFixed(2));
    $('#totalRepuestos').text('S/ ' + (totalProd + totalMan).toFixed(2));
    $('#subtotalDisplay').text('S/ ' + subtotal.toFixed(2));
    $('#descuentoDisplay').text('S/ ' + descuento.toFixed(2));
    $('#igvDisplay').text('S/ ' + igv.toFixed(2));
    $('#totalDisplay').text('S/ ' + total.toFixed(2));

    $('#input_total_servicios').val(totalSvc.toFixed(2));
    $('#input_total_repuestos').val((totalProd + totalMan).toFixed(2));
    $('#input_subtotal').val(subtotal.toFixed(2));
    $('#input_total').val(total.toFixed(2));
}

function enviarWhatsApp() {
    const celular = $('#customer_id').find(':selected').data('celular');
    if (!celular) {
        Swal.fire('Aviso', 'El cliente no tiene celular registrado', 'warning');
        return;
    }
    const ot = $('input[name="numero"]').val();
    const total = $('#totalDisplay').text();
    const msg = encodeURIComponent(`Hola *${$('#customer_id').find(':selected').text().split(' (')[0]}*, su Orden de Trabajo *${ot}* ha sido registrada. Total: ${total}. Atte. Taller El Mecánico`);
    window.open(`https://wa.me/51${celular}?text=${msg}`, '_blank');
}
</script>
<?php require_once '../../includes/footer.php'; ?>
