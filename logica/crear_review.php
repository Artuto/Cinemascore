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

$usuarioId = filter_var($_SESSION['usuario_id'], FILTER_VALIDATE_INT);
$tituloId = filter_var($_POST['titulo_id'] ?? null, FILTER_VALIDATE_INT);
if (!$usuarioId || !$tituloId || $tituloId < 1) {
    $_SESSION['error'] = 'No se pudo identificar tu cuenta o el título.';
    header('Location: ../index.php');
    exit();
}

$urlFormulario = '../escribir_review.php?titulo_id=' . $tituloId;
$csrfToken = $_POST['_csrf'] ?? '';
if (!is_string($csrfToken) || $csrfToken === '' || !validar_csrf_token($csrfToken)) {
    $_SESSION['error'] = 'La sesión del formulario expiró. Inténtalo de nuevo.';
    header('Location: ' . $urlFormulario);
    exit();
}

$calificacionEnviada = $_POST['calificacion'] ?? null;
$calificacion = filter_var($calificacionEnviada, FILTER_VALIDATE_INT);
if ($calificacion === false || $calificacion < 0 || $calificacion > 5) {
    $_SESSION['error'] = 'Selecciona una calificación entre 0 y 5.';
    header('Location: ' . $urlFormulario);
    exit();
}

$textoReview = $_POST['texto_review'] ?? '';
if (!is_string($textoReview)) {
    $_SESSION['error'] = 'El texto de la reseña no es válido.';
    header('Location: ' . $urlFormulario);
    exit();
}
$textoReview = trim($textoReview);
if ($textoReview === '' || strlen($textoReview) > 20000) {
    $_SESSION['error'] = 'Escribe una reseña válida de hasta 5000 caracteres.';
    header('Location: ' . $urlFormulario);
    exit();
}

$meGustaEnviado = $_POST['me_gusta'] ?? null;
if (!is_string($meGustaEnviado) || !in_array($meGustaEnviado, ['0', '1'], true)) {
    $_SESSION['error'] = 'La selección de “Me gusta” no es válida.';
    header('Location: ' . $urlFormulario);
    exit();
}

try {
    $stmt = $pdo->prepare('SELECT 1 FROM titulo WHERE titulo_id = :titulo_id');
    $stmt->execute([':titulo_id' => $tituloId]);
    if (!$stmt->fetchColumn()) {
        $_SESSION['error'] = 'No se encontró el título seleccionado.';
        header('Location: ../index.php');
        exit();
    }

    $pdo->beginTransaction();
    $stmt = $pdo->prepare(
        'SELECT review_id
         FROM Review
         WHERE usuario_id = :usuario_id AND titulo_id = :titulo_id
         ORDER BY review_id DESC
         LIMIT 1
         FOR UPDATE'
    );
    $stmt->execute([
        ':usuario_id' => $usuarioId,
        ':titulo_id' => $tituloId,
    ]);
    $reviewIdExistente = $stmt->fetchColumn();
    $resenaActualizada = $reviewIdExistente !== false;

    if ($resenaActualizada) {
        $stmt = $pdo->prepare(
            'UPDATE Review
             SET calificacion = :calificacion,
                 texto_review = :texto_review,
                 fecha_calificacion = CURRENT_TIMESTAMP,
                 me_gusta = :me_gusta
             WHERE review_id = :review_id'
        );
        $stmt->execute([
            ':calificacion' => $calificacion,
            ':texto_review' => $textoReview,
            ':me_gusta' => (int) $meGustaEnviado,
            ':review_id' => $reviewIdExistente,
        ]);
    } else {
        $stmt = $pdo->prepare(
            'INSERT INTO Review
                (usuario_id, titulo_id, calificacion, texto_review, fecha_calificacion, me_gusta)
             VALUES
                (:usuario_id, :titulo_id, :calificacion, :texto_review, CURRENT_TIMESTAMP, :me_gusta)'
        );
        $stmt->execute([
            ':usuario_id' => $usuarioId,
            ':titulo_id' => $tituloId,
            ':calificacion' => $calificacion,
            ':texto_review' => $textoReview,
            ':me_gusta' => (int) $meGustaEnviado,
        ]);
    }

    $stmt = $pdo->prepare(
        'DELETE FROM Watchlist
         WHERE usuario_id = :usuario_id AND titulo_id = :titulo_id'
    );
    $stmt->execute([
        ':usuario_id' => $usuarioId,
        ':titulo_id' => $tituloId,
    ]);
    $tituloQuitadoDeWatchlist = $stmt->rowCount() > 0;
    $pdo->commit();
} catch (PDOException $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    error_log('Error al crear una reseña: ' . $e->getMessage());
    if ($e->getCode() === '23000') {
        $_SESSION['error'] = 'No se pudo guardar la reseña. Inténtalo de nuevo para actualizar la reseña existente.';
    } else {
        $_SESSION['error'] = 'No se pudo guardar la reseña. Revisa los logs.';
    }
    header('Location: ' . $urlFormulario);
    exit();
}

$mensaje = $resenaActualizada
    ? 'Tu reseña se actualizó correctamente.'
    : 'Tu reseña se publicó correctamente.';
$_SESSION['exito'] = $tituloQuitadoDeWatchlist
    ? $mensaje . ' El título se quitó de tu watchlist.'
    : $mensaje;
header('Location: ../titulo.php?id=' . $tituloId);
exit();
