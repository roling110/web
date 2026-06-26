<?php
$page_title = 'Kardex';
require_once '../../includes/header.php';

$db = getDB();
$id = $_GET['id'] ?? 0;

$stmt = $db->prepare("SELECT * FROM products WHERE id = ? AND activo = 1");
$stmt->execute([$id]);
$product = $stmt->fetch();

if (!$product) {
    $_SESSION['error'] = 'Producto no encontrado';
    header('Location: list.php');
    exit;
}

$desde = $_GET['desde'] ?? date('Y-m-01');
$hasta = $_GET['hasta'] ?? date('Y-m-d');

$sql = "SELECT k.*, DATE_FORMAT(k.created_at, '%d/%m/%Y %H:%i') as fecha_fmt FROM kardex k WHERE k.product_id = ? AND DATE(k.created_at) BETWEEN ? AND ? ORDER BY k.created_at DESC";
$stmt = $db->prepare($sql);
$stmt->execute([$id, $desde, $hasta]);
$movements = $stmt->fetchAll();

$total_entradas = 0;
$total_salidas = 0;
foreach ($movements as $m) {
    if ($m['tipo'] == 'ENTRADA') $total_entradas += $m['cantidad'];
    else $total_salidas += $m['cantidad'];
}
?>
<div class="fade-in">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h5 class="mb-0"><i class="bi bi-journal-text"></i> Kardex</h5>
        <a href="list.php" class="btn btn-outline-secondary"><i class="bi bi-arrow-left"></i> Volver</a>
    </div>

    <div class="card mb-3 border-primary">
        <div class="card-header bg-primary text-white">
            <i class="bi bi-box-seam"></i> <?= $product['nombre'] ?>
        </div>
        <div class="card-body py-2">
            <div class="row">
                <div class="col-md-3 small"><span class="text-muted">Código:</span> <strong><?= $product['codigo_interno'] ?></strong></div>
                <div class="col-md-2 small"><span class="text-muted">Barras:</span> <strong><?= $product['codigo_barras'] ?: '---' ?></strong></div>
                <div class="col-md-2 small"><span class="text-muted">Categoría:</span> <strong><?= $product['categoria'] ?></strong></div>
                <div class="col-md-2 small"><span class="text-muted">Marca:</span> <strong><?= $product['marca'] ?: '---' ?></strong></div>
                <div class="col-md-3 small text-end">
                    <span class="text-muted">Stock Actual:</span>
                    <span class="badge bg-<?= $product['stock'] == 0 ? 'danger' : ($product['stock'] <= $product['stock_minimo'] ? 'warning text-dark' : 'success') ?> fs-6">
                        <?= $product['stock'] ?> <?= $product['unidad'] ?>
                    </span>
                </div>
            </div>
        </div>
    </div>

    <div class="card mb-3">
        <div class="card-body py-2">
            <form method="GET" class="row g-2 align-items-end">
                <input type="hidden" name="id" value="<?= $id ?>">
                <div class="col-md-3">
                    <label class="form-label small">Desde</label>
                    <input type="date" name="desde" class="form-control form-control-sm" value="<?= $desde ?>">
                </div>
                <div class="col-md-3">
                    <label class="form-label small">Hasta</label>
                    <input type="date" name="hasta" class="form-control form-control-sm" value="<?= $hasta ?>">
                </div>
                <div class="col-md-3">
                    <button type="submit" class="btn btn-sm btn-primary"><i class="bi bi-funnel"></i> Filtrar</button>
                    <a href="kardex.php?id=<?= $id ?>" class="btn btn-sm btn-outline-secondary">Limpiar</a>
                </div>
                <div class="col-md-3 text-end">
                    <span class="badge bg-success me-1">E: <?= $total_entradas ?></span>
                    <span class="badge bg-danger">S: <?= $total_salidas ?></span>
                </div>
            </form>
        </div>
    </div>

    <div class="table-container">
        <table class="table datatable table-hover">
            <thead>
                <tr>
                    <th>#</th>
                    <th>Fecha</th>
                    <th>Tipo</th>
                    <th>Cantidad</th>
                    <th>P. Unitario</th>
                    <th>Total</th>
                    <th>Stock Ant.</th>
                    <th>Stock Nuevo</th>
                    <th>Referencia</th>
                    <th>Observación</th>
                </tr>
            </thead>
            <tbody>
                <?php $i = 1; foreach ($movements as $m): ?>
                <tr>
                    <td><?= $i++ ?></td>
                    <td><?= $m['fecha_fmt'] ?></td>
                    <td>
                        <?php if ($m['tipo'] == 'ENTRADA'): ?>
                            <span class="badge bg-success">ENTRADA</span>
                        <?php else: ?>
                            <span class="badge bg-danger">SALIDA</span>
                        <?php endif; ?>
                    </td>
                    <td class="text-center fw-bold"><?= $m['cantidad'] ?></td>
                    <td class="text-end"><?= number_format($m['precio_unitario'], 2) ?></td>
                    <td class="text-end fw-semibold"><?= number_format($m['total'], 2) ?></td>
                    <td class="text-center"><?= $m['stock_anterior'] ?></td>
                    <td class="text-center"><?= $m['stock_nuevo'] ?></td>
                    <td><?= $m['referencia_tipo'] ?> <?= $m['referencia_id'] ? '#' . $m['referencia_id'] : '' ?></td>
                    <td class="small text-muted"><?= $m['observacion'] ?></td>
                </tr>
                <?php endforeach; ?>
                <?php if (empty($movements)): ?>
                <tr><td colspan="10" class="text-center text-muted py-3">No hay movimientos en este rango de fechas</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
<?php require_once '../../includes/footer.php'; ?>
