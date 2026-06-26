<?php
$page_title = 'Nuevo Movimiento';
require_once '../../includes/header.php';

$db = getDB();
$user = getCurrentUser();
$caja_id = $_GET['caja_id'] ?? '';
$tipo_default = $_GET['tipo'] ?? 'INGRESO';

$stmt = $db->prepare("SELECT id FROM cash_register WHERE id = ? AND estado = 'ABIERTA'");
$stmt->execute([$caja_id]);
if (!$stmt->fetch()) {
    $_SESSION['error'] = 'La caja no está abierta o no existe';
    header('Location: index.php');
    exit;
}
?>
<div class="fade-in">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h5 class="mb-0"><i class="bi bi-<?= $tipo_default == 'INGRESO' ? 'plus' : 'dash' ?>circle"></i> <?= $tipo_default == 'INGRESO' ? 'Agregar Ingreso' : 'Agregar Egreso' ?></h5>
        <a href="index.php" class="btn btn-outline-secondary"><i class="bi bi-arrow-left"></i> Volver</a>
    </div>

    <div class="card">
        <div class="card-body">
            <form id="movimientoForm" method="POST" action="save_movement.php">
                <input type="hidden" name="cash_register_id" value="<?= $caja_id ?>">

                <div class="row mb-3">
                    <div class="col-md-6">
                        <label class="form-label">Tipo <span class="text-danger">*</span></label>
                        <div>
                            <div class="form-check form-check-inline">
                                <input class="form-check-input" type="radio" name="tipo" value="INGRESO" id="tipoIngreso" <?= $tipo_default == 'INGRESO' ? 'checked' : '' ?>>
                                <label class="form-check-label text-success fw-bold" for="tipoIngreso">INGRESO</label>
                            </div>
                            <div class="form-check form-check-inline">
                                <input class="form-check-input" type="radio" name="tipo" value="EGRESO" id="tipoEgreso" <?= $tipo_default == 'EGRESO' ? 'checked' : '' ?>>
                                <label class="form-check-label text-danger fw-bold" for="tipoEgreso">EGRESO</label>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="row mb-3">
                    <div class="col-md-6">
                        <label class="form-label">Descripción <span class="text-danger">*</span></label>
                        <input type="text" name="descripcion" class="form-control" required>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label">Monto <span class="text-danger">*</span></label>
                        <div class="input-group">
                            <span class="input-group-text">S/</span>
                            <input type="number" name="monto" class="form-control" step="0.01" min="0.01" required>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label">Forma de Pago <span class="text-danger">*</span></label>
                        <select name="forma_pago" class="form-select" required>
                            <option value="EFECTIVO">EFECTIVO</option>
                            <option value="TARJETA">TARJETA</option>
                            <option value="TRANSFERENCIA">TRANSFERENCIA</option>
                            <option value="YAPE">YAPE</option>
                            <option value="PLIN">PLIN</option>
                        </select>
                    </div>
                </div>

                <div class="row mb-4">
                    <div class="col-md-4">
                        <label class="form-label">Referencia (opcional)</label>
                        <div class="row g-1">
                            <div class="col-4">
                                <select name="referencia_tipo" class="form-select">
                                    <option value="">--</option>
                                    <option value="OT">OT</option>
                                    <option value="FACTURA">Factura</option>
                                    <option value="BOLETA">Boleta</option>
                                </select>
                            </div>
                            <div class="col-8">
                                <input type="number" name="referencia_id" class="form-control" placeholder="N°">
                            </div>
                        </div>
                    </div>
                </div>

                <div class="d-flex gap-2">
                    <button type="submit" class="btn btn-primary"><i class="bi bi-floppy"></i> Guardar Movimiento</button>
                    <a href="index.php" class="btn btn-outline-secondary">Cancelar</a>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
$('#movimientoForm').on('submit', function(e) {
    e.preventDefault();
    var form = this;
    var tipo = $('input[name="tipo"]:checked').val();
    Swal.fire({
        title: '¿Registrar ' + tipo.toLowerCase() + '?',
        text: 'Se añadirá este movimiento a la caja',
        icon: 'question',
        showCancelButton: true,
        confirmButtonText: 'Sí, guardar',
        cancelButtonText: 'Cancelar'
    }).then(function(result) {
        if (result.isConfirmed) {
            form.submit();
        }
    });
});
</script>
<?php require_once '../../includes/footer.php'; ?>
