<?php
$page_title = 'Vehículos';
require_once '../../includes/header.php';

$db = getDB();
$search = trim($_GET['search'] ?? '');
$sql = "SELECT v.*, 
        COALESCE(c.razon_social, CONCAT(c.nombres, ' ', c.apellidos)) AS customer_name,
        c.celular AS customer_celular
        FROM vehicles v 
        LEFT JOIN customers c ON v.customer_id = c.id AND c.activo = 1
        WHERE v.activo = 1";
$params = [];

if ($search !== '') {
    $sql .= " AND (v.placa LIKE ? OR v.marca LIKE ? OR v.modelo LIKE ? OR c.razon_social LIKE ? OR CONCAT(c.nombres, ' ', c.apellidos) LIKE ?)";
    $like = "%$search%";
    $params = [$like, $like, $like, $like, $like];
}

$sql .= " ORDER BY v.created_at DESC";
$stmt = $db->prepare($sql);
$stmt->execute($params);
$vehicles = $stmt->fetchAll();
?>
<div class="fade-in">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h5 class="mb-0"><i class="bi bi-car-front"></i> Lista de Vehículos</h5>
        <a href="form.php" class="btn btn-primary"><i class="bi bi-plus-circle"></i> Nuevo Vehículo</a>
    </div>

    <div class="card mb-3">
        <div class="card-body py-2">
            <form method="GET" class="row g-2 align-items-center">
                <div class="col-md-10">
                    <input type="text" name="search" class="form-control" placeholder="Buscar por placa, marca, modelo o cliente..." value="<?= $search ?>">
                </div>
                <div class="col-md-2">
                    <button type="submit" class="btn btn-outline-primary w-100"><i class="bi bi-search"></i> Buscar</button>
                </div>
            </form>
        </div>
    </div>

    <div class="table-container">
        <table class="table datatable table-hover">
            <thead>
                <tr>
                    <th>#</th>
                    <th>Placa</th>
                    <th>Marca</th>
                    <th>Modelo</th>
                    <th>Año</th>
                    <th>Color</th>
                    <th>Tipo</th>
                    <th>Cliente</th>
                    <th>Celular</th>
                    <th style="width:120px">Acciones</th>
                </tr>
            </thead>
            <tbody>
                <?php $i = 1; foreach ($vehicles as $v): ?>
                <tr>
                    <td><?= $i++ ?></td>
                    <td><strong><?= $v['placa'] ?></strong></td>
                    <td><?= $v['marca'] ?></td>
                    <td><?= $v['modelo'] ?></td>
                    <td><?= $v['anio'] ?></td>
                    <td><span class="badge" style="background:<?= $v['color'] ?>;color:#fff"><?= $v['color'] ?></span></td>
                    <td><span class="badge bg-info"><?= $v['tipo'] ?></span></td>
                    <td><a href="../customers/history.php?id=<?= $v['customer_id'] ?>" class="text-decoration-none"><?= $v['customer_name'] ?></a></td>
                    <td><?= $v['customer_celular'] ?></td>
                    <td>
                        <a href="history.php?id=<?= $v['id'] ?>" class="btn btn-sm btn-info" title="Ver detalle"><i class="bi bi-eye"></i></a>
                        <a href="form.php?id=<?= $v['id'] ?>" class="btn btn-sm btn-warning" title="Editar"><i class="bi bi-pencil"></i></a>
                        <button onclick="deleteConfirm('deleteForm<?= $v['id'] ?>', '¿Eliminar vehículo <?= $v['placa'] ?>?')" class="btn btn-sm btn-danger" title="Eliminar"><i class="bi bi-trash"></i></button>
                        <form id="deleteForm<?= $v['id'] ?>" action="delete.php" method="POST" style="display:none">
                            <input type="hidden" name="id" value="<?= $v['id'] ?>">
                        </form>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
<?php require_once '../../includes/footer.php'; ?>
