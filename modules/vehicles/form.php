<?php
$page_title = 'Nuevo Vehículo';
require_once '../../includes/header.php';

$db = getDB();
$vehicle = [
    'id' => '',
    'customer_id' => '',
    'placa' => '',
    'marca' => '',
    'modelo' => '',
    'anio' => date('Y'),
    'color' => '',
    'tipo' => 'Moto',
    'cilindrada' => '',
    'num_motor' => '',
    'num_chasis' => '',
    'kilometraje' => ''
];
$editando = false;

if (isset($_GET['id'])) {
    $stmt = $db->prepare("SELECT * FROM vehicles WHERE id = ? AND activo = 1");
    $stmt->execute([$_GET['id']]);
    $data = $stmt->fetch();
    if ($data) {
        $vehicle = $data;
        $editando = true;
        $page_title = 'Editar Vehículo';
    }
}

$stmt = $db->query("SELECT id, COALESCE(razon_social, CONCAT(nombres, ' ', apellidos)) AS nombre, numero_documento FROM customers WHERE activo = 1 ORDER BY nombre ASC");
$customers = $stmt->fetchAll();

$marcas = ['Honda', 'Yamaha', 'Suzuki', 'Bajaj', 'KTM', 'TVS', 'Hero', 'Kawasaki', 'Victory', 'Royal Enfield', 'BMW', 'Benelli', 'Aprilia', 'Ducati', 'Harley-Davidson', 'Toyota', 'Hyundai', 'Kia', 'Nissan', 'Chevrolet', 'Ford', 'Volkswagen', 'Mazda', 'Mitsubishi', 'Suzuki', 'Renault', 'Peugeot', 'Fiat', 'Jeep', 'Chery', 'Geely', 'BYD', 'Great Wall', 'JAC', 'Dongfeng', 'Changan'];
?>
<div class="fade-in">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h5 class="mb-0"><i class="bi bi-car-front"></i> <?= $editando ? 'Editar Vehículo' : 'Nuevo Vehículo' ?></h5>
        <a href="list.php" class="btn btn-outline-secondary"><i class="bi bi-arrow-left"></i> Volver</a>
    </div>

    <div class="card">
        <div class="card-body">
            <form method="POST" action="save.php">
                <input type="hidden" name="id" value="<?= $vehicle['id'] ?>">

                <div class="row mb-3">
                    <div class="col-md-8">
                        <label class="form-label">Cliente <span class="text-danger">*</span></label>
                        <select name="customer_id" class="form-select select2" required>
                            <option value="">Seleccione un cliente</option>
                            <?php foreach ($customers as $c): ?>
                            <option value="<?= $c['id'] ?>" <?= $vehicle['customer_id'] == $c['id'] ? 'selected' : '' ?>>
                                <?= $c['nombre'] ?> (<?= $c['numero_documento'] ?>)
                            </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">Placa <span class="text-danger">*</span></label>
                        <input type="text" name="placa" class="form-control text-uppercase" value="<?= $vehicle['placa'] ?>" required placeholder="ABC-123">
                    </div>
                </div>

                <div class="row mb-3">
                    <div class="col-md-4">
                        <label class="form-label">Marca <span class="text-danger">*</span></label>
                        <select name="marca" class="form-select" required>
                            <option value="">Seleccione marca</option>
                            <?php foreach ($marcas as $m): ?>
                            <option value="<?= $m ?>" <?= $vehicle['marca'] == $m ? 'selected' : '' ?>><?= $m ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">Modelo <span class="text-danger">*</span></label>
                        <input type="text" name="modelo" class="form-control" value="<?= $vehicle['modelo'] ?>" required>
                    </div>
                    <div class="col-md-2">
                        <label class="form-label">Año</label>
                        <input type="number" name="anio" class="form-control" value="<?= $vehicle['anio'] ?>" min="1980" max="<?= date('Y') + 1 ?>">
                    </div>
                    <div class="col-md-2">
                        <label class="form-label">Color</label>
                        <div class="input-group">
                            <input type="color" name="color_picker" class="form-control form-control-color" value="<?= $vehicle['color'] ?: '#000000' ?>" style="max-width:50px" onchange="$('input[name=color]').val(this.value)">
                            <input type="text" name="color" class="form-control" value="<?= $vehicle['color'] ?>" placeholder="Negro">
                        </div>
                    </div>
                </div>

                <div class="row mb-3">
                    <div class="col-md-12">
                        <label class="form-label">Tipo de Vehículo</label>
                        <div class="d-flex gap-4">
                            <div class="form-check">
                                <input class="form-check-input" type="radio" name="tipo" value="Moto" id="tipoMoto" <?= $vehicle['tipo'] == 'Moto' ? 'checked' : '' ?>>
                                <label class="form-check-label" for="tipoMoto"><i class="bi bi-bicycle"></i> Moto</label>
                            </div>
                            <div class="form-check">
                                <input class="form-check-input" type="radio" name="tipo" value="Auto" id="tipoAuto" <?= $vehicle['tipo'] == 'Auto' ? 'checked' : '' ?>>
                                <label class="form-check-label" for="tipoAuto"><i class="bi bi-car-front"></i> Auto</label>
                            </div>
                            <div class="form-check">
                                <input class="form-check-input" type="radio" name="tipo" value="Motokar" id="tipoMotokar" <?= $vehicle['tipo'] == 'Motokar' ? 'checked' : '' ?>>
                                <label class="form-check-label" for="tipoMotokar"><i class="bi bi-truck"></i> Motokar</label>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="row mb-3">
                    <div class="col-md-3">
                        <label class="form-label">Cilindrada (cc)</label>
                        <input type="text" name="cilindrada" class="form-control" value="<?= $vehicle['cilindrada'] ?>" placeholder="Ej: 150">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label">N° Motor</label>
                        <input type="text" name="num_motor" class="form-control text-uppercase" value="<?= $vehicle['num_motor'] ?>">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label">N° Chasis</label>
                        <input type="text" name="num_chasis" class="form-control text-uppercase" value="<?= $vehicle['num_chasis'] ?>">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label">Kilometraje</label>
                        <input type="number" name="kilometraje" class="form-control" value="<?= $vehicle['kilometraje'] ?>" min="0">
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
    $('input[name="color_picker"]').on('input', function() {
        $('input[name="color"]').val($(this).val());
    });
});
</script>
<?php require_once '../../includes/footer.php'; ?>
