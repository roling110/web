<?php
require_once __DIR__ . '/db.php';

function login($username, $password) {
    $db = getDB();
    $stmt = $db->prepare("SELECT * FROM users WHERE username = ? AND activo = 1");
    $stmt->execute([$username]);
    $user = $stmt->fetch();
    
    if ($user && password_verify($password, $user['password'])) {
        $_SESSION['user_id'] = $user['id'];
        $_SESSION['username'] = $user['username'];
        $_SESSION['nombre'] = $user['nombre'];
        $_SESSION['apellidos'] = $user['apellidos'];
        $_SESSION['rol'] = $user['rol'];
        $_SESSION['dni'] = $user['dni'];
        
        $stmt = $db->prepare("UPDATE users SET ultimo_acceso = NOW() WHERE id = ?");
        $stmt->execute([$user['id']]);
        
        return true;
    }
    return false;
}

function isLoggedIn() {
    return isset($_SESSION['user_id']);
}

function requireLogin() {
    if (!isLoggedIn()) {
        header('Location: ' . BASE_URL . '/login.php');
        exit;
    }
}

function requireRol($roles) {
    if (!is_array($roles)) {
        $roles = [$roles];
    }
    if (!in_array($_SESSION['rol'], $roles)) {
        header('Location: ' . BASE_URL . '/index.php');
        exit;
    }
}

function logout() {
    session_destroy();
    header('Location: ' . BASE_URL . '/login.php');
    exit;
}

function getCurrentUser() {
    return [
        'id' => $_SESSION['user_id'],
        'username' => $_SESSION['username'],
        'nombre' => $_SESSION['nombre'],
        'apellidos' => $_SESSION['apellidos'],
        'rol' => $_SESSION['rol'],
        'dni' => $_SESSION['dni'],
        'nombre_completo' => $_SESSION['nombre'] . ' ' . $_SESSION['apellidos']
    ];
}

function hasPermission($module, $action = 'view') {
    $user = getCurrentUser();
    if ($user['rol'] === 'dueño') return true;
    
    $permissions = [
        'cajera' => [
            'view' => ['dashboard', 'customers', 'vehicles', 'services', 'quotations', 'inventory', 'cash_register', 'invoicing'],
            'edit' => ['customers', 'vehicles', 'services', 'quotations', 'inventory', 'cash_register', 'invoicing']
        ],
        'mecanico' => [
            'view' => ['dashboard', 'services'],
            'edit' => ['services']
        ],
        'ayudante' => [
            'view' => ['services'],
            'edit' => ['services']
        ]
    ];
    
    if (!isset($permissions[$user['rol']])) return false;
    if (!in_array($module, $permissions[$user['rol']][$action] ?? [])) return false;
    
    return true;
}
