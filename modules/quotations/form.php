<?php
$page_title = 'Nueva Cotización';
require_once '../../includes/header.php';

$db = getDB();
$editando = false;
$q = [
    'id' => '', 'numero' => '', 'customer_id' => '', 'vehicle_id' => '',
    'subtotal' => 0, 'descuento_global' => 0, 'tipo_descuento_global' => 'monto',
    'motivo_descuento_global' => '', 'total_servicios' => 0, 'total_repuestos' => 0,
    'total' => 0, 'ahorro_cliente' => 0, 'estado' => 'BORRADOR', 'notas' => ''
];
$detalles = [];
$priceChanges = [];
$next_numero = '';

if (isset($_GET['id'])) {
    $stmt = $db->prepare("SELECT * FROM quotations WHERE id = ?");
    $stmt->execute([$_GET['id']]);
    $data = $stmt->fetch();
    if ($data) {
        $q = $data;
        $editando = true;
        $page_title = 'Editar Cotización ' . $q['numero'];

        $stmt = $db->prepare("SELECT * FROM quotation_details WHERE quotation_id = ? ORDER BY id");
        $stmt->execute([$q['id']]);
        $detalles = $stmt->fetchAll();

        $stmt = $db->prepare("SELECT * FROM price_change_history WHERE quotation_id = ? ORDER BY created_at");
        $stmt->execute([$q['id']]);
        $priceChanges = $stmt->fetchAll();
    }
}

if (!$editando) {
    $stmt = $db->query("SELECT COUNT(*) FROM quotations");
    $count = (int)$stmt->fetchColumn();
    $next_numero = 'COT-' . str_pad($count + 1, 6, '0', STR_PAD_LEFT);
}

$user = getCurrentUser();

$stmt = $db->query("SELECT id, COALESCE(razon_social, CONCAT(nombres, ' ', apellidos)) AS nombre, numero_documento, celular FROM customers WHERE activo = 1 ORDER BY nombre ASC");
$customers = $stmt->fetchAll();

$stmt = $db->query("SELECT id, placa, marca, modelo, customer_id FROM vehicles WHERE activo = 1 ORDER BY placa ASC");
$vehicles = $stmt->fetchAll();

$stmt = $db->query("SELECT * FROM services_catalog WHERE activo = 1 ORDER BY categoria, nombre");
$services_catalog = $stmt->fetchAll();

