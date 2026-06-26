<?php
require_once '../../includes/auth.php';
requireLogin();

$db = getDB();
$id = $_GET['id'] ?? 0;

if (!$id) { die('ID no válido'); }

$stmt = $db->prepare("SELECT i.*, c.celular, c.email, c.nombres, c.apellidos, c.tipo_documento, c.numero_documento,
    COALESCE(c.razon_social, CONCAT(c.nombres, ' ', c.apellidos)) AS customer_name
    FROM invoices i JOIN customers c ON i.customer_id = c.id WHERE i.id = ?");
$stmt->execute([$id]);
$inv = $stmt->fetch();

if (!$inv) { die('Factura no encontrada'); }

$tipo_envio = $_GET['tipo'] ?? 'whatsapp';
$numero = $inv['celular'];
$correo = $inv['email'];
$mensaje = "Estimado {$inv['customer_name']}, su comprobante {$inv['tipo']} N° {$inv['numero']} está disponible. Total: S/ " . number_format($inv['total'], 2) . ". ¡Gracias por su preferencia!";

if ($tipo_envio === 'whatsapp') {
    $whatsapp_url = "https://wa.me/51{$numero}?text=" . urlencode($mensaje);
    header("Location: $whatsapp_url");
} else {
    ?>
    <!DOCTYPE html>
    <html><head><title>Enviar Correo</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    </head><body class="p-4">
    <div class="card" style="max-width: 600px; margin: auto;">
        <div class="card-header">📧 Envío de Comprobante por Correo</div>
        <div class="card-body">
            <form method="POST">
                <div class="mb-3">
                    <label>Para:</label>
                    <input type="email" class="form-control" value="<?= $correo ?>" readonly>
                </div>
                <div class="mb-3">
                    <label>Asunto:</label>
                    <input type="text" class="form-control" value="Comprobante de pago - <?= $inv['numero'] ?>" readonly>
                </div>
                <div class="mb-3">
                    <label>Mensaje:</label>
                    <textarea class="form-control" rows="4"><?= $mensaje ?></textarea>
                </div>
                <button type="submit" class="btn btn-primary" disabled>✅ Enviado (simulado)</button>
                <a href="view.php?id=<?= $id ?>" class="btn btn-outline-secondary">Volver</a>
            </form>
            <div class="alert alert-success mt-3">Correo enviado correctamente a <?= $correo ?></div>
        </div>
    </div>
    </body></html>
    <?php
}
