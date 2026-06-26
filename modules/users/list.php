<?php
$page_title = 'Usuarios del Sistema';
require_once '../../includes/header.php';
requireRol('dueño');

$db = getDB();
$stmt = $db->query("SELECT * FROM users ORDER BY activo DESC, rol ASC, apellidos ASC");
$users = $stmt->fetchAll();
?>
<div class="fade-in">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h5 class="mb-0"><i class="bi bi-shield-lock"></i> Usuarios del Sistema</h5>
        <a href="form.php" class="btn btn-primary"><i class="bi bi-plus-circle"></i> Nuevo Usuario</a>
    </div>

    <div class="table-container">
        <table class="table datatable table-hover">
            <thead>
                <tr>
                    <th>Usuario</th>
                    <th>Nombre Completo</th>
                    <th>DNI</th>
                    <th>Rol</th>
                    <th>Celular</th>
                    <th>Email</th>
                    <th>Especialidad</th>
                    <th>Comisión</th>
                    <th>Último Acceso</th>
                    <th>Estado</th>
                    <th style="width:100px">Acciones</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($users as $u): ?>
                <?php
                $rol_class = match($u['rol']) {
                    'dueño' => 'danger',
                    'cajera' => 'primary',
                    'mecanico' => 'success',
                    'ayudante' => 'secondary',
                    default => 'dark'
                };
                $estado = $u['activo'] ? '<span class="badge bg-success">Activo</span>' : '<span class="badge bg-secondary">Inactivo</span>';
                ?>
                <tr>
                    <td><strong><?= $u['username'] ?></strong></td>
                    <td><?= $u['nombre'] . ' ' . $u['apellidos'] ?></td>
                    <td><?= $u['dni'] ?></td>
                    <td><span class="badge bg-<?= $rol_class ?>"><?= ucfirst($u['rol']) ?></span></td>
                    <td><?= $u['celular'] ?: '<span class="text-muted">-</span>' ?></td>
                    <td><?= $u['email'] ?: '<span class="text-muted">-</span>' ?></td>
                    <td><?= $u['especialidad'] ?></td>
                    <td><?= number_format($u['comision'], 1) ?>%</td>
                    <td><?= $u['ultimo_acceso'] ? date('d/m/Y H:i', strtotime($u['ultimo_acceso'])) : '<span class="text-muted">Nunca</span>' ?></td>
                    <td><?= $estado ?></td>
                    <td>
                        <a href="form.php?id=<?= $u['id'] ?>" class="btn btn-sm btn-warning" title="Editar"><i class="bi bi-pencil"></i></a>
                        <?php if ($u['activo'] && $u['id'] != $_SESSION['user_id']): ?>
                        <button onclick="deleteConfirm('deleteForm<?= $u['id'] ?>', '¿Desactivar al usuario <?= $u['username'] ?>?')" class="btn btn-sm btn-danger" title="Desactivar"><i class="bi bi-person-x"></i></button>
                        <form id="deleteForm<?= $u['id'] ?>" action="delete.php" method="POST" style="display:none">
                            <input type="hidden" name="id" value="<?= $u['id'] ?>">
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