$stmt = $db->query("SELECT id, nombre, codigo_interno, precio_venta, precio_compra, stock FROM products WHERE activo = 1 ORDER BY nombre ASC");
$products = $stmt->fetchAll();
?>
<div class="fade-in">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h5 class="mb-0"><i class="bi bi-file-text"></i> <?= $editando ? 'Editar ' . $q['numero'] : 'Nueva Cotización' ?></h5>
        <a href="list.php" class="btn btn-outline-secondary"><i class="bi bi-arrow-left"></i> Volver</a>
    </div>

    <form id="quotationForm" method="POST" action="save.php">
        <input type="hidden" name="id" value="<?= $q['id'] ?>">
        <input type="hidden" name="numero" value="<?= $editando ? $q['numero'] : $next_numero ?>">

        <div class="row">
            <div class="col-md-8">
                <div class="card mb-3">
                    <div class="card-header"><i class="bi bi-info-circle"></i> Paso 1: Cliente y Vehículo</div>
                    <div class="card-body">
                        <div class="row mb-3">
                            <div class="col-md-6">
                                <label class="form-label">Cliente <span class="text-danger">*</span></label>
                                <select name="customer_id" id="customer_id" class="form-select select2" required>
                                    <option value="">Seleccione un cliente</option>
                                    <?php foreach ($customers as $c): ?>
                                    <option value="<?= $c['id'] ?>" data-celular="<?= $c['celular'] ?>" <?= $q['customer_id'] == $c['id'] ? 'selected' : '' ?>>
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
                                    <option value="<?= $v['id'] ?>" data-customer="<?= $v['customer_id'] ?>" <?= $q['vehicle_id'] == $v['id'] ? 'selected' : '' ?>>
                                        <?= $v['placa'] ?> - <?= $v['marca'] ?> <?= $v['modelo'] ?>
                                    </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Notas / Observaciones</label>
                            <textarea name="notas" class="form-control" rows="2"><?= $q['notas'] ?></textarea>
                        </div>
                    </div>
                </div>

                <div class="card mb-3">
                    <div class="card-header d-flex justify-content-between align-items-center">
                        <span><i class="bi bi-gear"></i> Paso 2: Servicios</span>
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
                            $motivo_mod = '';
                            foreach ($detalles as $d) {
                                if ($d['tipo'] === 'SERVICIO' && $d['item_id'] == $s['id']) {
                                    $checked = true;
                                    $price_mod = $d['precio_modificado'] ?? $d['precio_base'];
                                    $motivo_mod = $d['motivo_modificacion'] ?? '';
                                    break;
                                }
                            }
                            ?>
                            <div class="service-item mb-1 p-2 border rounded">
                                <div class="row align-items-center">
                                    <div class="col-auto">
                                        <input class="form-check-input service-check" type="checkbox" name="services[<?= $svc_idx ?>][id]" value="<?= $s['id'] ?>" data-precio="<?= $s['precio'] ?>" data-codigo="<?= $s['codigo'] ?>" data-nombre="<?= $s['nombre'] ?>" <?= $checked ? 'checked' : '' ?>>
                                    </div>
                                    <div class="col">
                                        <label class="form-check-label fw-semibold service-label">
                                            <?= $s['codigo'] ?> - <?= $s['nombre'] ?>
                                            <small class="text-muted">(<?= $s['categoria'] ?>)</small>
                                        </label>
                                    </div>
                                    <div class="col-auto">
                                        <span class="text-muted small">S/ </span>
                                        <span class="service-price-display fw-bold <?= $price_mod != $s['precio'] ? 'text-success' : '' ?>"><?= number_format($price_mod, 2) ?></span>
                                    </div>
                                    <div class="col-auto">
                                        <button type="button" class="btn btn-sm btn-outline-warning edit-price-btn" data-tipo="SERVICIO" data-item-id="<?= $s['id'] ?>" data-nombre="<?= $s['codigo'] ?> - <?= $s['nombre'] ?>" data-precio-base="<?= $s['precio'] ?>" data-precio-actual="<?= $price_mod ?>" data-motivo="<?= $motivo_mod ?>" <?= $checked ? '' : 'disabled' ?>>
                                            <i class="bi bi-pencil-square"></i> Editar Precio
                                        </button>
                                    </div>
                                </div>
                                <input type="hidden" name="services[<?= $svc_idx ?>][precio]" class="service-price" value="<?= $price_mod ?>">
                                <input type="hidden" name="services[<?= $svc_idx ?>][motivo]" class="service-motivo" value="<?= $motivo_mod ?>">
                            </div>
                            <?php $svc_idx++; endforeach; ?>
                        </div>
                    </div>
                </div>

                <div class="card mb-3">
                    <div class="card-header d-flex justify-content-between align-items-center">
                        <span><i class="bi bi-box-seam"></i> Paso 3: Repuestos (Productos)</span>
                        <button type="button" class="btn btn-sm btn-outline-primary" onclick="addProductRow()"><i class="bi bi-plus-circle"></i> Agregar</button>
                    </div>
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table table-sm" id="productsTable">
                                <thead>
                                    <tr>
                                        <th style="width:35%">Producto</th>
                                        <th style="width:60px">Cant.</th>
                                        <th style="width:100px">P. Base</th>
                                        <th style="width:100px">P. Modif.</th>
                                        <th style="width:100px">Subtotal</th>
                                        <th style="width:40px"></th>
                                    </tr>
                                </thead>
                                <tbody id="productsBody">
                                    <?php
                                    $prod_idx = 0;
                                    foreach ($detalles as $d):
                                        if ($d['tipo'] === 'REPUESTO'):
                                            $sel_prod = null;
                                            foreach ($products as $p) {
                                                if ($p['id'] == $d['item_id']) { $sel_prod = $p; break; }
                                            }
                                    ?>
                                    <tr class="product-row">
                                        <td>
                                            <select name="products[<?= $prod_idx ?>][id]" class="form-select form-select-sm product-select">
                                                <option value="">Seleccionar</option>
                                                <?php foreach ($products as $p): ?>
                                                <option value="<?= $p['id'] ?>" data-nombre="<?= $p['nombre'] ?>" data-precio="<?= $p['precio_venta'] ?>" data-compra="<?= $p['precio_compra'] ?>" data-stock="<?= $p['stock'] ?>" <?= $sel_prod && $sel_prod['id'] == $p['id'] ? 'selected' : '' ?>><?= $p['codigo_interno'] ?> - <?= $p['nombre'] ?></option>
                                                <?php endforeach; ?>
                                            </select>
                                        </td>
                                        <td><input type="number" name="products[<?= $prod_idx ?>][cantidad]" class="form-control form-control-sm product-qty" value="<?= $d['cantidad'] ?>" min="1"></td>
                                        <td class="product-base-price">S/ <?= number_format($d['precio_base'], 2) ?></td>
                                        <td>
                                            <div class="input-group input-group-sm">
                                                <input type="number" step="0.01" name="products[<?= $prod_idx ?>][precio]" class="form-control form-control-sm product-price" value="<?= $d['precio_modificado'] ?? $d['precio_base'] ?>">
                                                <button type="button" class="btn btn-outline-warning btn-sm edit-price-btn" data-tipo="REPUESTO" data-item-id="<?= $d['item_id'] ?>" data-nombre="<?= $sel_prod['codigo_interno'] ?? '' ?> - <?= $sel_prod['nombre'] ?? $d['descripcion'] ?>" data-precio-base="<?= $d['precio_base'] ?>" data-precio-actual="<?= $d['precio_modificado'] ?? $d['precio_base'] ?>" data-motivo="<?= $d['motivo_modificacion'] ?? '' ?>"><i class="bi bi-pencil"></i></button>
                                            </div>
                                            <input type="hidden" name="products[<?= $prod_idx ?>][motivo]" class="product-motivo" value="<?= $d['motivo_modificacion'] ?? '' ?>">
                                        </td>
                                        <td class="product-subtotal fw-bold">S/ <?= number_format($d['subtotal'], 2) ?></td>
                                        <td><button type="button" class="btn btn-sm btn-danger" onclick="this.closest('tr').remove();calcTotals();"><i class="bi bi-x"></i></button></td>
                                        <input type="hidden" name="products[<?= $prod_idx ?>][tipo]" value="REPUESTO">
                                        <input type="hidden" name="products[<?= $prod_idx ?>][precio_base]" class="product-base-input" value="<?= $d['precio_base'] ?>">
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

                <div class="card mb-3">
                    <div class="card-header d-flex justify-content-between align-items-center">
                        <span><i class="bi bi-pencil-square"></i> Paso 4: Productos Manuales</span>
                        <button type="button" class="btn btn-sm btn-outline-primary" onclick="addManualRow()"><i class="bi bi-plus-circle"></i> Agregar</button>
                    </div>
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table table-sm" id="manualTable">
                                <thead>
                                    <tr>
                                        <th style="width:45%">Descripción</th>
                                        <th style="width:70px">Cant.</th>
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
                                        <td><input type="number" step="0.01" name="manual[<?= $man_idx ?>][precio]" class="form-control form-control-sm manual-price" value="<?= $d['precio_modificado'] ?? $d['precio_base'] ?>"></td>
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
                <div class="card mb-3 position-sticky" style="top:20px;">
                    <div class="card-header"><i class="bi bi-percent"></i> Paso 5: Descuento Global</div>
                    <div class="card-body">
                        <div class="mb-2">
                            <div class="btn-group w-100" role="group">
                                <input type="radio" class="btn-check" name="tipo_descuento_global" id="descTipoMonto" value="monto" autocomplete="off" <?= $q['tipo_descuento_global'] === 'monto' ? 'checked' : '' ?>>
                                <label class="btn btn-outline-secondary" for="descTipoMonto">S/ Monto</label>
                                <input type="radio" class="btn-check" name="tipo_descuento_global" id="descTipoPorcentaje" value="porcentaje" autocomplete="off" <?= $q['tipo_descuento_global'] === 'porcentaje' ? 'checked' : '' ?>>
                                <label class="btn btn-outline-secondary" for="descTipoPorcentaje">% Porcentaje</label>
                            </div>
                        </div>
                        <div class="mb-2">
                            <label class="form-label">Valor Descuento</label>
                            <input type="number" step="0.01" name="descuento_global" id="descuento_global" class="form-control" value="<?= $q['descuento_global'] ?>" min="0" oninput="calcTotals()">
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Motivo Descuento Global</label>
                            <input type="text" name="motivo_descuento_global" class="form-control" value="<?= $q['motivo_descuento_global'] ?>" placeholder="Ej: Descuento por pronto pago">
                        </div>
                    </div>
                </div>

                <div class="card">
                    <div class="card-header"><i class="bi bi-calculator"></i> Totales en Tiempo Real</div>
                    <div class="card-body">
                        <div class="d-flex justify-content-between mb-2">
                            <span>Servicios:</span>
                            <strong id="totalServicios">S/ 0.00</strong>
                        </div>
                        <div class="d-flex justify-content-between mb-2">
                            <span>Repuestos:</span>
                            <strong id="totalRepuestos">S/ 0.00</strong>
                        </div>
                        <div class="d-flex justify-content-between mb-2">
                            <span>Descuento:</span>
                            <strong id="totalDescuento" class="text-danger">S/ 0.00</strong>
                        </div>
                        <div class="d-flex justify-content-between mb-2">
                            <span>Ahorro del Cliente:</span>
                            <strong id="totalAhorro" class="text-success">S/ 0.00</strong>
                        </div>
                        <hr>
                        <div class="d-flex justify-content-between mb-2">
                            <span>Subtotal:</span>
                            <strong id="totalSubtotal">S/ 0.00</strong>
                        </div>
                        <div class="d-flex justify-content-between mb-2">
                            <span>IGV (18%):</span>
                            <strong id="totalIgv" class="text-muted">S/ 0.00</strong>
                        </div>
                        <div class="d-flex justify-content-between mb-3">
                            <span class="h5">Total:</span>
                            <strong class="h5 text-primary" id="totalDisplay">S/ 0.00</strong>
                        </div>

                        <input type="hidden" name="total_servicios" id="input_total_servicios" value="0">
                        <input type="hidden" name="total_repuestos" id="input_total_repuestos" value="0">
                        <input type="hidden" name="subtotal" id="input_subtotal" value="0">
                        <input type="hidden" name="total" id="input_total" value="0">
                        <input type="hidden" name="ahorro_cliente" id="input_ahorro_cliente" value="0">

                        <div class="d-grid gap-2">
                            <button type="submit" name="accion" value="borrador" class="btn btn-secondary"><i class="bi bi-save"></i> Guardar Borrador</button>
                            <button type="button" class="btn btn-success" onclick="enviarWhatsApp()"><i class="bi bi-whatsapp"></i> Enviar WhatsApp</button>
                            <button type="submit" name="accion" value="aprobar" class="btn btn-primary"><i class="bi bi-check-circle"></i> Aprobar y Generar OT</button>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </form>
