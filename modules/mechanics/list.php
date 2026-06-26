<?php
$page_title = 'Mecánicos';
require_once '../../includes/header.php';

$db = getDB();
$stmt = $db->query("SELECT * FROM users WHERE rol IN ('mecanico','ayudante') ORDER BY activo DESC, apellidos ASC");
$workers = $stmt->fetchAll();
?>
<div class="fade-in">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h5 class="mb-0"><i class="bi bi-person-gear"></i> Mecánicos y Ayudantes</h5>
        <div>
            <a href="ranking.php" class="btn btn-warning me-1"><i class="bi bi-trophy"></i> Ver Ranking</a>
            <a href="form.php" class="btn btn-primary"><i class="bi bi-plus-circle"></i> Nuevo Trabajador</a>
        </div>
    </div>

    <div class="table-container">
        <table class="table datatable table-hover">
            <thead>
                <tr>
                    <th>DNI</th>
                    <th>Nombre</th>
                    <th>Cargo</th>
                    <th>Especialidad</th>
                    <th>Comisión</th>
                    <th>Celular</th>
                    <th>Estado</th>
                    <th style="width:120px">Acciones</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($workers as $w): ?>
                <?php
                $cargo = $w['rol'] == 'mecanico' ? 'Mecánico' : 'Ayudante';
                $estado = $w['activo'] ? '<span class="badge bg-success">Activo</span>' : '<span class="badge bg-secondary">Inactivo</span>';
                ?>
                <tr>
                    <td><?= $w['dni'] ?></td>
                    <td><strong><?= $w['nombre'] . ' ' . $w['apellidos'] ?></strong></td>
                    <td><?= $cargo ?></td>
                    <td><?= $w['especialidad'] ?></td>
                    <td><?= number_format($w['comision'], 1) ?>%</td>
                    <td><?= $w['celular'] ?: '<span class="text-muted">-</span>' ?></td>
                    <td><?= $estado ?></td>
                    <td>
                        <a href="production.php?id=<?= $w['id'] ?>" class="btn btn-sm btn-info" title="Ver producción"><i class="bi bi-graph-up"></i></a>
                        <a href="form.php?id=<?= $w['id'] ?>" class="btn btn-sm btn-warning" title="Editar"><i class="bi bi-pencil"></i></a>
                        <?php if ($w['activo']): ?>
                        <button onclick="deleteConfirm('deleteForm<?= $w['id'] ?>', '¿Desactivar a <?= $w['nombre'] . ' ' . $w['apellidos'] ?>?')" class="btn btn-sm btn-danger" title="Desactivar"><i class="bi bi-person-x"></i></button>
                        <form id="deleteForm<?= $w['id'] ?>" action="delete.php" method="POST" style="display:none">
                            <input type="hidden" name="id" value="<?= $w['id'] ?>">
                        </form>
                        <?php endif; ?>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
<?php require_once '../../includes/footer.php'; ?>
