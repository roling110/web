<?php
$page_title = 'Abrir Caja';
require_once '../../includes/header.php';

$user = getCurrentUser();
$hoy = date('Y-m-d');
$hora = date('H:i:s');

$db = getDB();
$stmt = $db->prepare("SELECT id FROM cash_register WHERE fecha = ? AND estado = 'ABIERTA'");
$stmt->execute([$hoy]);
if ($stmt->fetch()) {
    $_SESSION['error'] = 'Ya existe una caja abierta para hoy';
    header('Location: index.php');
    exit;
}
?>
<div class="fade-in">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h5 class="mb-0"><i class="bi bi-box-arrow-in-right"></i> Apertura de Caja</h5>
        <a href="index.php" class="btn btn-outline-secondary"><i class="bi bi-arrow-left"></i> Volver</a>
    </div>

    <div class="card">
        <div class="card-body">
            <form id="aperturaForm" method="POST" action="save_apertura.php">
                <div class="row mb-3">
                    <div class="col-md-4">
                        <label class="form-label">Fecha</label>
                        <input type="text" class="form-control" value="<?= date('d/m/Y') ?>" readonly>
                        <input type="hidden" name="fecha" value="<?= $hoy ?>">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">Hora</label>
                        <input type="text" class="form-control" value="<?= date('H:i:s') ?>" readonly>
                        <input type="hidden" name="hora_apertura" value="<?= $hora ?>">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">Usuario</label>
                        <input type="text" class="form-control" value="<?= $user['nombre_completo'] ?>" readonly>
                        <input type="hidden" name="user_id" value="<?= $user['id'] ?>">
                    </div>
                </div>

                <div class="row mb-3">
                    <div class="col-md-6">
                        <label class="form-label">Monto Inicial <span class="text-danger">*</span></label>
                        <div class="input-group">
                            <span class="input-group-text">S/</span>
                            <input type="number" name="monto_inicial" class="form-control" step="0.01" min="0" required>
                        </div>
                    </div>
                </div>

                <div class="row mb-4">
                    <div class="col-md-8">
                        <label class="form-label">Observaciones</label>
                        <textarea name="observaciones" class="form-control" rows="3"></textarea>
                    </div>
                </div>

                <div class="d-flex gap-2">
                    <button type="submit" class="btn btn-success"><i class="bi bi-check-circle"></i> Abrir Caja</button>
                    <a href="index.php" class="btn btn-outline-secondary">Cancelar</a>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
$('#aperturaForm').on('submit', function(e) {
    e.preventDefault();
    var form = this;
    Swal.fire({
        title: '¿Abrir caja?',
        text: 'Se registrará la apertura del día',
        icon: 'question',
        showCancelButton: true,
        confirmButtonText: 'Sí, abrir',
        cancelButtonText: 'Cancelar'
    }).then(function(result) {
        if (result.isConfirmed) {
            form.submit();
        }
    });
});
</script>
<?php require_once '../../includes/footer.php'; ?>
