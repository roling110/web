<?php
$page_title = 'Nuevo Producto';
require_once '../../includes/header.php';

$db = getDB();
$product = [
    'id' => '',
    'codigo_barras' => '',
    'codigo_interno' => '',
    'nombre' => '',
    'descripcion' => '',
    'categoria' => 'General',
    'marca' => '',
    'precio_compra' => '0.00',
    'precio_venta' => '0.00',
    'stock' => 0,
    'stock_minimo' => 5,
    'unidad' => 'Unidad'
];
$editando = false;

if (isset($_GET['id'])) {
    $stmt = $db->prepare("SELECT * FROM products WHERE id = ? AND activo = 1");
    $stmt->execute([$_GET['id']]);
    $data = $stmt->fetch();
    if ($data) {
        $product = $data;
        $editando = true;
        $page_title = 'Editar Producto';
    }
}

if (isset($_GET['codigo_barras'])) {
    $product['codigo_barras'] = $_GET['codigo_barras'];
}

if (empty($product['codigo_interno']) && !$editando) {
    $max = $db->query("SELECT MAX(CAST(SUBSTRING(codigo_interno, 5) AS UNSIGNED)) FROM products WHERE codigo_interno LIKE 'PRO-%'")->fetchColumn();
    $product['codigo_interno'] = 'PRO-' . str_pad(($max ? $max + 1 : 1), 4, '0', STR_PAD_LEFT);
}

$categorias = ['General', 'Filtros', 'Frenos', 'Bujías', 'Cadena', 'Aceite', 'Lubricantes', 'Suspensión', 'Eléctrico', 'Transmisión', 'Motor', 'Carrocería', 'Llantas', 'Escapes', 'Refrigeración', 'Dirección'];
$unidades = ['Unidad', 'Caja', 'Litro', 'Kilogramo', 'Galón', 'Par', 'Set', 'Metro', 'Paquete', 'Botella'];
?>
<div class="fade-in">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h5 class="mb-0"><i class="bi bi-box-<?= $editando ? 'gear' : 'plus-circle' ?>"></i> <?= $editando ? 'Editar Producto' : 'Nuevo Producto' ?></h5>
        <a href="list.php" class="btn btn-outline-secondary"><i class="bi bi-arrow-left"></i> Volver</a>
    </div>

    <div class="card">
        <div class="card-body">
            <form id="productForm" method="POST" action="save.php">
                <input type="hidden" name="id" value="<?= $product['id'] ?>">

                <div class="row mb-3">
                    <div class="col-md-4">
                        <label class="form-label">Código de Barras</label>
                        <input type="text" name="codigo_barras" class="form-control" value="<?= $product['codigo_barras'] ?>" placeholder="Escanear o ingresar">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label">Código Interno</label>
                        <input type="text" name="codigo_interno" class="form-control" value="<?= $product['codigo_interno'] ?>" readonly>
                    </div>
                    <div class="col-md-5">
                        <label class="form-label">Nombre</label>
                        <input type="text" name="nombre" class="form-control" value="<?= $product['nombre'] ?>" required>
                    </div>
                </div>

                <div class="row mb-3">
                    <div class="col-md-12">
                        <label class="form-label">Descripción</label>
                        <textarea name="descripcion" class="form-control" rows="2"><?= $product['descripcion'] ?></textarea>
                    </div>
                </div>

                <div class="row mb-3">
                    <div class="col-md-4">
                        <label class="form-label">Categoría</label>
                        <select name="categoria" class="form-select select2">
                            <?php foreach ($categorias as $cat): ?>
                            <option value="<?= $cat ?>" <?= $product['categoria'] == $cat ? 'selected' : '' ?>><?= $cat ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">Marca</label>
                        <input type="text" name="marca" class="form-control" value="<?= $product['marca'] ?>" placeholder="Ej: Bosch, NGK, SKF">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">Unidad</label>
                        <select name="unidad" class="form-select select2">
                            <?php foreach ($unidades as $u): ?>
                            <option value="<?= $u ?>" <?= $product['unidad'] == $u ? 'selected' : '' ?>><?= $u ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>

                <div class="row mb-4">
                    <div class="col-md-3">
                        <label class="form-label">Precio Compra</label>
                        <div class="input-group">
                            <span class="input-group-text">S/</span>
                            <input type="number" step="0.01" min="0" name="precio_compra" class="form-control" value="<?= $product['precio_compra'] ?>">
                        </div>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label">Precio Venta</label>
                        <div class="input-group">
                            <span class="input-group-text">S/</span>
                            <input type="number" step="0.01" min="0" name="precio_venta" class="form-control" value="<?= $product['precio_venta'] ?>" required>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label">Stock</label>
                        <input type="number" min="0" name="stock" class="form-control" value="<?= $product['stock'] ?>">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label">Stock Mínimo</label>
                        <input type="number" min="0" name="stock_minimo" class="form-control" value="<?= $product['stock_minimo'] ?>">
                    </div>
                </div>

                <?php if ($editando): ?>
                <div class="alert alert-info py-2 small">
                    <i class="bi bi-info-circle"></i> Para ajustar el stock use el módulo de <strong>kardex</strong> o el <strong>escaner de código</strong>.
                </div>
                <?php endif; ?>

                <div class="d-flex gap-2">
                    <button type="submit" class="btn btn-primary"><i class="bi bi-floppy"></i> Guardar</button>
                    <a href="list.php" class="btn btn-outline-secondary">Cancelar</a>
                </div>
            </form>
        </div>
    </div>
</div>
<?php require_once '../../includes/footer.php'; ?>
