<?php
require 'funciones.php';
include 'database.php';

session_start();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ../login.php');
    exit();
}

if (isset($_SESSION['usuario_id'])) {
    header('Location: ../index.php');
    exit();
}

$datos = $_POST;
$csrf_token = $datos['_csrf'] ?? '';
$nombre_usuario = $datos['usuario'] ?? '';
$password = $datos['password'] ?? '';

if (empty($csrf_token) || !validar_csrf_token($csrf_token)) {
    $_SESSION['error'] = 'Acceso inválido.';
    error_log('CSRF Inválido. Recibido: ' . $csrf_token . ' Esperado: ' . $_SESSION['_csrf_token']);
    header('Location: ../login.php');
    exit();
}

if (empty($nombre_usuario) || empty($password)) {
    $_SESSION['error'] = 'Todos los campos son obligatorios.';
    header('Location: ../login.php');
    exit();
}

try {
    $stmt = $pdo->prepare("SELECT usuario_id, nombre_usuario, password_hash, rol
        FROM usuario WHERE nombre_usuario = :nombre_usuario");
    $stmt->execute([
        ':nombre_usuario' => trim($nombre_usuario)
    ]);
    $usuario = $stmt->fetch();
} catch (PDOException $e) {
    error_log('Error al iniciar sesión: ' . $e->getMessage());
    $_SESSION['error'] = 'Error al iniciar sesión. Contacta al Administrador.';
    header('Location: ../login.php');
    exit();
}

if (!$usuario || !password_verify(trim($password), $usuario['password_hash'])) {
    $_SESSION['error'] = 'Usuario o contraseña incorrectos.';
    error_log('Contraseña incorrecta. Recibido: ' . password_hash($password, PASSWORD_DEFAULT) . ' Esperado: ' . $usuario['password_hash']);
    header('Location: ../login.php');
    exit();
}

$_SESSION['usuario_id'] = $usuario['usuario_id'];
$_SESSION['username'] = $usuario['nombre_usuario'];
$_SESSION['rol'] = $usuario['rol'];
header('Location: ../index.php');
exit();
?>