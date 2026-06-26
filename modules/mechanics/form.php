<?php
$page_title = 'Nuevo Trabajador';
require_once '../../includes/header.php';

$db = getDB();
$worker = [
    'id' => '', 'username' => '', 'password' => '', 'dni' => '', 'nombre' => '',
    'apellidos' => '', 'celular' => '', 'email' => '', 'rol' => 'mecanico',
    'especialidad' => 'Todos', 'comision' => '0.00', 'activo' => 1
];
$editando = false;

if (isset($_GET['id'])) {
    $stmt = $db->prepare("SELECT * FROM users WHERE id = ? AND rol IN ('mecanico','ayudante')");
    $stmt->execute([$_GET['id']]);
    $data = $stmt->fetch();
    if ($data) {
        $worker = $data;
        $editando = true;
        $page_title = 'Editar Trabajador';
    }
}
?>
<div class="fade-in">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h5 class="mb-0"><i class="bi bi-person-<?= $editando ? 'gear' : 'plus-circle' ?>"></i> <?= $editando ? 'Editar Trabajador' : 'Nuevo Trabajador' ?></h5>
        <a href="list.php" class="btn btn-outline-secondary"><i class="bi bi-arrow-left"></i> Volver</a>
    </div>

    <div class="card">
        <div class="card-body">
            <form id="workerForm" method="POST" action="save.php">
                <input type="hidden" name="id" value="<?= $worker['id'] ?>">

                <div class="row mb-3">
                    <div class="col-md-4">
                        <label class="form-label">Usuario</label>
                        <input type="text" name="username" class="form-control" value="<?= $worker['username'] ?>" required>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">Contraseña <?= $editando ? '<small class="text-muted">(dejar vacío para mantener)</small>' : '' ?></label>
                        <input type="password" name="password" class="form-control" <?= $editando ? '' : 'required' ?>>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">DNI</label>
                        <input type="text" name="dni" class="form-control" value="<?= $worker['dni'] ?>" maxlength="8" required>
                    </div>
                </div>

                <div class="row mb-3">
                    <div class="col-md-6">
                        <label class="form-label">Nombres</label>
                        <input type="text" name="nombre" class="form-control" value="<?= $worker['nombre'] ?>" required>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Apellidos</label>
                        <input type="text" name="apellidos" class="form-control" value="<?= $worker['apellidos'] ?>" required>
                    </div>
                </div>

                <div class="row mb-3">
                    <div class="col-md-4">
                        <label class="form-label">Celular</label>
                        <input type="text" name="celular" class="form-control" value="<?= $worker['celular'] ?>">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">Email</label>
                        <input type="email" name="email" class="form-control" value="<?= $worker['email'] ?>">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">Rol</label>
                        <select name="rol" class="form-select">
                            <option value="mecanico" <?= $worker['rol'] == 'mecanico' ? 'selected' : '' ?>>Mecánico</option>
                            <option value="ayudante" <?= $worker['rol'] == 'ayudante' ? 'selected' : '' ?>>Ayudante</option>
                        </select>
                    </div>
                </div>

                <div class="row mb-3">
                    <div class="col-md-4">
                        <label class="form-label">Especialidad</label>
                        <select name="especialidad" class="form-select">
                            <option value="Todos" <?= $worker['especialidad'] == 'Todos' ? 'selected' : '' ?>>Todos</option>
                            <option value="Motos" <?= $worker['especialidad'] == 'Motos' ? 'selected' : '' ?>>Motos</option>
                            <option value="Autos" <?= $worker['especialidad'] == 'Autos' ? 'selected' : '' ?>>Autos</option>
                            <option value="Motokares" <?= $worker['especialidad'] == 'Motokares' ? 'selected' : '' ?>>Motokares</option>
                        </select>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">Comisión (%)</label>
                        <div class="input-group">
                            <input type="number" step="0.01" min="0" max="100" name="comision" class="form-control" value="<?= $worker['comision'] ?>">
                            <span class="input-group-text">%</span>
                        </div>
                    </div>
                    <div class="col-md-4 d-flex align-items-end">
                        <div class="form-check form-switch mt-3">
                            <input class="form-check-input" type="checkbox" name="activo" value="1" id="activoSwitch" <?= $worker['activo'] ? 'checked' : '' ?>>
                            <label class="form-check-label" for="activoSwitch">Activo</label>
                        </div>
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
<?php require_once '../../includes/footer.php'; ?>
