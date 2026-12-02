<?php
require 'funciones.php';
include 'database.php';

session_start();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit('Método no permitido.');
}

if (!isset($_SESSION['usuario_id'], $_SESSION['rol'])) {
    $_SESSION['error'] = 'Inicia sesión para continuar.';
    header('Location: ../login.php');
    exit();
}

$esAdmin = $_SESSION['rol'] === 'ADMIN';
$destino = $esAdmin ? '../admin/administrar_usuarios.php' : '../index.php';
$usuarioId = filter_var($_POST['usuario_id'] ?? null, FILTER_VALIDATE_INT);
$usuarioSesionId = filter_var($_SESSION['usuario_id'], FILTER_VALIDATE_INT);

if (!$usuarioId || (!$esAdmin && (!$usuarioSesionId || $usuarioId !== $usuarioSesionId))) {
    $_SESSION['error'] = 'No tienes permiso para editar este usuario.';
    header('Location: ' . $destino);
    exit();
}

$csrf_token = $_POST['_csrf'] ?? '';
if (!is_string($csrf_token) || $csrf_token === '' || !validar_csrf_token($csrf_token)) {
    $_SESSION['error'] = 'La sesión del formulario expiró. Inténtalo de nuevo.';
    header('Location: ' . $destino);
    exit();
}

$campos = [];
foreach (['nombre_usuario', 'email', 'fecha_nacimiento'] as $campo) {
    $valor = $_POST[$campo] ?? '';
    if (!is_string($valor)) {
        $_SESSION['error'] = 'Revisa los datos del formulario.';
        header('Location: ' . $destino);
        exit();
    }
    $campos[$campo] = trim($valor);
}

if (in_array('', $campos, true)) {
    $_SESSION['error'] = 'Completa todos los campos con datos válidos.';
    header('Location: ' . $destino);
    exit();
}

$fechaNacimiento = DateTime::createFromFormat('!Y-m-d', $campos['fecha_nacimiento']);
if (!$fechaNacimiento || $fechaNacimiento->format('Y-m-d') !== $campos['fecha_nacimiento']) {
    $_SESSION['error'] = 'La fecha de nacimiento no es válida.';
    header('Location: ' . $destino);
    exit();
}

try {
    $stmt = $pdo->prepare('SELECT rol FROM usuario WHERE usuario_id = :usuario_id');
    $stmt->execute([':usuario_id' => $usuarioId]);
    $usuario = $stmt->fetch();

    if (!$usuario) {
        $_SESSION['error'] = 'No se encontró el usuario seleccionado.';
        header('Location: ' . $destino);
        exit();
    }

    $rol = $usuario['rol'];
    if ($esAdmin) {
        $rolEnviado = $_POST['rol'] ?? '';
        if (!is_string($rolEnviado) || !in_array($rolEnviado, ['USUARIO', 'ADMIN'], true)) {
            $_SESSION['error'] = 'Selecciona un rol válido.';
            header('Location: ' . $destino);
            exit();
        }
        $rol = $rolEnviado;
    }

    $stmt = $pdo->prepare(
        'UPDATE usuario
         SET nombre_usuario = :nombre_usuario,
             email = :email,
             biografia = :biografia,
             ubicacion = :ubicacion,
             fecha_nacimiento = :fecha_nacimiento,
             rol = :rol
         WHERE usuario_id = :usuario_id'
    );
    $stmt->execute([
        ':nombre_usuario' => $campos['nombre_usuario'],
        ':email' => $campos['email'],
        ':biografia' => $_POST['biografia'],
        ':ubicacion' => $_POST['ubicacion'],
        ':fecha_nacimiento' => $campos['fecha_nacimiento'],
        ':rol' => $rol,
        ':usuario_id' => $usuarioId,
    ]);
} catch (PDOException $e) {
    if ($e->getCode() === '23000') {
        $_SESSION['error'] = 'El nombre de usuario o el email ya están en uso.';
    } else {
        error_log('Error al editar un usuario: ' . $e->getMessage());
        $_SESSION['error'] = 'No se pudo actualizar el usuario. Revisa los logs.';
    }
    header('Location: ' . $destino);
    exit();
}

if ($usuarioSesionId === $usuarioId) {
    $_SESSION['username'] = $campos['nombre_usuario'];
}

$_SESSION['exito'] = 'Usuario actualizado correctamente.';
header('Location: ' . $destino);
exit();
