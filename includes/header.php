<?php
require_once __DIR__ . '/auth.php';
requireLogin();

$user = getCurrentUser();
$config = getAllConfig();
$current_page = basename($_SERVER['PHP_SELF']);
$current_module = basename(dirname($_SERVER['PHP_SELF']));
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= APP_NAME ?> - <?= $page_title ?? 'Sistema' ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css" rel="stylesheet">
    <link href="https://cdn.datatables.net/1.13.6/css/dataTables.bootstrap5.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/select2-bootstrap-5-theme@1.3.0/dist/select2-bootstrap-5-theme.min.css" rel="stylesheet">
    <link href="<?= BASE_URL ?>/assets/css/style.css" rel="stylesheet">
</head>
<body>
<div class="wrapper">
    <!-- Sidebar -->
    <nav id="sidebar" class="sidebar">
        <div class="sidebar-header">
            <h5><i class="bi bi-tools"></i> <?= $config['taller_nombre'] ?? APP_NAME ?></h5>
        </div>
        <ul class="nav flex-column">
            <li class="nav-item">
                <a class="nav-link <?= basename($_SERVER['PHP_SELF']) == 'index.php' ? 'active' : '' ?>" href="<?= BASE_URL ?>/index.php">
                    <i class="bi bi-speedometer2"></i> Dashboard
                </a>
            </li>
            <?php if (hasPermission('customers')): ?>
            <li class="nav-item">
                <a class="nav-link <?= $current_module == 'customers' ? 'active' : '' ?>" href="<?= BASE_URL ?>/modules/customers/list.php">
                    <i class="bi bi-people"></i> Clientes
                </a>
            </li>
            <?php endif; ?>
            <?php if (hasPermission('vehicles')): ?>
            <li class="nav-item">
                <a class="nav-link <?= $current_module == 'vehicles' ? 'active' : '' ?>" href="<?= BASE_URL ?>/modules/vehicles/list.php">
                    <i class="bi bi-car-front"></i> Vehículos
                </a>
            </li>
            <?php endif; ?>
            <?php if (hasPermission('services')): ?>
            <li class="nav-item">
                <a class="nav-link <?= $current_module == 'services' ? 'active' : '' ?>" href="<?= BASE_URL ?>/modules/services/list.php">
                    <i class="bi bi-wrench"></i> Órdenes de Trabajo
                </a>
            </li>
            <?php endif; ?>
            <?php if (hasPermission('quotations')): ?>
            <li class="nav-item">
                <a class="nav-link <?= $current_module == 'quotations' ? 'active' : '' ?>" href="<?= BASE_URL ?>/modules/quotations/list.php">
                    <i class="bi bi-file-text"></i> Cotizaciones
                </a>
            </li>
            <?php endif; ?>
            <?php if (hasPermission('inventory')): ?>
            <li class="nav-item">
                <a class="nav-link <?= $current_module == 'inventory' ? 'active' : '' ?>" href="<?= BASE_URL ?>/modules/inventory/list.php">
                    <i class="bi bi-box-seam"></i> Inventario
                </a>
            </li>
            <?php endif; ?>
            <?php if ($user['rol'] == 'dueño'): ?>
            <li class="nav-item">
                <a class="nav-link <?= $current_module == 'mechanics' ? 'active' : '' ?>" href="<?= BASE_URL ?>/modules/mechanics/list.php">
                    <i class="bi bi-person-gear"></i> Mecánicos
                </a>
            </li>
            <?php endif; ?>
            <?php if (hasPermission('cash_register')): ?>
            <li class="nav-item">
                <a class="nav-link <?= $current_module == 'cash_register' ? 'active' : '' ?>" href="<?= BASE_URL ?>/modules/cash_register/index.php">
                    <i class="bi bi-cash"></i> Caja Chica
                </a>
            </li>
            <?php endif; ?>
            <?php if (hasPermission('invoicing')): ?>
            <li class="nav-item">
                <a class="nav-link <?= $current_module == 'invoicing' ? 'active' : '' ?>" href="<?= BASE_URL ?>/modules/invoicing/list.php">
                    <i class="bi bi-receipt"></i> Facturación
                </a>
            </li>
            <?php endif; ?>
            <?php if ($user['rol'] == 'dueño'): ?>
            <li class="nav-item">
                <a class="nav-link <?= $current_module == 'reports' ? 'active' : '' ?>" href="<?= BASE_URL ?>/modules/reports/index.php">
                    <i class="bi bi-graph-up"></i> Reportes
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link <?= $current_module == 'users' ? 'active' : '' ?>" href="<?= BASE_URL ?>/modules/users/list.php">
                    <i class="bi bi-shield-lock"></i> Usuarios
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link <?= $current_module == 'settings' ? 'active' : '' ?>" href="<?= BASE_URL ?>/modules/settings/index.php">
                    <i class="bi bi-gear"></i> Configuración
                </a>
            </li>
            <?php endif; ?>
        </ul>
    </nav>

    <!-- Main content -->
    <div class="content">
        <nav class="navbar navbar-expand navbar-light bg-white shadow-sm">
            <div class="container-fluid">
                <button id="sidebarToggle" class="btn btn-outline-secondary me-2">
                    <i class="bi bi-list"></i>
                </button>
                <span class="navbar-text">
                    <strong><?= $page_title ?? 'Sistema' ?></strong>
                </span>
                <div class="ms-auto d-flex align-items-center">
                    <span class="badge bg-primary me-3">
                        <i class="bi bi-person"></i> <?= $user['nombre_completo'] ?>
                        <span class="badge bg-light text-dark ms-1"><?= ucfirst($user['rol']) ?></span>
                    </span>
                    <a href="<?= BASE_URL ?>/logout.php" class="btn btn-outline-danger btn-sm">
                        <i class="bi bi-box-arrow-right"></i> Salir
                    </a>
                </div>
            </div>
        </nav>

        <div class="container-fluid mt-3">
            <?php if (isset($_SESSION['success'])): ?>
                <div class="alert alert-success alert-dismissible fade show"><?= $_SESSION['success']; unset($_SESSION['success']); ?><button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
            <?php endif; ?>
            <?php if (isset($_SESSION['error'])): ?>
                <div class="alert alert-danger alert-dismissible fade show"><?= $_SESSION['error']; unset($_SESSION['error']); ?><button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
            <?php endif; ?>