</div>

<div class="modal fade" id="editPriceModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered" id="editPriceModalContent">
    </div>
</div>

<script>
let prodIdx = <?= $prod_idx ?>;
let manIdx = <?= $man_idx ?>;

const priceData = {};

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
        const item = $(this).closest('.service-item');
        const btn = item.find('.edit-price-btn');
        btn.prop('disabled', !this.checked);
        if (this.checked) {
            const precioBase = $(this).data('precio');
            item.find('.service-price').val(precioBase);
            item.find('.service-price-display').text(precioBase.toFixed(2));
            item.find('.service-price-display').removeClass('text-success');
        }
        calcTotals();
    });

    $(document).on('input', '.service-price, .product-qty, .product-price, .manual-qty, .manual-price, #descuento_global', function() {
        calcTotals();
    });

    $(document).on('change', 'input[name="tipo_descuento_global"]', function() {
        calcTotals();
    });

    $(document).on('change', '.product-select', function() {
        const opt = $(this).find(':selected');
        const row = $(this).closest('tr');
        if (opt.val()) {
            row.find('.product-price').val(opt.data('precio'));
            row.find('.product-base-price').text('S/ ' + parseFloat(opt.data('precio')).toFixed(2));
            row.find('.product-base-input').val(opt.data('precio'));
        }
        calcTotals();
    });

    $('.edit-price-btn').on('click', function() {
        const tipo = $(this).data('tipo');
        const itemId = $(this).data('item-id');
        const nombre = $(this).data('nombre');
        const precioBase = $(this).data('precio-base');
        const precioActual = $(this).data('precio-actual');
        const motivo = $(this).data('motivo') || '';
        openEditModal(tipo, itemId, nombre, precioBase, precioActual, motivo);
    });

    $('#serviceSearch').on('keyup', function() {
        const q = $(this).val().toLowerCase();
        $('.service-item').each(function() {
            const txt = $(this).find('.service-label').text().toLowerCase();
            $(this).toggle(txt.indexOf(q) > -1);
        });
    });

    document.addEventListener('priceEdited', function(e) {
        const { tipo, itemId, precio, motivo } = e.detail;
        if (tipo === 'SERVICIO') {
            const item = $(`.service-item:has(.service-check[value="${itemId}"])`);
            item.find('.service-price').val(precio);
            item.find('.service-price-display').text(precio.toFixed(2));
            item.find('.service-motivo').val(motivo);
            const precioBase = parseFloat(item.find('.service-check').data('precio'));
            if (precio !== precioBase) {
                item.find('.service-price-display').addClass('text-success');
            } else {
                item.find('.service-price-display').removeClass('text-success');
            }
        } else if (tipo === 'REPUESTO') {
            const row = $(`.product-row:has(.edit-price-btn[data-item-id="${itemId}"])`);
            if (row.length) {
                row.find('.product-price').val(precio);
                row.find('.product-motivo').val(motivo);
            }
        }
        calcTotals();
    });
});

