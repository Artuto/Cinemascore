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
if (!is_string($csrf_token) || $csrf_token === '' || !validar_csrf_token($csrf_token)) {
    $_SESSION['error'] = 'La sesión del formulario expiró. Inténtalo de nuevo.';
    header('Location: ../admin/administrar_generos.php');
    exit();
}

$generoId = filter_var($_POST['genero_id'] ?? null, FILTER_VALIDATE_INT);
if (!$generoId) {
    $_SESSION['error'] = 'Selecciona un género válido para eliminar.';
    header('Location: ../admin/administrar_generos.php');
    exit();
}

try {
    $pdo->beginTransaction();

    $stmt = $pdo->prepare('SELECT 1 FROM Genero WHERE genero_id = :genero_id');
    $stmt->execute([':genero_id' => $generoId]);
    if (!$stmt->fetch()) {
        $pdo->rollBack();
        $_SESSION['error'] = 'No se encontró el género seleccionado.';
        header('Location: ../admin/administrar_generos.php');
        exit();
    }

    $stmt = $pdo->prepare('DELETE FROM Titulo_Genero WHERE genero_id = :genero_id');
    $stmt->execute([':genero_id' => $generoId]);

    $stmt = $pdo->prepare('DELETE FROM Genero WHERE genero_id = :genero_id');
    $stmt->execute([':genero_id' => $generoId]);

    $pdo->commit();
} catch (PDOException $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    error_log('Error al eliminar un género: ' . $e->getMessage());
    $_SESSION['error'] = 'No se pudo eliminar el género. Revisa los logs.';
    header('Location: ../admin/administrar_generos.php');
    exit();
}

$_SESSION['exito'] = 'Género eliminado correctamente.';
header('Location: ../admin/administrar_generos.php');
exit();
