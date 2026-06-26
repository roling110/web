<?php
$page_title = 'Configuración del Sistema';
require_once '../../includes/header.php';
requireRol('dueño');

$db = getDB();
$stmt = $db->query("SELECT config_key, config_value FROM system_config");
$config = [];
while ($row = $stmt->fetch()) {
    $config[$row['config_key']] = $row['config_value'];
}
?>
<div class="fade-in">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h5 class="mb-0"><i class="bi bi-gear"></i> Configuración del Sistema</h5>
    </div>

    <form method="POST" action="save.php" enctype="multipart/form-data">
        <div class="card mb-3">
            <div class="card-header"><i class="bi bi-building"></i> Datos del Taller</div>
            <div class="card-body">
                <div class="row mb-3">
                    <div class="col-md-4">
                        <label class="form-label">Nombre del Taller</label>
                        <input type="text" name="taller_nombre" class="form-control" value="<?= htmlspecialchars($config['taller_nombre'] ?? '') ?>" required>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">RUC</label>
                        <input type="text" name="taller_ruc" class="form-control" value="<?= htmlspecialchars($config['taller_ruc'] ?? '') ?>" maxlength="11" required>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">Teléfono</label>
                        <input type="text" name="taller_telefono" class="form-control" value="<?= htmlspecialchars($config['taller_telefono'] ?? '') ?>">
                    </div>
                </div>
                <div class="row mb-3">
                    <div class="col-md-6">
                        <label class="form-label">Dirección</label>
                        <input type="text" name="taller_direccion" class="form-control" value="<?= htmlspecialchars($config['taller_direccion'] ?? '') ?>">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label">Correo</label>
                        <input type="email" name="taller_correo" class="form-control" value="<?= htmlspecialchars($config['taller_correo'] ?? '') ?>">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label">Logo</label>
                        <input type="file" name="taller_logo" class="form-control" accept="image/*">
                        <?php if (!empty($config['taller_logo'])): ?>
                        <div class="mt-2">
                            <img src="<?= BASE_URL . '/' . $config['taller_logo'] ?>" height="40" alt="logo">
                            <small class="text-muted ms-2">(Dejar vacío para mantener actual)</small>
                        </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>

        <div class="card mb-3">
            <div class="card-header"><i class="bi bi-tags"></i> Precios</div>
            <div class="card-body">
                <div class="row mb-3">
                    <div class="col-md-3">
                        <label class="form-label">IGV (%)</label>
                        <div class="input-group">
                            <input type="number" step="0.01" name="igv" class="form-control" value="<?= $config['igv'] ?? '18' ?>">
                            <span class="input-group-text">%</span>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label">Descuento Máx. Cajera (%)</label>
                        <div class="input-group">
                            <input type="number" step="0.01" name="descuento_maximo_cajera" class="form-control" value="<?= $config['descuento_maximo_cajera'] ?? '15' ?>">
                            <span class="input-group-text">%</span>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label">Descuento Máx. Dueño (%)</label>
                        <div class="input-group">
                            <input type="number" step="0.01" name="descuento_maximo_dueño" class="form-control" value="<?= $config['descuento_maximo_dueño'] ?? '100' ?>">
                            <span class="input-group-text">%</span>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label">Moneda</label>
                        <select name="moneda" class="form-select">
                            <option value="S/" <?= ($config['moneda'] ?? 'S/') == 'S/' ? 'selected' : '' ?>>S/ (Soles)</option>
                            <option value="$" <?= ($config['moneda'] ?? '') == '$' ? 'selected' : '' ?>>$ (Dólares)</option>
                        </select>
                    </div>
                </div>
            </div>
        </div>

        <div class="card mb-3">
            <div class="card-header"><i class="bi bi-cloud"></i> SUNAT</div>
            <div class="card-body">
                <div class="row mb-3">
                    <div class="col-md-4">
                        <label class="form-label">Certificado Digital</label>
                        <input type="file" name="sunat_certificado" class="form-control" accept=".pfx,.p12">
                        <?php if (!empty($config['sunat_certificado'])): ?>
                        <small class="text-muted">Archivo actual: <?= basename($config['sunat_certificado']) ?> (dejar vacío para mantener)</small>
                        <?php endif; ?>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">Contraseña del Certificado</label>
                        <input type="password" name="sunat_password" class="form-control" value="<?= htmlspecialchars($config['sunat_password'] ?? '') ?>">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">Ambiente</label>
                        <select name="sunat_ambiente" class="form-select">
                            <option value="PRUEBAS" <?= ($config['sunat_ambiente'] ?? 'PRUEBAS') == 'PRUEBAS' ? 'selected' : '' ?>>Pruebas</option>
                            <option value="PRODUCCION" <?= ($config['sunat_ambiente'] ?? '') == 'PRODUCCION' ? 'selected' : '' ?>>Producción</option>
                        </select>
                    </div>
                </div>
                <div class="row mb-3">
                    <div class="col-md-6">
                        <label class="form-label">Usuario SOL</label>
                        <input type="text" name="sunat_usuario" class="form-control" value="<?= htmlspecialchars($config['sunat_usuario'] ?? '') ?>">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Clave SOL</label>
                        <input type="password" name="sunat_clave" class="form-control" value="<?= htmlspecialchars($config['sunat_clave'] ?? '') ?>">
                    </div>
                </div>
            </div>
        </div>

        <div class="card mb-3">
            <div class="card-header"><i class="bi bi-bell"></i> Notificaciones</div>
            <div class="card-body">
                <div class="row">
                    <div class="col-md-3">
                        <div class="form-check form-switch">
                            <input class="form-check-input" type="checkbox" name="notificacion_whatsapp" value="1" id="notif_wa" <?= ($config['notificacion_whatsapp'] ?? '1') == '1' ? 'checked' : '' ?>>
                            <label class="form-check-label" for="notif_wa">Notificaciones WhatsApp</label>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="form-check form-switch">
                            <input class="form-check-input" type="checkbox" name="notificacion_correo" value="1" id="notif_mail" <?= ($config['notificacion_correo'] ?? '1') == '1' ? 'checked' : '' ?>>
                            <label class="form-check-label" for="notif_mail">Notificaciones por Correo</label>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="form-check form-switch">
                            <input class="form-check-input" type="checkbox" name="alerta_stock_bajo" value="1" id="alert_stock" <?= ($config['alerta_stock_bajo'] ?? '1') == '1' ? 'checked' : '' ?>>
                            <label class="form-check-label" for="alert_stock">Alertas de Stock Bajo</label>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="form-check form-switch">
                            <input class="form-check-input" type="checkbox" name="reporte_diario_dueno" value="1" id="rep_diario" <?= ($config['reporte_diario_dueno'] ?? '1') == '1' ? 'checked' : '' ?>>
                            <label class="form-check-label" for="rep_diario">Reporte Diario al Dueño</label>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="card mb-3">
            <div class="card-header"><i class="bi bi-printer"></i> Impresión</div>
            <div class="card-body">
                <div class="row mb-3">
                    <div class="col-md-4">
                        <label class="form-label">Modelo de Impresora</label>
                        <input type="text" name="impresora_modelo" class="form-control" value="<?= htmlspecialchars($config['impresora_modelo'] ?? 'EPSON TM-T88V') ?>">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">Puerto</label>
                        <input type="text" name="impresora_puerto" class="form-control" value="<?= htmlspecialchars($config['impresora_puerto'] ?? 'USB') ?>">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">Ancho de Papel</label>
                        <select name="impresora_ancho" class="form-select">
                            <option value="80mm" <?= ($config['impresora_ancho'] ?? '80mm') == '80mm' ? 'selected' : '' ?>>80mm</option>
                            <option value="58mm" <?= ($config['impresora_ancho'] ?? '') == '58mm' ? 'selected' : '' ?>>58mm</option>
                        </select>
                    </div>
                </div>
                <div class="row">
                    <div class="col-md-4">
                        <div class="form-check form-switch">
                            <input class="form-check-input" type="checkbox" name="impresora_auto" value="1" id="imp_auto" <?= ($config['impresora_auto'] ?? '1') == '1' ? 'checked' : '' ?>>
                            <label class="form-check-label" for="imp_auto">Impresión Automática</label>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="d-flex gap-2 mb-4">
            <button type="submit" class="btn btn-primary btn-lg"><i class="bi bi-floppy"></i> Guardar Configuración</button>
            <a href="<?= BASE_URL ?>/index.php" class="btn btn-outline-secondary btn-lg">Cancelar</a>
        </div>
    </form>
</div>
<?php require_once '../../includes/footer.php'; ?>
