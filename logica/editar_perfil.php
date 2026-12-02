<?php
require 'funciones.php';
include 'database.php';

session_start();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit('Método no permitido.');
}

if (!isset($_SESSION['usuario_id'])) {
    $_SESSION['error'] = 'Inicia sesión para continuar.';
    header('Location: ../login.php');
    exit();
}

$usuarioId = filter_var($_SESSION['usuario_id'], FILTER_VALIDATE_INT);
if (!$usuarioId) {
    $_SESSION['error'] = 'No se pudo identificar tu cuenta.';
    header('Location: ../login.php');
    exit();
}

$csrfToken = $_POST['_csrf'] ?? '';
if (!is_string($csrfToken) || $csrfToken === '' || !validar_csrf_token($csrfToken)) {
    $_SESSION['error'] = 'La sesión del formulario expiró. Inténtalo de nuevo.';
    header('Location: ../editar_perfil.php');
    exit();
}

$campos = [];
foreach (['nombre_usuario', 'email', 'fecha_nacimiento'] as $campo) {
    $valor = $_POST[$campo] ?? '';
    if (!is_string($valor)) {
        $_SESSION['error'] = 'Revisa los datos del formulario.';
        header('Location: ../editar_perfil.php');
        exit();
    }
    $campos[$campo] = trim($valor);
}

foreach (['biografia', 'ubicacion'] as $campo) {
    $valor = $_POST[$campo] ?? '';
    if (!is_string($valor)) {
        $_SESSION['error'] = 'Revisa los datos del formulario.';
        header('Location: ../editar_perfil.php');
        exit();
    }
    $campos[$campo] = trim($valor);
}

if (in_array('', [
    $campos['nombre_usuario'],
    $campos['email'],
    $campos['fecha_nacimiento'],
], true)) {
    $_SESSION['error'] = 'Completa tu nombre de usuario, correo y fecha de nacimiento.';
    header('Location: ../editar_perfil.php');
    exit();
}

if (!filter_var($campos['email'], FILTER_VALIDATE_EMAIL)) {
    $_SESSION['error'] = 'Escribe un correo electrónico válido.';
    header('Location: ../editar_perfil.php');
    exit();
}

$fechaNacimiento = DateTime::createFromFormat('!Y-m-d', $campos['fecha_nacimiento']);
if (!$fechaNacimiento || $fechaNacimiento->format('Y-m-d') !== $campos['fecha_nacimiento']) {
    $_SESSION['error'] = 'La fecha de nacimiento no es válida.';
    header('Location: ../editar_perfil.php');
    exit();
}

try {
    $stmt = $pdo->prepare(
        'UPDATE usuario
         SET nombre_usuario = :nombre_usuario,
             email = :email,
             biografia = :biografia,
             ubicacion = :ubicacion,
             fecha_nacimiento = :fecha_nacimiento
         WHERE usuario_id = :usuario_id'
    );
    $stmt->execute([
        ':nombre_usuario' => $campos['nombre_usuario'],
        ':email' => $campos['email'],
        ':biografia' => $campos['biografia'],
        ':ubicacion' => $campos['ubicacion'],
        ':fecha_nacimiento' => $campos['fecha_nacimiento'],
        ':usuario_id' => $usuarioId,
    ]);
} catch (PDOException $e) {
    if ($e->getCode() === '23000') {
        $_SESSION['error'] = 'El nombre de usuario o el correo ya están en uso.';
    } else {
        error_log('Error al editar el perfil propio: ' . $e->getMessage());
        $_SESSION['error'] = 'No se pudo actualizar tu perfil. Revisa los logs.';
    }
    header('Location: ../editar_perfil.php');
    exit();
}

$_SESSION['username'] = $campos['nombre_usuario'];
$_SESSION['exito'] = 'Tu perfil se actualizó correctamente.';
header('Location: ../editar_perfil.php');
exit();
