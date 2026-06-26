<?php
$page_title = 'Órdenes de Trabajo';
require_once '../../includes/header.php';

$db = getDB();
$filtro_estado = $_GET['estado'] ?? '';

$sql = "SELECT wo.*, 
        COALESCE(c.razon_social, CONCAT(c.nombres, ' ', c.apellidos)) AS customer_name,
        c.celular AS customer_celular,
        v.placa, v.marca, v.modelo,
        u.nombre AS user_nombre, u.apellidos AS user_apellidos,
        m.nombre AS mecanico_nombre, m.apellidos AS mecanico_apellidos
        FROM work_orders wo
        LEFT JOIN customers c ON wo.customer_id = c.id AND c.activo = 1
        LEFT JOIN vehicles v ON wo.vehicle_id = v.id AND v.activo = 1
        LEFT JOIN users u ON wo.user_id = u.id
        LEFT JOIN users m ON wo.mecanico_id = m.id
        WHERE 1=1";
$params = [];

if ($filtro_estado !== '') {
    $sql .= " AND wo.estado = ?";
    $params[] = $filtro_estado;
}

$sql .= " ORDER BY wo.created_at DESC";
$stmt = $db->prepare($sql);
$stmt->execute($params);
$orders = $stmt->fetchAll();
?>
<div class="fade-in">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h5 class="mb-0"><i class="bi bi-wrench"></i> Órdenes de Trabajo</h5>
        <div>
            <a href="catalog.php" class="btn btn-outline-info me-2"><i class="bi bi-book"></i> Catálogo Servicios</a>
            <a href="form.php" class="btn btn-primary"><i class="bi bi-plus-circle"></i> Nueva OT</a>
        </div>
    </div>

    <div class="card mb-3">
        <div class="card-body py-2">
            <form method="GET" class="row g-2 align-items-center">
                <div class="col-md-3">
                    <select name="estado" class="form-select" onchange="this.form.submit()">
                        <option value="">Todos los estados</option>
                        <option value="PENDIENTE" <?= $filtro_estado === 'PENDIENTE' ? 'selected' : '' ?>>Pendiente</option>
                        <option value="EN_PROCESO" <?= $filtro_estado === 'EN_PROCESO' ? 'selected' : '' ?>>En Proceso</option>
                        <option value="FINALIZADO" <?= $filtro_estado === 'FINALIZADO' ? 'selected' : '' ?>>Finalizado</option>
                        <option value="ENTREGADO" <?= $filtro_estado === 'ENTREGADO' ? 'selected' : '' ?>>Entregado</option>
                    </select>
                </div>
                <div class="col-md-9 text-end">
                    <span class="text-muted">Total: <?= count($orders) ?> OT(s)</span>
                </div>
            </form>
        </div>
    </div>

    <div class="table-container">
        <table class="table datatable table-hover">
            <thead>
                <tr>
                    <th>N° OT</th>
                    <th>Cliente</th>
                    <th>Vehículo</th>
                    <th>Mecánico</th>
                    <th>Estado</th>
                    <th>Total</th>
                    <th>Fecha</th>
                    <th style="width:100px">Acciones</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($orders as $o): ?>
                <?php
                $badge_class = match($o['estado']) {
                    'PENDIENTE' => 'bg-warning text-dark',
                    'EN_PROCESO' => 'bg-info',
                    'FINALIZADO' => 'bg-success',
                    'ENTREGADO' => 'bg-secondary',
                    default => 'bg-secondary'
                };
                $estado_label = match($o['estado']) {
                    'PENDIENTE' => 'Pendiente',
                    'EN_PROCESO' => 'En Proceso',
                    'FINALIZADO' => 'Finalizado',
                    'ENTREGADO' => 'Entregado',
                    default => $o['estado']
                };
                ?>
                <tr>
                    <td><strong><?= $o['numero'] ?></strong></td>
                    <td>
                        <a href="../customers/history.php?id=<?= $o['customer_id'] ?>" class="text-decoration-none fw-semibold">
                            <?= $o['customer_name'] ?>
                        </a>
                        <br><small class="text-muted"><?= $o['customer_celular'] ?></small>
                    </td>
                    <td><?= $o['placa'] ?> - <?= $o['marca'] ?> <?= $o['modelo'] ?></td>
                    <td><?= $o['mecanico_nombre'] ? $o['mecanico_nombre'] . ' ' . $o['mecanico_apellidos'] : '<span class="text-muted">-</span>' ?></td>
                    <td><span class="badge <?= $badge_class ?> badge-status"><?= $estado_label ?></span></td>
                    <td><strong>S/ <?= number_format($o['total'], 2) ?></strong></td>
                    <td><?= date('d/m/Y H:i', strtotime($o['created_at'])) ?></td>
                    <td>
                        <a href="view.php?id=<?= $o['id'] ?>" class="btn btn-sm btn-info" title="Ver detalle"><i class="bi bi-eye"></i></a>
                        <?php if ($o['estado'] !== 'ENTREGADO'): ?>
                        <a href="form.php?id=<?= $o['id'] ?>" class="btn btn-sm btn-warning" title="Editar"><i class="bi bi-pencil"></i></a>
                        <?php endif; ?>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
<?php require_once '../../includes/footer.php'; ?>
