<?php
require 'funciones.php';
include 'database.php';

session_start();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ../registro.php');
    exit();
}

if (isset($_SESSION['usuario_id'])) {
    header('Location: ../index.php');
    exit();
}

$datos = $_POST;
$csrf_token = $datos['_csrf'] ?? '';
$nombre_usuario = $datos['usuario'] ?? '';
$email = $datos['email'] ?? '';
$password = $datos['password'] ?? '';
$fecha_nacimiento = $datos['fecha_nacimiento'] ?? '';

if (empty($csrf_token) || !validar_csrf_token($csrf_token)) {
    $_SESSION['error'] = 'Acceso inválido.';
    error_log('CSRF Inválido. Recibido: ' . $csrf_token . ' Esperado: ' . $_SESSION['_csrf_token']);
    header('Location: ../registro.php');
    exit();
}

if (empty($nombre_usuario) || empty($email) || empty($password) || empty($fecha_nacimiento)) {
    $_SESSION['error'] = 'Todos los campos son obligatorios.';
    header('Location: ../registro.php');
    exit();
}

try {
    $password_hash = password_hash(trim($password), PASSWORD_DEFAULT);

    $stmt = $pdo->prepare("INSERT INTO usuario (nombre_usuario, email, password_hash, fecha_nacimiento)
        VALUES (:nombre_usuario, :email, :password_hash, :fecha_nacimiento)");
    $stmt->execute([
        ':nombre_usuario' => trim($nombre_usuario),
        ':email' => trim($email),
        ':password_hash' => $password_hash,
        ':fecha_nacimiento' => $fecha_nacimiento
    ]);

    $stmt = $pdo->prepare("SELECT usuario_id, nombre_usuario, rol FROM usuario WHERE usuario_id = :usuario_id");
    $stmt->execute([
        ':usuario_id' => $pdo->lastInsertId()
    ]);
    $usuario = $stmt->fetch();
} catch (PDOException $e) {
    if ($e->getCode() == 23000) { // Código de error para violación de clave única
        $_SESSION['error'] = 'El nombre de usuario o el email ya están en uso.';
    } else {
        error_log('Error al crear cuenta: ' . $e->getMessage());
        $_SESSION['error'] = 'Error al crear la cuenta. Contacta al Administrador.';
    }

    header('Location: ../registro.php');
    exit();
}

error_log('Usuario registrado con ID: ' . $usuario['usuario_id'] . ', Nombre de usuario: ' . $usuario['nombre_usuario'] . ', ContraseñaEnc: ' . $password_hash);
$_SESSION['usuario_id'] = $usuario['usuario_id'];
$_SESSION['username'] = $usuario['nombre_usuario'];
$_SESSION['rol'] = $usuario['rol'];
header('Location: ../index.php');
exit();
?>