function initSelect2() {
    if (typeof $.fn.select2 !== 'undefined') {
        $('.select2').select2({ theme: 'bootstrap-5', width: '100%' });
    }
}

function openEditModal(tipo, itemId, nombre, precioBase, precioActual, motivo) {
    $.ajax({
        url: 'modal_edit_price.php',
        method: 'GET',
        data: { tipo, item_id: itemId },
        success: function(html) {
            $('#editPriceModalContent').html(html);
            $('#editPriceModal').modal('show');
            $('#edit_nuevo_precio').val(precioActual);
            if (motivo) $('#edit_motivo').val(motivo);
        },
        error: function() {
            Swal.fire('Error', 'No se pudo cargar el editor de precio', 'error');
        }
    });
}

function addProductRow() {
    const html = `<tr class="product-row">
        <td>
            <select name="products[${prodIdx}][id]" class="form-select form-select-sm product-select">
                <option value="">Seleccionar</option>
                <?php foreach ($products as $p): ?>
                <option value="<?= $p['id'] ?>" data-nombre="<?= $p['nombre'] ?>" data-precio="<?= $p['precio_venta'] ?>" data-compra="<?= $p['precio_compra'] ?>" data-stock="<?= $p['stock'] ?>"><?= $p['codigo_interno'] ?> - <?= $p['nombre'] ?></option>
                <?php endforeach; ?>
            </select>
        </td>
        <td><input type="number" name="products[${prodIdx}][cantidad]" class="form-control form-control-sm product-qty" value="1" min="1"></td>
        <td class="product-base-price">S/ 0.00</td>
        <td>
            <div class="input-group input-group-sm">
                <input type="number" step="0.01" name="products[${prodIdx}][precio]" class="form-control form-control-sm product-price" value="0">
                <button type="button" class="btn btn-outline-warning btn-sm edit-price-btn" data-tipo="REPUESTO" data-item-id="" data-nombre="" data-precio-base="0" data-precio-actual="0" data-motivo=""><i class="bi bi-pencil"></i></button>
            </div>
            <input type="hidden" name="products[${prodIdx}][motivo]" class="product-motivo" value="">
        </td>
        <td class="product-subtotal fw-bold">S/ 0.00</td>
        <td><button type="button" class="btn btn-sm btn-danger" onclick="this.closest('tr').remove();calcTotals();"><i class="bi bi-x"></i></button></td>
        <input type="hidden" name="products[${prodIdx}][tipo]" value="REPUESTO">
        <input type="hidden" name="products[${prodIdx}][precio_base]" class="product-base-input" value="0">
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
    let ahorro = 0;
    $('.service-check:checked').each(function() {
        const item = $(this).closest('.service-item');
        const precioBase = parseFloat($(this).data('precio')) || 0;
        const precioMod = parseFloat(item.find('.service-price').val()) || 0;
        totalSvc += precioMod;
        if (precioMod < precioBase) {
            ahorro += (precioBase - precioMod);
        }
    });

    let totalProd = 0;
    $('#productsBody tr').each(function() {
        const qty = parseInt($(this).find('.product-qty').val()) || 0;
        const price = parseFloat($(this).find('.product-price').val()) || 0;
        const precioBase = parseFloat($(this).find('.product-base-input').val()) || 0;
        const sub = qty * price;
        $(this).find('.product-subtotal').text('S/ ' + sub.toFixed(2));
        totalProd += sub;
        if (price < precioBase) {
            ahorro += (precioBase - price) * qty;
        }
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

    let descuentoValor = parseFloat($('#descuento_global').val()) || 0;
    const tipoDesc = $('input[name="tipo_descuento_global"]:checked').val();
    if (tipoDesc === 'porcentaje') {
        descuentoValor = subtotal * (descuentoValor / 100);
    }
    if (descuentoValor > subtotal) descuentoValor = subtotal;

    ahorro += descuentoValor;

    const total = subtotal - descuentoValor;

    const igv = subtotal * 0.18;
    const totalConIgv = subtotal - descuentoValor;

    $('#totalServicios').text('S/ ' + totalSvc.toFixed(2));
    $('#totalRepuestos').text('S/ ' + (totalProd + totalMan).toFixed(2));
    $('#totalDescuento').text('-S/ ' + descuentoValor.toFixed(2));
    $('#totalAhorro').text('S/ ' + ahorro.toFixed(2));
    $('#totalSubtotal').text('S/ ' + subtotal.toFixed(2));
    $('#totalIgv').text('S/ ' + igv.toFixed(2));
    $('#totalDisplay').text('S/ ' + totalConIgv.toFixed(2));

    $('#input_total_servicios').val(totalSvc.toFixed(2));
    $('#input_total_repuestos').val((totalProd + totalMan).toFixed(2));
    $('#input_subtotal').val(subtotal.toFixed(2));
    $('#input_total').val(totalConIgv.toFixed(2));
    $('#input_ahorro_cliente').val(ahorro.toFixed(2));
}

function enviarWhatsApp() {
    const celular = $('#customer_id').find(':selected').data('celular');
    if (!celular) {
        Swal.fire('Aviso', 'El cliente no tiene celular registrado', 'warning');
        return;
    }
    const num = $('input[name="numero"]').val();
    const total = $('#totalDisplay').text();
    const msg = encodeURIComponent(`Hola *${$('#customer_id').find(':selected').text().split(' (')[0]}*, su Cotización *${num}* ha sido generada. Total: ${total}. Atte. Taller El Mecánico`);
    window.open(`https://wa.me/51${celular}?text=${msg}`, '_blank');
}
</script>
<?php require_once '../../includes/footer.php'; ?>
