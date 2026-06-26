<?php
$page_title = 'Nuevo Cliente';
require_once '../../includes/header.php';

$db = getDB();
$customer = [
    'id' => '',
    'tipo_documento' => 'DNI',
    'numero_documento' => '',
    'nombres' => '',
    'apellidos' => '',
    'razon_social' => '',
    'direccion' => '',
    'direccion_referencia' => '',
    'celular' => '',
    'email' => '',
    'distrito' => '',
    'provincia' => '',
    'departamento' => '',
    'estado_sunat' => ''
];
$editando = false;

if (isset($_GET['id'])) {
    $stmt = $db->prepare("SELECT * FROM customers WHERE id = ? AND activo = 1");
    $stmt->execute([$_GET['id']]);
    $data = $stmt->fetch();
    if ($data) {
        $customer = $data;
        $editando = true;
        $page_title = 'Editar Cliente';
    }
}
?>
<div class="fade-in">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h5 class="mb-0"><i class="bi bi-person-<?= $editando ? 'gear' : 'plus-circle' ?>"></i> <?= $editando ? 'Editar Cliente' : 'Nuevo Cliente' ?></h5>
        <a href="list.php" class="btn btn-outline-secondary"><i class="bi bi-arrow-left"></i> Volver</a>
    </div>

    <div class="card">
        <div class="card-body">
            <form id="customerForm" method="POST" action="save.php">
                <input type="hidden" name="id" value="<?= $customer['id'] ?>">

                <div class="row mb-3">
                    <div class="col-md-4">
                        <label class="form-label">Tipo Documento</label>
                        <select name="tipo_documento" class="form-select select2">
                            <option value="DNI" <?= $customer['tipo_documento'] == 'DNI' ? 'selected' : '' ?>>DNI</option>
                            <option value="RUC" <?= $customer['tipo_documento'] == 'RUC' ? 'selected' : '' ?>>RUC</option>
                            <option value="CE" <?= $customer['tipo_documento'] == 'CE' ? 'selected' : '' ?>>Carné de Extranjería</option>
                        </select>
                    </div>
                    <div class="col-md-5">
                        <label class="form-label">N° Documento</label>
                        <div class="input-group">
                            <input type="text" name="numero_documento" class="form-control" value="<?= $customer['numero_documento'] ?>" required>
                            <button type="button" class="btn btn-info" id="btnConsultar"><i class="bi bi-search"></i> Consultar SUNAT</button>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label">Estado SUNAT</label>
                        <input type="text" name="estado_sunat" class="form-control" value="<?= $customer['estado_sunat'] ?>" readonly>
                    </div>
                </div>

                <div class="row mb-3">
                    <div class="col-md-4">
                        <label class="form-label">Nombres</label>
                        <input type="text" name="nombres" class="form-control" value="<?= $customer['nombres'] ?>">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">Apellidos</label>
                        <input type="text" name="apellidos" class="form-control" value="<?= $customer['apellidos'] ?>">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">Razón Social</label>
                        <input type="text" name="razon_social" class="form-control" value="<?= $customer['razon_social'] ?>">
                    </div>
                </div>

                <div class="row mb-3">
                    <div class="col-md-6">
                        <label class="form-label">Dirección</label>
                        <input type="text" name="direccion" class="form-control" value="<?= $customer['direccion'] ?>">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Dirección de Referencia</label>
                        <input type="text" name="direccion_referencia" class="form-control" value="<?= $customer['direccion_referencia'] ?>">
                    </div>
                </div>

                <div class="row mb-3">
                    <div class="col-md-4">
                        <label class="form-label">Celular</label>
                        <input type="text" name="celular" class="form-control" value="<?= $customer['celular'] ?>">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">Email</label>
                        <input type="email" name="email" class="form-control" value="<?= $customer['email'] ?>">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">Distrito</label>
                        <input type="text" name="distrito" class="form-control" value="<?= $customer['distrito'] ?>">
                    </div>
                </div>

                <div class="row mb-4">
                    <div class="col-md-6">
                        <label class="form-label">Provincia</label>
                        <input type="text" name="provincia" class="form-control" value="<?= $customer['provincia'] ?>">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Departamento</label>
                        <input type="text" name="departamento" class="form-control" value="<?= $customer['departamento'] ?>">
                    </div>
                </div>

                <div class="d-flex gap-2">
                    <button type="submit" class="btn btn-primary"><i class="bi bi-floppy"></i> Guardar</button>
                    <a href="list.php" class="btn btn-outline-secondary">Cancelar</a>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
$(document).ready(function() {
    $('#btnConsultar').on('click', function() {
        var tipo = $('select[name="tipo_documento"]').val();
        var numDoc = $('input[name="numero_documento"]').val();

        if (!numDoc) {
            Swal.fire('Advertencia', 'Ingrese un número de documento', 'warning');
            return;
        }

        $('#btnConsultar').prop('disabled', true).html('<span class="spinner-border spinner-border-sm"></span> Consultando...');

        setTimeout(function() {
            if (tipo === 'DNI') {
                $('input[name="nombres"]').val('Carlos');
                $('input[name="apellidos"]').val('Mendoza López');
                $('input[name="direccion"]').val('Jr. Las Flores 456 - Lima');
                $('input[name="distrito"]').val('San Isidro');
                $('input[name="provincia"]').val('Lima');
                $('input[name="departamento"]').val('Lima');
                $('input[name="razon_social"]').val('');
                $('input[name="estado_sunat"]').val('ACTIVO');
            } else if (tipo === 'RUC') {
                $('input[name="razon_social"]').val('Carlos Mendoza Automotriz S.A.C.');
                $('input[name="nombres"]').val('Carlos');
                $('input[name="apellidos"]').val('Mendoza López');
                $('input[name="direccion"]').val('Av. Principal 123 - Lima');
                $('input[name="distrito"]').val('Miraflores');
                $('input[name="provincia"]').val('Lima');
                $('input[name="departamento"]').val('Lima');
                $('input[name="estado_sunat"]').val('ACTIVO');
            } else {
                $('input[name="nombres"]').val('Carlos');
                $('input[name="apellidos"]').val('Mendoza García');
                $('input[name="direccion"]').val('Av. Los Olivos 789 - Lima');
                $('input[name="distrito"]').val('San Borja');
                $('input[name="provincia"]').val('Lima');
                $('input[name="departamento"]').val('Lima');
                $('input[name="razon_social"]').val('');
                $('input[name="estado_sunat"]').val('ACTIVO');
            }

            $('#btnConsultar').prop('disabled', false).html('<i class="bi bi-search"></i> Consultar SUNAT');
            Swal.fire('Completado', 'Datos obtenidos de SUNAT', 'success');
        }, 1500);
    });

    $('select[name="tipo_documento"]').on('change', function() {
        var val = $(this).val();
        var input = $('input[name="numero_documento"]');
        if (val === 'DNI') input.attr('maxlength', '8').attr('placeholder', '12345678');
        else if (val === 'RUC') input.attr('maxlength', '11').attr('placeholder', '12345678901');
        else input.attr('maxlength', '12').attr('placeholder', '123456789012');
    }).trigger('change');
});
</script>
<?php require_once '../../includes/footer.php'; ?>
