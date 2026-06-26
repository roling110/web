<?php
require_once '../../includes/auth.php';
requireLogin();

$db = getDB();
$tipo = $_GET['tipo'] ?? '';
$item_id = intval($_GET['item_id'] ?? 0);

$item = null;
$precio_base = 0;
$precio_sugerido = 0;
$nombre = '';
$precio_compra = 0;

if ($tipo === 'SERVICIO') {
    $stmt = $db->prepare("SELECT * FROM services_catalog WHERE id = ? AND activo = 1");
    $stmt->execute([$item_id]);
    $item = $stmt->fetch();
    if ($item) {
        $nombre = '[' . $item['codigo'] . '] ' . $item['nombre'];
        $precio_base = $item['precio'];
        $precio_sugerido = $item['precio'];
    }
} elseif ($tipo === 'REPUESTO') {
    $stmt = $db->prepare("SELECT * FROM products WHERE id = ? AND activo = 1");
    $stmt->execute([$item_id]);
    $item = $stmt->fetch();
    if ($item) {
        $nombre = '[' . $item['codigo_interno'] . '] ' . $item['nombre'];
        $precio_base = $item['precio_venta'];
        $precio_sugerido = $item['precio_venta'];
        $precio_compra = $item['precio_compra'];
    }
}

if (!$item) {
    echo '<div class="alert alert-danger">Item no encontrado</div>';
    exit;
}
?>
<div class="modal-header">
    <h5 class="modal-title">Editar Precio - <?= $nombre ?></h5>
    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
</div>
<div class="modal-body">
    <input type="hidden" id="edit_tipo" value="<?= $tipo ?>">
    <input type="hidden" id="edit_item_id" value="<?= $item_id ?>">

    <div class="mb-3">
        <label class="form-label">Precio Actual (Catálogo)</label>
        <div class="form-control bg-light" readonly>S/ <?= number_format($precio_base, 2) ?></div>
    </div>

    <?php if ($precio_compra > 0): ?>
    <div class="mb-3">
        <label class="form-label">Costo</label>
        <div class="form-control bg-light" readonly>S/ <?= number_format($precio_compra, 2) ?></div>
    </div>
    <?php endif; ?>

    <div class="mb-3">
        <label class="form-label">Nuevo Precio <span class="text-danger">*</span></label>
        <input type="number" step="0.01" id="edit_nuevo_precio" class="form-control" value="<?= $precio_base ?>" min="0" oninput="checkPrecioWarning()">
        <small class="text-muted">Precio sugerido: S/ <?= number_format($precio_sugerido, 2) ?></small>
    </div>

    <div id="marginWarning" class="alert alert-warning d-none">
        <i class="bi bi-exclamation-triangle"></i> El precio está por debajo del costo. Margen negativo.
    </div>

    <div class="mb-3">
        <label class="form-label">Motivo de Cambio <span class="text-danger">*</span></label>
        <textarea id="edit_motivo" class="form-control" rows="3" placeholder="Ej: Descuento por fidelidad, Promoción, Cliente frecuente..."></textarea>
    </div>
</div>
<div class="modal-footer">
    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
    <button type="button" class="btn btn-primary" onclick="confirmarEditarPrecio()"><i class="bi bi-check-lg"></i> Aplicar Precio</button>
</div>

<script>
function checkPrecioWarning() {
    const nuevo = parseFloat($('#edit_nuevo_precio').val()) || 0;
    <?php if ($precio_compra > 0): ?>
    if (nuevo < <?= $precio_compra ?> && nuevo > 0) {
        $('#marginWarning').removeClass('d-none');
    } else {
        $('#marginWarning').addClass('d-none');
    }
    <?php endif; ?>
}

function confirmarEditarPrecio() {
    const precio = parseFloat($('#edit_nuevo_precio').val()) || 0;
    const motivo = $('#edit_motivo').val().trim();
    if (precio <= 0) {
        Swal.fire('Error', 'El precio debe ser mayor a 0', 'error');
        return;
    }
    if (!motivo) {
        Swal.fire('Error', 'Debe ingresar un motivo del cambio', 'error');
        return;
    }
    const tipo = $('#edit_tipo').val();
    const itemId = $('#edit_item_id').val();
    const event = new CustomEvent('priceEdited', {
        detail: { tipo, itemId, precio, motivo }
    });
    document.dispatchEvent(event);
    $('#editPriceModal').modal('hide');
}
</script>
