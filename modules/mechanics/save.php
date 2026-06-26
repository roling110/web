<?php
require_once '../../includes/auth.php';
requireLogin();
if ($_SESSION['rol'] !== 'dueño') {
    $_SESSION['error'] = 'Sin permisos para realizar esta operación';
    header('Location: list.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    $_SESSION['error'] = 'Solicitud inválida';
    header('Location: list.php');
    exit;
}

$db = getDB();
$id = $_POST['id'] ?? '';
$username = trim($_POST['username'] ?? '');
$password = $_POST['password'] ?? '';
$dni = trim($_POST['dni'] ?? '');
$nombre = trim($_POST['nombre'] ?? '');
$apellidos = trim($_POST['apellidos'] ?? '');
$celular = trim($_POST['celular'] ?? '');
$email = trim($_POST['email'] ?? '');
$rol = $_POST['rol'] ?? 'mecanico';
$especialidad = $_POST['especialidad'] ?? 'Todos';
$comision = floatval($_POST['comision'] ?? 0);
$activo = isset($_POST['activo']) ? 1 : 0;

if (empty($username) || empty($dni) || empty($nombre) || empty($apellidos)) {
    $_SESSION['error'] = 'Todos los campos obligatorios deben ser llenados';
    header('Location: ' . (empty($id) ? 'form.php' : 'form.php?id=' . $id));
    exit;
}

try {
    if (empty($id)) {
        if (empty($password)) {
            $_SESSION['error'] = 'La contraseña es obligatoria para nuevos usuarios';
            header('Location: form.php');
            exit;
        }
        $hash = password_hash($password, PASSWORD_DEFAULT);
        $stmt = $db->prepare("INSERT INTO users (username, password, dni, nombre, apellidos, celular, email, rol, especialidad, comision, activo) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
        $stmt->execute([$username, $hash, $dni, $nombre, $apellidos, $celular ?: null, $email ?: null, $rol, $especialidad, $comision, $activo]);
        $_SESSION['success'] = 'Trabajador creado correctamente';
    } else {
        if (!empty($password)) {
            $hash = password_hash($password, PASSWORD_DEFAULT);
            $stmt = $db->prepare("UPDATE users SET username = ?, password = ?, dni = ?, nombre = ?, apellidos = ?, celular = ?, email = ?, rol = ?, especialidad = ?, comision = ?, activo = ? WHERE id = ? AND rol IN ('mecanico','ayudante')");
            $stmt->execute([$username, $hash, $dni, $nombre, $apellidos, $celular ?: null, $email ?: null, $rol, $especialidad, $comision, $activo, $id]);
        } else {
            $stmt = $db->prepare("UPDATE users SET username = ?, dni = ?, nombre = ?, apellidos = ?, celular = ?, email = ?, rol = ?, especialidad = ?, comision = ?, activo = ? WHERE id = ? AND rol IN ('mecanico','ayudante')");
            $stmt->execute([$username, $dni, $nombre, $apellidos, $celular ?: null, $email ?: null, $rol, $especialidad, $comision, $activo, $id]);
        }
        $_SESSION['success'] = 'Trabajador actualizado correctamente';
    }

    header('Location: list.php');
} catch (Exception $e) {
    if ($e->getCode() == 23000) {
        $_SESSION['error'] = 'El username o DNI ya existe';
    } else {
        $_SESSION['error'] = 'Error al guardar: ' . $e->getMessage();
    }
    header('Location: ' . (empty($id) ? 'form.php' : 'form.php?id=' . $id));
}
exit;
