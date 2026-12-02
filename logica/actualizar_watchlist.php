<?php
require 'funciones.php';
include 'database.php';

session_start();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit('Método no permitido.');
}

if (!isset($_SESSION['usuario_id'])) {
    http_response_code(401);
    exit();
}

if ($_SERVER['CONTENT_TYPE'] !== 'application/json') {
    http_response_code(400);
    exit();
}

$json = json_decode(file_get_contents('php://input'), true);

$csrf_token = $json['_csrf'] ?? '';
if (!is_string($csrf_token) || $csrf_token === '' || !validar_csrf_token_interno($csrf_token)) {
    http_response_code(400);
    exit('La sesión del formulario expiró. Inténtalo de nuevo.');
}

$tituloId = $json['titulo_id'] ?? '';
if (!$tituloId) {
    http_response_code(400);
    exit('No se proporcionó un ID de título válido.');
}

try {
    $stmt = $pdo->prepare('SELECT 1 FROM Watchlist WHERE titulo_id = :titulo_id AND usuario_id = :usuario_id');
    $stmt->execute([':titulo_id' => $tituloId,
        ':usuario_id' => $_SESSION['usuario_id']]);
    $status = $stmt->fetchColumn();

    if ($status) {
        $stmt = $pdo->prepare('DELETE FROM Watchlist WHERE titulo_id = :titulo_id AND usuario_id = :usuario_id');
        $stmt->execute([':titulo_id' => $tituloId,
            ':usuario_id' => $_SESSION['usuario_id']]);
        echo json_encode(['success' => true, 'in_watchlist' => false]);
    } else {
        $stmt = $pdo->prepare('INSERT INTO Watchlist (titulo_id, usuario_id) VALUES (:titulo_id, :usuario_id)');
        $stmt->execute([':titulo_id' => $tituloId,
            ':usuario_id' => $_SESSION['usuario_id']]);
        echo json_encode(['success' => true, 'in_watchlist' => true]);
    }
} catch (PDOException $e) {
    error_log('Error al actualizar la watchlist: ' . $e->getMessage());
    http_response_code(500);
    exit();
}
