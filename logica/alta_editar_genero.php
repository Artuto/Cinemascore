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

$accion = $_POST['accion'] ?? '';
$nombreGenero = $_POST['nombre_genero'] ?? '';
if (!is_string($nombreGenero)) {
    $_SESSION['error'] = 'Escribe un nombre de género válido.';
    header('Location: ../admin/administrar_generos.php');
    exit();
}

$nombreGenero = trim($nombreGenero);
if ($nombreGenero === '') {
    $_SESSION['error'] = 'El nombre del género no puede estar vacío.';
    header('Location: ../admin/administrar_generos.php');
    exit();
}

try {
    if ($accion === 'crear') {
        $stmt = $pdo->prepare('INSERT INTO Genero (nombre_genero) VALUES (:nombre_genero)');
        $stmt->execute([':nombre_genero' => $nombreGenero]);
        $_SESSION['exito'] = 'Género agregado correctamente.';
    } elseif ($accion === 'editar') {
        $generoId = filter_var($_POST['genero_id'] ?? null, FILTER_VALIDATE_INT);
        if (!$generoId) {
            $_SESSION['error'] = 'Selecciona un género válido para actualizar.';
            header('Location: ../admin/administrar_generos.php');
            exit();
        }

        $stmt = $pdo->prepare('UPDATE Genero SET nombre_genero = :nombre_genero WHERE genero_id = :genero_id');
        $stmt->execute([
            ':nombre_genero' => $nombreGenero,
            ':genero_id' => $generoId,
        ]);

        if ($stmt->rowCount() === 0) {
            $stmt = $pdo->prepare('SELECT 1 FROM Genero WHERE genero_id = :genero_id');
            $stmt->execute([':genero_id' => $generoId]);
            if (!$stmt->fetch()) {
                $_SESSION['error'] = 'No se encontró el género seleccionado.';
                header('Location: ../admin/administrar_generos.php');
                exit();
            }
        }

        $_SESSION['exito'] = 'Género actualizado correctamente.';
    } else {
        $_SESSION['error'] = 'Acción de género no válida.';
        header('Location: ../admin/administrar_generos.php');
        exit();
    }
} catch (PDOException $e) {
    if ($e->getCode() === '23000') {
        $_SESSION['error'] = 'Ya existe un género con ese nombre.';
    } else {
        error_log('Error al guardar un género: ' . $e->getMessage());
        $_SESSION['error'] = 'No se pudo guardar el género. Revisa los logs.';
    }
    header('Location: ../admin/administrar_generos.php');
    exit();
}

header('Location: ../admin/administrar_generos.php');
exit();
