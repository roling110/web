<?php
$page_title = 'Cotizaciones';
require_once '../../includes/header.php';

$db = getDB();
$filtro_estado = $_GET['estado'] ?? '';

$sql = "SELECT q.*, 
        COALESCE(c.razon_social, CONCAT(c.nombres, ' ', c.apellidos)) AS customer_name,
        c.celular AS customer_celular,
        v.placa, v.marca, v.modelo,
        u.nombre AS user_nombre, u.apellidos AS user_apellidos
        FROM quotations q
        LEFT JOIN customers c ON q.customer_id = c.id AND c.activo = 1
        LEFT JOIN vehicles v ON q.vehicle_id = v.id AND v.activo = 1
        LEFT JOIN users u ON q.user_id = u.id
        WHERE 1=1";
$params = [];

if ($filtro_estado !== '') {
    $sql .= " AND q.estado = ?";
    $params[] = $filtro_estado;
}

$sql .= " ORDER BY q.created_at DESC";
$stmt = $db->prepare($sql);
$stmt->execute($params);
$quotations = $stmt->fetchAll();
?>
<div class="fade-in">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h5 class="mb-0"><i class="bi bi-file-text"></i> Cotizaciones</h5>
        <a href="form.php" class="btn btn-primary"><i class="bi bi-plus-circle"></i> Nueva Cotización</a>
    </div>

    <div class="card mb-3">
        <div class="card-body py-2">
            <form method="GET" class="row g-2 align-items-center">
                <div class="col-md-3">
                    <select name="estado" class="form-select" onchange="this.form.submit()">
                        <option value="">Todos los estados</option>
                        <option value="BORRADOR" <?= $filtro_estado === 'BORRADOR' ? 'selected' : '' ?>>Borrador</option>
                        <option value="ENVIADA" <?= $filtro_estado === 'ENVIADA' ? 'selected' : '' ?>>Enviada</option>
                        <option value="APROBADA" <?= $filtro_estado === 'APROBADA' ? 'selected' : '' ?>>Aprobada</option>
                        <option value="RECHAZADA" <?= $filtro_estado === 'RECHAZADA' ? 'selected' : '' ?>>Rechazada</option>
                    </select>
                </div>
                <div class="col-md-9 text-end">
                    <span class="text-muted">Total: <?= count($quotations) ?> cotización(es)</span>
                </div>
            </form>
        </div>
    </div>

    <div class="table-container">
        <table class="table datatable table-hover">
            <thead>
                <tr>
                    <th>N°</th>
                    <th>Cliente</th>
                    <th>Total</th>
                    <th>Estado</th>
                    <th>Fecha</th>
                    <th style="width:100px">Acciones</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($quotations as $q): ?>
                <?php
                $badge_class = match($q['estado']) {
                    'BORRADOR' => 'bg-secondary',
                    'ENVIADA' => 'bg-info',
                    'APROBADA' => 'bg-success',
                    'RECHAZADA' => 'bg-danger',
                    default => 'bg-secondary'
                };
                ?>
                <tr>
                    <td><strong><?= $q['numero'] ?></strong></td>
                    <td>
                        <a href="../customers/history.php?id=<?= $q['customer_id'] ?>" class="text-decoration-none fw-semibold">
                            <?= $q['customer_name'] ?>
                        </a>
                        <br><small class="text-muted"><?= $q['customer_celular'] ?></small>
                    </td>
                    <td><strong>S/ <?= number_format($q['total'], 2) ?></strong></td>
                    <td><span class="badge <?= $badge_class ?> badge-status"><?= $q['estado'] ?></span></td>
                    <td><?= date('d/m/Y H:i', strtotime($q['created_at'])) ?></td>
                    <td>
                        <a href="view.php?id=<?= $q['id'] ?>" class="btn btn-sm btn-info" title="Ver detalle"><i class="bi bi-eye"></i></a>
                        <?php if ($q['estado'] === 'BORRADOR'): ?>
                        <a href="form.php?id=<?= $q['id'] ?>" class="btn btn-sm btn-warning" title="Editar"><i class="bi bi-pencil"></i></a>
                        <button onclick="deleteConfirm('deleteForm<?= $q['id'] ?>', '¿Eliminar cotización <?= $q['numero'] ?>?')" class="btn btn-sm btn-danger" title="Eliminar"><i class="bi bi-trash"></i></button>
                        <form id="deleteForm<?= $q['id'] ?>" action="delete.php" method="POST" style="display:none">
                            <input type="hidden" name="id" value="<?= $q['id'] ?>">
                        </form>
                        <?php endif; ?>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
<script>
function deleteConfirm(formId, msg) {
    Swal.fire({
        title: '¿Estás seguro?',
        text: msg,
        icon: 'warning',
        showCancelButton: true,
        confirmButtonText: 'Sí, eliminar',
        cancelButtonText: 'Cancelar'
    }).then((result) => {
        if (result.isConfirmed) {
            document.getElementById(formId).submit();
        }
    });
}
</script>
<?php require_once '../../includes/footer.php'; ?>
