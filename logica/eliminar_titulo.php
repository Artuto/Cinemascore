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
    header('Location: ../admin/editar_titulo.php');
    exit();
}

$tituloId = filter_input(INPUT_POST, 'titulo_id', FILTER_VALIDATE_INT);
if (!$tituloId) {
    $_SESSION['error'] = 'Selecciona un título válido para eliminar.';
    header('Location: ../admin/editar_titulo.php');
    exit();
}

try {
    $stmt = $pdo->prepare('SELECT imagen FROM titulo WHERE titulo_id = :titulo_id');
    $stmt->execute([':titulo_id' => $tituloId]);
    $titulo = $stmt->fetch();

    if (!$titulo) {
        $_SESSION['error'] = 'No se encontró el título seleccionado.';
        header('Location: ../admin/editar_titulo.php');
        exit();
    }

    $stmt = $pdo->prepare('DELETE FROM titulo WHERE titulo_id = :titulo_id');
    $stmt->execute([':titulo_id' => $tituloId]);
} catch (PDOException $e) {
    error_log('Error al eliminar un título: ' . $e->getMessage());
    $_SESSION['error'] = 'No se pudo eliminar el título. Puede tener información relacionada.';
    header('Location: ../admin/editar_titulo.php');
    exit();
}

$imagen = basename($titulo['imagen']);
foreach (['poster', 'banner'] as $tipo) {
    $rutaImagen = __DIR__ . '/../assets/img/titulos/' . $tipo . '/' . $imagen;
    if (is_file($rutaImagen) && !unlink($rutaImagen)) {
        error_log('No se pudo eliminar la imagen del título: ' . $rutaImagen);
    }
}

$_SESSION['exito'] = 'Título eliminado correctamente.';
header('Location: ../admin/editar_titulo.php');
exit();
