<?php
$page_title = 'Escanear Código';
require_once '../../includes/header.php';

$db = getDB();
$product = null;
$scanned = false;

if (isset($_GET['code']) && !empty(trim($_GET['code']))) {
    $code = trim($_GET['code']);
    $scanned = true;
    $stmt = $db->prepare("SELECT * FROM products WHERE (codigo_barras = ? OR codigo_interno = ?) AND activo = 1");
    $stmt->execute([$code, $code]);
    $product = $stmt->fetch();
}
?>
<div class="fade-in">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h5 class="mb-0"><i class="bi bi-upc-scan"></i> Escanear Código</h5>
        <a href="list.php" class="btn btn-outline-secondary"><i class="bi bi-arrow-left"></i> Volver</a>
    </div>

    <div class="row">
        <div class="col-md-8 mx-auto">
            <div class="card mb-4">
                <div class="card-body text-center py-4">
                    <i class="bi bi-upc-scan" style="font-size:4rem;color:var(--bs-primary);opacity:0.5;"></i>
                    <p class="text-muted mb-3">Escane el código de barras con su lector o ingréselo manualmente</p>

                    <form method="GET" action="barcode.php" id="barcodeForm">
                        <div class="input-group input-group-lg mb-3">
                            <input type="text" name="code" id="barcodeInput" class="form-control text-center" placeholder="Código de barras..." value="<?= isset($_GET['code']) ? $_GET['code'] : '' ?>" autofocus>
                            <button type="submit" class="btn btn-primary"><i class="bi bi-search"></i> Buscar</button>
                        </div>
                    </form>

                    <div class="row g-2">
                        <div class="col-md-4">
                            <a href="form.php" class="btn btn-outline-primary w-100"><i class="bi bi-plus-circle"></i> Nuevo Producto</a>
                        </div>
                        <div class="col-md-4">
                            <a href="list.php" class="btn btn-outline-secondary w-100"><i class="bi bi-list"></i> Listado</a>
                        </div>
                        <div class="col-md-4">
                            <button type="button" class="btn btn-outline-info w-100" onclick="$('#barcodeInput').val('').focus();"><i class="bi bi-arrow-counterclockwise"></i> Limpiar</button>
                        </div>
                    </div>
                </div>
            </div>

            <?php if ($scanned): ?>
            <div class="fade-in">
                <?php if ($product): ?>
                <div class="card border-success mb-3">
                    <div class="card-header bg-success text-white">
                        <i class="bi bi-check-circle"></i> Producto Encontrado
                    </div>
                    <div class="card-body">
                        <div class="row mb-3">
                            <div class="col-md-6">
                                <table class="table table-sm table-borderless mb-0">
                                    <tr><td class="text-muted" style="width:120px">Código:</td><td class="fw-bold"><?= $product['codigo_interno'] ?></td></tr>
                                    <tr><td class="text-muted">Barras:</td><td><?= $product['codigo_barras'] ?: '---' ?></td></tr>
                                    <tr><td class="text-muted">Nombre:</td><td class="fw-semibold"><?= $product['nombre'] ?></td></tr>
                                    <tr><td class="text-muted">Categoría:</td><td><?= $product['categoria'] ?></td></tr>
                                    <tr><td class="text-muted">Marca:</td><td><?= $product['marca'] ?: '---' ?></td></tr>
                                </table>
                            </div>
                            <div class="col-md-6">
                                <table class="table table-sm table-borderless mb-0">
                                    <tr><td class="text-muted" style="width:120px">P. Compra:</td><td class="fw-bold">S/ <?= number_format($product['precio_compra'], 2) ?></td></tr>
                                    <tr><td class="text-muted">P. Venta:</td><td class="fw-bold">S/ <?= number_format($product['precio_venta'], 2) ?></td></tr>
                                    <tr><td class="text-muted">Stock Actual:</td>
                                        <td>
                                            <span class="badge bg-<?= $product['stock'] == 0 ? 'danger' : ($product['stock'] <= $product['stock_minimo'] ? 'warning text-dark' : 'success') ?> fs-6">
                                                <?= $product['stock'] ?> <?= $product['unidad'] ?>
                                            </span>
                                        </td>
                                    </tr>
                                    <tr><td class="text-muted">Stock Mínimo:</td><td><?= $product['stock_minimo'] ?></td></tr>
                                </table>
                            </div>
                        </div>

                        <hr>
                        <h6 class="mb-3"><i class="bi bi-arrow-left-right"></i> Ajustar Stock</h6>
                        <form id="stockAdjustForm">
                            <input type="hidden" name="product_id" value="<?= $product['id'] ?>">
                            <div class="row g-2">
                                <div class="col-md-3">
                                    <label class="form-label">Tipo</label>
                                    <select name="tipo" class="form-select" required>
                                        <option value="ENTRADA">ENTRADA</option>
                                        <option value="SALIDA">SALIDA</option>
                                    </select>
                                </div>
                                <div class="col-md-2">
                                    <label class="form-label">Cantidad</label>
                                    <input type="number" name="cantidad" class="form-control" min="1" value="1" required>
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label">Referencia / Factura</label>
                                    <input type="text" name="referencia" class="form-control" placeholder="Ej: FAC-001">
                                </div>
                                <div class="col-md-3">
                                    <label class="form-label">&nbsp;</label>
                                    <button type="submit" class="btn btn-success w-100"><i class="bi bi-check-lg"></i> Guardar</button>
                                </div>
                            </div>
                            <div class="row mt-2">
                                <div class="col-md-12">
                                    <textarea name="observacion" class="form-control" rows="1" placeholder="Observación (opcional)"></textarea>
                                </div>
                            </div>
                        </form>
                        <div id="adjustResult" class="mt-2"></div>
                    </div>
                </div>
                <?php else: ?>
                <div class="card border-warning">
                    <div class="card-header bg-warning text-dark">
                        <i class="bi bi-exclamation-triangle"></i> Producto No Encontrado
                    </div>
                    <div class="card-body text-center">
                        <p class="mb-3">No existe un producto con el código <strong><?= $_GET['code'] ?></strong>.</p>
                        <a href="form.php?codigo_barras=<?= urlencode($_GET['code']) ?>" class="btn btn-primary">
                            <i class="bi bi-plus-circle"></i> Crear Nuevo Producto
                        </a>
                    </div>
                </div>
                <?php endif; ?>
            </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<script>
$(document).ready(function() {
    $('#barcodeInput').focus();

    $('#stockAdjustForm').on('submit', function(e) {
        e.preventDefault();
        var btn = $(this).find('button[type="submit"]');
        btn.prop('disabled', true).html('<span class="spinner-border spinner-border-sm"></span>');

        $.ajax({
            url: 'adjust_stock.php',
            type: 'POST',
            data: $(this).serialize(),
            dataType: 'json',
            success: function(res) {
                if (res.success) {
                    $('#adjustResult').html('<div class="alert alert-success py-2">' + res.message + '</div>');
                    setTimeout(function() { location.reload(); }, 1500);
                } else {
                    $('#adjustResult').html('<div class="alert alert-danger py-2">' + res.message + '</div>');
                }
            },
            error: function() {
                $('#adjustResult').html('<div class="alert alert-danger py-2">Error de conexión</div>');
            },
            complete: function() {
                btn.prop('disabled', false).html('<i class="bi bi-check-lg"></i> Guardar');
            }
        });
    });
});
</script>
<?php require_once '../../includes/footer.php'; ?>
