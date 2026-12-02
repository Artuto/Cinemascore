<?php
require 'funciones.php';
include 'database.php';

session_start();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit('Método no permitido.');
}

if (!isset($_SESSION['usuario_id'])) {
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
$usuarioId = filter_var($_SESSION['usuario_id'], FILTER_VALIDATE_INT);
if (!$reviewId || $reviewId < 1 || !$usuarioId || $usuarioId < 1) {
    $_SESSION['error'] = 'La reseña o la cuenta seleccionada no es válida.';
    header('Location: ' . $destino);
    exit();
}

try {
    $pdo->beginTransaction();

    $stmt = $pdo->prepare('SELECT review_id FROM Review WHERE review_id = :review_id FOR UPDATE');
    $stmt->execute([':review_id' => $reviewId]);
    if (!$stmt->fetchColumn()) {
        $pdo->rollBack();
        $_SESSION['error'] = 'No se encontró la reseña seleccionada.';
        header('Location: ' . $destino);
        exit();
    }

    $stmt = $pdo->prepare(
        'SELECT 1 FROM Review_Likes
         WHERE review_id = :review_id AND usuario_id = :usuario_id'
    );
    $stmt->execute([
        ':review_id' => $reviewId,
        ':usuario_id' => $usuarioId,
    ]);

    if ($stmt->fetchColumn()) {
        $stmt = $pdo->prepare(
            'DELETE FROM Review_Likes
             WHERE review_id = :review_id AND usuario_id = :usuario_id'
        );
    } else {
        $stmt = $pdo->prepare(
            'INSERT INTO Review_Likes (review_id, usuario_id)
             VALUES (:review_id, :usuario_id)'
        );
    }
    $stmt->execute([
        ':review_id' => $reviewId,
        ':usuario_id' => $usuarioId,
    ]);

    $pdo->commit();
} catch (PDOException $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    error_log('Error al actualizar el like de una reseña: ' . $e->getMessage());
    $_SESSION['error'] = 'No se pudo actualizar el like. Revisa los logs.';
}

header('Location: ' . $destino);
exit();
