<?php
require_once '../../includes/auth.php';
requireLogin();
requireRol('dueño');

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
$rol = $_POST['rol'] ?? 'cajera';
$especialidad = $_POST['especialidad'] ?? 'Todos';
$comision = floatval($_POST['comision'] ?? 0);
$activo = isset($_POST['activo']) ? 1 : 0;

if (empty($username) || empty($dni) || empty($nombre) || empty($apellidos)) {
    $_SESSION['error'] = 'Todos los campos obligatorios deben ser llenados';
    header('Location: ' . (empty($id) ? 'form.php' : 'form.php?id=' . $id));
    exit;
}

if ($rol === 'dueño' && $id != '' && $id != $_SESSION['user_id']) {
    $_SESSION['error'] = 'No puedes cambiar el rol de otro usuario a dueño';
    header('Location: list.php');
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
        $_SESSION['success'] = 'Usuario creado correctamente';
    } else {
        if (!empty($password)) {
            $hash = password_hash($password, PASSWORD_DEFAULT);
            $stmt = $db->prepare("UPDATE users SET username = ?, password = ?, dni = ?, nombre = ?, apellidos = ?, celular = ?, email = ?, rol = ?, especialidad = ?, comision = ?, activo = ? WHERE id = ?");
            $stmt->execute([$username, $hash, $dni, $nombre, $apellidos, $celular ?: null, $email ?: null, $rol, $especialidad, $comision, $activo, $id]);
        } else {
            $stmt = $db->prepare("UPDATE users SET username = ?, dni = ?, nombre = ?, apellidos = ?, celular = ?, email = ?, rol = ?, especialidad = ?, comision = ?, activo = ? WHERE id = ?");
            $stmt->execute([$username, $dni, $nombre, $apellidos, $celular ?: null, $email ?: null, $rol, $especialidad, $comision, $activo, $id]);
        }

        if ($id == $_SESSION['user_id'] && $activo == 1) {
            $_SESSION['username'] = $username;
            $_SESSION['nombre'] = $nombre;
            $_SESSION['apellidos'] = $apellidos;
            $_SESSION['rol'] = $rol;
            $_SESSION['dni'] = $dni;
        }

        $_SESSION['success'] = 'Usuario actualizado correctamente';
    }

    header('Location: list.php');
} catch (Exception $e) {
    if ($e->getCode() == 23000) {
        $_SESSION['error'] = 'El nombre de usuario o DNI ya existe en el sistema';
    } else {
        $_SESSION['error'] = 'Error al guardar: ' . $e->getMessage();
    }
    header('Location: ' . (empty($id) ? 'form.php' : 'form.php?id=' . $id));
}
exit;
