<?php
require 'funciones.php';
include 'database.php';

session_start();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit('Método no permitido.');
}

if (!isset($_SESSION['rol']) || $_SESSION['rol'] !== 'ADMIN') {
    header('Location: ../index.php');
    exit();
}

$csrf_token = $_POST['_csrf'] ?? '';
if ($csrf_token === '' || !validar_csrf_token($csrf_token)) {
    $_SESSION['error'] = 'Acceso inválido.';
    error_log('CSRF Inválido. Recibido: ' . $csrf_token . ' Esperado: ' . $_SESSION['_csrf_token']);
    header('Location: ../admin/administrar_usuarios.php');
    exit();
}

$usuarioId = filter_input(INPUT_POST, 'usuario_id', FILTER_VALIDATE_INT);
if (!$usuarioId) {
    $_SESSION['error'] = 'Selecciona un usuario válido para eliminar.';
    header('Location: ../admin/administrar_usuarios.php');
    exit();
}

if ($usuarioId === $_SESSION['usuario_id']) {
    $_SESSION['error'] = 'No puedes eliminar tu propio usuario.';
    header('Location: ../admin/administrar_usuarios.php');
    exit();
}

try {
    $stmt = $pdo->prepare('SELECT 1 FROM usuario WHERE usuario_id = :usuario_id');
    $stmt->execute([':usuario_id' => $usuarioId]);
    $titulo = $stmt->fetch();

    if (!$titulo) {
        $_SESSION['error'] = 'No se encontró el usuario seleccionado.';
        header('Location: ../admin/administrar_usuarios.php');
        exit();
    }

    $stmt = $pdo->prepare('DELETE FROM usuario WHERE usuario_id = :usuario_id');
    $stmt->execute([':usuario_id' => $usuarioId]);
} catch (PDOException $e) {
    error_log('Error al eliminar un usuario: ' . $e->getMessage());
    $_SESSION['error'] = 'No se pudo eliminar el usuario. Revisa los logs.';
    header('Location: ../admin/administrar_usuarios.php');
    exit();
}

$_SESSION['exito'] = 'Usuario eliminado correctamente.';
header('Location: ../admin/administrar_usuarios.php');
exit();
