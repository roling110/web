<?php
$page_title = 'Inventario';
require_once '../../includes/header.php';

$db = getDB();
$categories = $db->query("SELECT DISTINCT categoria FROM products WHERE activo = 1 AND categoria != '' ORDER BY categoria")->fetchAll(PDO::FETCH_COLUMN);
$products = $db->query("SELECT * FROM products WHERE activo = 1 ORDER BY nombre ASC")->fetchAll();
?>
<div class="fade-in">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h5 class="mb-0"><i class="bi bi-box-seam"></i> Inventario</h5>
        <div>
            <a href="barcode.php" class="btn btn-info me-1"><i class="bi bi-upc-scan"></i> Escanear Código</a>
            <a href="form.php" class="btn btn-primary"><i class="bi bi-plus-circle"></i> Nuevo Producto</a>
        </div>
    </div>

    <div class="card mb-3">
        <div class="card-body py-2">
            <div class="row align-items-center">
                <div class="col-md-3">
                    <select id="filterCategory" class="form-select form-select-sm">
                        <option value="">Todas las categorías</option>
                        <?php foreach ($categories as $cat): ?>
                        <option value="<?= $cat ?>"><?= $cat ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-3">
                    <span class="badge bg-success me-2">Stock OK</span>
                    <span class="badge bg-warning text-dark me-2">Stock Bajo</span>
                    <span class="badge bg-danger">Sin Stock</span>
                </div>
                <div class="col-md-6 text-end text-muted small">
                    Total productos: <?= count($products) ?>
                </div>
            </div>
        </div>
    </div>

    <div class="table-container">
        <table class="table datatable table-hover" id="productsTable">
            <thead>
                <tr>
                    <th>#</th>
                    <th>Código</th>
                    <th>Nombre</th>
                    <th>Categoría</th>
                    <th>Marca</th>
                    <th>P. Compra</th>
                    <th>P. Venta</th>
                    <th>Stock</th>
                    <th>Stock Mín</th>
                    <th>Estado</th>
                    <th style="width:120px">Acciones</th>
                </tr>
            </thead>
            <tbody>
                <?php $i = 1; foreach ($products as $p):
                    $stockClass = 'bg-success';
                    $stockText = 'OK';
                    if ($p['stock'] == 0) { $stockClass = 'bg-danger'; $stockText = 'Sin Stock'; }
                    elseif ($p['stock'] <= $p['stock_minimo']) { $stockClass = 'bg-warning text-dark'; $stockText = 'Bajo'; }
                ?>
                <tr data-category="<?= $p['categoria'] ?>">
                    <td><?= $i++ ?></td>
                    <td><span class="badge bg-secondary"><?= $p['codigo_interno'] ?></span></td>
                    <td>
                        <a href="kardex.php?id=<?= $p['id'] ?>" class="text-decoration-none fw-semibold" title="Ver kardex">
                            <?= $p['nombre'] ?>
                        </a>
                    </td>
                    <td><?= $p['categoria'] ?></td>
                    <td><?= $p['marca'] ?></td>
                    <td class="text-end"><?= number_format($p['precio_compra'], 2) ?></td>
                    <td class="text-end"><?= number_format($p['precio_venta'], 2) ?></td>
                    <td class="text-center fw-bold"><?= $p['stock'] ?></td>
                    <td class="text-center"><?= $p['stock_minimo'] ?></td>
                    <td><span class="badge <?= $stockClass ?>"><?= $stockText ?></span></td>
                    <td>
                        <a href="form.php?id=<?= $p['id'] ?>" class="btn btn-sm btn-warning" title="Editar"><i class="bi bi-pencil"></i></a>
                        <a href="kardex.php?id=<?= $p['id'] ?>" class="btn btn-sm btn-info" title="Kardex"><i class="bi bi-journal-text"></i></a>
                        <button onclick="deleteConfirm('deleteForm<?= $p['id'] ?>', '¿Eliminar el producto <?= $p['nombre'] ?>?')" class="btn btn-sm btn-danger" title="Eliminar"><i class="bi bi-trash"></i></button>
                        <form id="deleteForm<?= $p['id'] ?>" action="delete.php" method="POST" style="display:none">
                            <input type="hidden" name="id" value="<?= $p['id'] ?>">
                        </form>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<script>
$(document).ready(function() {
    var table = $('#productsTable').DataTable();

    $('#filterCategory').on('change', function() {
        var val = $(this).val();
        table.column(3).search(val).draw();
    });
});
</script>
<?php require_once '../../includes/footer.php'; ?>
