<?php
require_once __DIR__ . '/includes/config.php';

try {
    $pdo = new PDO("mysql:host=" . DB_HOST, DB_USER, DB_PASS);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    $sql = file_get_contents(__DIR__ . '/database.sql');
    $pdo->exec($sql);
    
    echo "<h2 style='color: green; font-family: sans-serif;'>✅ Sistema instalado correctamente</h2>";
    echo "<p style='font-family: sans-serif;'>Base de datos creada: <strong>" . DB_NAME . "</strong></p>";
    echo "<p style='font-family: sans-serif;'>Usuario admin: <strong>admin</strong> / Contraseña: <strong>password</strong></p>";
    echo "<p style='font-family: sans-serif;'><a href='" . BASE_URL . "/login.php' style='padding: 10px 20px; background: #1a237e; color: white; text-decoration: none; border-radius: 5px;'>Ir al Login</a></p>";
    
} catch (PDOException $e) {
    echo "<h2 style='color: red; font-family: sans-serif;'>❌ Error de instalación</h2>";
    echo "<p style='font-family: sans-serif;'>" . $e->getMessage() . "</p>";
}
