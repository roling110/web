<?php
$page_title = 'Clientes';
require_once '../../includes/header.php';

$db = getDB();
$stmt = $db->query("SELECT * FROM customers WHERE activo = 1 ORDER BY created_at DESC");
$customers = $stmt->fetchAll();
?>
<div class="fade-in">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h5 class="mb-0"><i class="bi bi-people"></i> Lista de Clientes</h5>
        <a href="form.php" class="btn btn-primary"><i class="bi bi-plus-circle"></i> Nuevo Cliente</a>
    </div>

    <div class="table-container">
        <table class="table datatable table-hover">
            <thead>
                <tr>
                    <th>#</th>
                    <th>Doc.</th>
                    <th>N° Documento</th>
                    <th>Nombres/Razón Social</th>
                    <th>Celular</th>
                    <th>Email</th>
                    <th>Dirección</th>
                    <th>Estado SUNAT</th>
                    <th style="width:100px">Acciones</th>
                </tr>
            </thead>
            <tbody>
                <?php $i = 1; foreach ($customers as $c): ?>
                <tr>
                    <td><?= $i++ ?></td>
                    <td><span class="badge bg-secondary"><?= $c['tipo_documento'] ?></span></td>
                    <td><?= $c['numero_documento'] ?></td>
                    <td>
                        <a href="history.php?id=<?= $c['id'] ?>" class="text-decoration-none fw-semibold">
                            <?= $c['razon_social'] ?: $c['nombres'] . ' ' . $c['apellidos'] ?>
                        </a>
                    </td>
                    <td><?= $c['celular'] ?></td>
                    <td><?= $c['email'] ?></td>
                    <td><?= $c['direccion'] ?></td>
                    <td>
                        <?php if ($c['estado_sunat'] == 'ACTIVO'): ?>
                            <span class="badge bg-success">Activo</span>
                        <?php elseif ($c['estado_sunat']): ?>
                            <span class="badge bg-warning text-dark"><?= $c['estado_sunat'] ?></span>
                        <?php else: ?>
                            <span class="badge bg-secondary">---</span>
                        <?php endif; ?>
                    </td>
                    <td>
                        <a href="form.php?id=<?= $c['id'] ?>" class="btn btn-sm btn-warning" title="Editar"><i class="bi bi-pencil"></i></a>
                        <button onclick="deleteConfirm('deleteForm<?= $c['id'] ?>', '¿Eliminar a <?= $c['razon_social'] ?: $c['nombres'] . ' ' . $c['apellidos'] ?>?')" class="btn btn-sm btn-danger" title="Eliminar"><i class="bi bi-trash"></i></button>
                        <form id="deleteForm<?= $c['id'] ?>" action="delete.php" method="POST" style="display:none">
                            <input type="hidden" name="id" value="<?= $c['id'] ?>">
                        </form>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
<?php require_once '../../includes/footer.php'; ?>
