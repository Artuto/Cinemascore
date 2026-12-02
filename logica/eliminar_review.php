<?php
require 'funciones.php';
include 'database.php';

session_start();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit('Método no permitido.');
}

if (!isset($_SESSION['usuario_id'], $_SESSION['rol'])) {
    header('Location: ../login.php');
    exit();
}

$origen = $_POST['origen'] ?? '';
$destino = '../index.php';
if ($origen === 'titulo') {
    $tituloContexto = filter_var($_POST['titulo_id'] ?? null, FILTER_VALIDATE_INT);
    if ($tituloContexto && $tituloContexto > 0) {
        $destino = '../titulo.php?id=' . $tituloContexto;
    }
} elseif ($origen === 'perfil') {
    $perfilUsuarioId = filter_var($_POST['perfil_usuario_id'] ?? null, FILTER_VALIDATE_INT);
    if ($perfilUsuarioId && $perfilUsuarioId > 0) {
        $destino = '../perfil.php?usuario_id=' . $perfilUsuarioId;
    }
}

$csrfToken = $_POST['_csrf'] ?? '';
if (!is_string($csrfToken) || $csrfToken === '' || !validar_csrf_token_interno($csrfToken)) {
    $_SESSION['error'] = 'La sesión del formulario expiró. Inténtalo de nuevo.';
    header('Location: ' . $destino);
    exit();
}

$reviewId = filter_var($_POST['review_id'] ?? null, FILTER_VALIDATE_INT);
if (!$reviewId || $reviewId < 1) {
    $_SESSION['error'] = 'La reseña seleccionada no es válida.';
    header('Location: ' . $destino);
    exit();
}

$usuarioSesionId = filter_var($_SESSION['usuario_id'], FILTER_VALIDATE_INT);
if (!$usuarioSesionId) {
    $_SESSION['error'] = 'No se pudo identificar tu cuenta.';
    header('Location: ../index.php');
    exit();
}

try {
    $pdo->beginTransaction();

    $stmt = $pdo->prepare(
        'SELECT usuario_id, titulo_id
         FROM Review
         WHERE review_id = :review_id
         FOR UPDATE'
    );
    $stmt->execute([':review_id' => $reviewId]);
    $review = $stmt->fetch();

    if (!$review) {
        $pdo->rollBack();
        $_SESSION['error'] = 'No se encontró la reseña seleccionada.';
        header('Location: ' . $destino);
        exit();
    }

    $esAdmin = $_SESSION['rol'] === 'ADMIN';
    $esAutor = (int) $review['usuario_id'] === $usuarioSesionId;
    if (!$esAdmin && !$esAutor) {
        $pdo->rollBack();
        $_SESSION['error'] = 'Solo el autor de la reseña o un administrador puede eliminarla.';
        header('Location: ' . $destino);
        exit();
    }

    $stmt = $pdo->prepare('DELETE FROM Review_Likes WHERE review_id = :review_id');
    $stmt->execute([':review_id' => $reviewId]);

    $stmt = $pdo->prepare('DELETE FROM Review WHERE review_id = :review_id');
    $stmt->execute([':review_id' => $reviewId]);

    $pdo->commit();
} catch (PDOException $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    error_log('Error al eliminar una reseña: ' . $e->getMessage());
    $_SESSION['error'] = 'No se pudo eliminar la reseña. Revisa los logs.';
    header('Location: ' . $destino);
    exit();
}

$_SESSION['exito'] = 'La reseña se eliminó correctamente.';
header('Location: ' . $destino);
exit();
