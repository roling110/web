<?php
$page_title = 'Catálogo de Servicios';
require_once '../../includes/header.php';

$db = getDB();
$stmt = $db->query("SELECT * FROM services_catalog WHERE activo = 1 ORDER BY codigo");
$services = $stmt->fetchAll();
?>
<div class="fade-in">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h5 class="mb-0"><i class="bi bi-book"></i> Catálogo de Servicios</h5>
        <div>
            <a href="list.php" class="btn btn-outline-secondary me-2"><i class="bi bi-arrow-left"></i> OT</a>
            <button class="btn btn-primary" onclick="openModal()"><i class="bi bi-plus-circle"></i> Nuevo Servicio</button>
        </div>
    </div>

    <div class="table-container">
        <table class="table datatable table-hover">
            <thead>
                <tr>
                    <th>Código</th>
                    <th>Nombre</th>
                    <th>Categoría</th>
                    <th>Descripción</th>
                    <th>Precio</th>
                    <th style="width:100px">Acciones</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($services as $s): ?>
                <tr>
                    <td><strong><?= $s['codigo'] ?></strong></td>
                    <td><?= $s['nombre'] ?></td>
                    <td><span class="badge bg-info"><?= $s['categoria'] ?></span></td>
                    <td><?= $s['descripcion'] ?: '-' ?></td>
                    <td><strong>S/ <?= number_format($s['precio'], 2) ?></strong></td>
                    <td>
                        <button class="btn btn-sm btn-warning" onclick="openModal(<?= $s['id'] ?>)"><i class="bi bi-pencil"></i></button>
                        <button class="btn btn-sm btn-danger" onclick="eliminar(<?= $s['id'] ?>, '<?= $s['nombre'] ?>')"><i class="bi bi-trash"></i></button>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<div class="modal fade" id="serviceModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <form id="serviceForm">
                <div class="modal-header">
                    <h5 class="modal-title" id="modalTitle">Nuevo Servicio</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <input type="hidden" name="id" id="svc_id">
                    <div class="mb-3">
                        <label class="form-label">Código <span class="text-danger">*</span></label>
                        <input type="text" name="codigo" id="svc_codigo" class="form-control" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Nombre <span class="text-danger">*</span></label>
                        <input type="text" name="nombre" id="svc_nombre" class="form-control" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Categoría</label>
                        <select name="categoria" id="svc_categoria" class="form-select">
                            <option value="General">General</option>
                            <option value="Mecánica">Mecánica</option>
                            <option value="Mantenimiento">Mantenimiento</option>
                            <option value="Suspensión">Suspensión</option>
                            <option value="Eléctrico">Eléctrico</option>
                            <option value="Carrocería">Carrocería</option>
                            <option value="Diagnóstico">Diagnóstico</option>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Descripción</label>
                        <textarea name="descripcion" id="svc_descripcion" class="form-control" rows="2"></textarea>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Precio (S/) <span class="text-danger">*</span></label>
                        <input type="number" step="0.01" name="precio" id="svc_precio" class="form-control" required>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancelar</button>
                    <button type="submit" class="btn btn-primary"><i class="bi bi-floppy"></i> Guardar</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
function openModal(id) {
    if (id) {
        $.getJSON('catalog_ajax.php?action=get&id=' + id, function(data) {
            if (data.success) {
                $('#svc_id').val(data.service.id);
                $('#svc_codigo').val(data.service.codigo).prop('readonly', true);
                $('#svc_nombre').val(data.service.nombre);
                $('#svc_categoria').val(data.service.categoria);
                $('#svc_descripcion').val(data.service.descripcion);
                $('#svc_precio').val(data.service.precio);
                $('#modalTitle').text('Editar Servicio');
                $('#serviceModal').modal('show');
            }
        });
    } else {
        $('#serviceForm')[0].reset();
        $('#svc_id').val('');
        $('#svc_codigo').prop('readonly', false);
        $('#modalTitle').text('Nuevo Servicio');
        $('#serviceModal').modal('show');
    }
}

$('#serviceForm').on('submit', function(e) {
    e.preventDefault();
    const data = $(this).serialize();
    $.ajax({
        url: 'catalog_ajax.php?action=save',
        method: 'POST',
        data: data,
        dataType: 'json',
        success: function(res) {
            if (res.success) {
                $('#serviceModal').modal('hide');
                Swal.fire('Éxito', res.message, 'success').then(() => location.reload());
            } else {
                Swal.fire('Error', res.message, 'error');
            }
        },
        error: function() {
            Swal.fire('Error', 'Error de conexión', 'error');
        }
    });
});

function eliminar(id, nombre) {
    Swal.fire({
        title: '¿Eliminar servicio?',
        text: nombre,
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: '#d33',
        confirmButtonText: 'Sí, eliminar',
        cancelButtonText: 'Cancelar'
    }).then((result) => {
        if (result.isConfirmed) {
            $.ajax({
                url: 'catalog_ajax.php?action=delete',
                method: 'POST',
                data: { id: id },
                dataType: 'json',
                success: function(res) {
                    if (res.success) {
                        Swal.fire('Éxito', res.message, 'success').then(() => location.reload());
                    } else {
                        Swal.fire('Error', res.message, 'error');
                    }
                }
            });
        }
    });
}
</script>
<?php require_once '../../includes/footer.php'; ?>
