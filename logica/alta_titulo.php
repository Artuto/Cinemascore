<?php
require 'funciones.php';
include 'database.php';

session_start();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    die('Acceso inválido.');
}

if ($_SESSION['rol'] !== 'ADMIN') {
    header('Location: ../index.php');
    exit();
}

$datos = $_POST;
$csrf_token = $datos['_csrf'] ?? '';
$nombre_titulo = $datos['nombre_titulo'] ?? '';
$sinopsis = $datos['sinopsis'] ?? '';
$productora = $datos['productora'] ?? '';
$distribuidora = $datos['distribuidora'] ?? '';
$fecha_lanzamiento = $datos['fecha_lanzamiento'] ?? '';
$duracion = $datos['duracion'] ?? '';
$pais = $datos['pais'] ?? '';
$idioma = $datos['idioma'] ?? '';

if (empty($csrf_token) || !validar_csrf_token($csrf_token)) {
    $_SESSION['error'] = 'Acceso inválido.';
    error_log('CSRF Inválido. Recibido: ' . $csrf_token . ' Esperado: ' . $_SESSION['_csrf_token']);
    header('Location: ../admin/alta_titulo.php');
    exit();
}

if (empty($nombre_titulo) || empty($sinopsis) || empty($productora) || empty($distribuidora) || 
        empty($fecha_lanzamiento) || empty($duracion) || empty($pais) || empty($idioma) ||
        !isset($_FILES['poster']) || !isset($_FILES['banner'])) {
    $_SESSION['error'] = 'Todos los campos son obligatorios.';
    header('Location: ../admin/alta_titulo.php');
    exit();
}

try {
    $stmt = $pdo->prepare("INSERT INTO titulo (nombre_titulo, sinopsis, productora, distribuidora, fecha_lanzamiento, duracion, pais, idioma)
        VALUES (:nombre_titulo, :sinopsis, :productora, :distribuidora, :fecha_lanzamiento, :duracion, :pais, :idioma)");
    $stmt->execute([
        ':nombre_titulo' => trim($nombre_titulo),
        ':sinopsis' => trim($sinopsis),
        ':productora' => trim($productora),
        ':distribuidora' => trim($distribuidora),
        ':fecha_lanzamiento' => $fecha_lanzamiento,
        ':duracion' => $duracion,
        ':pais' => trim($pais),
        ':idioma' => trim($idioma)
    ]);

    $tituloId = $pdo->lastInsertId();

    $posterNombre = $_FILES['poster']['tmp_name'];
    $bannerNombre = $_FILES['banner']['tmp_name'];
    $posterDestino = '../assets/img/titulos/poster/' . $tituloId . '.' . pathinfo($_FILES['poster']['name'], PATHINFO_EXTENSION);
    $bannerDestino = '../assets/img/titulos/banner/' . $tituloId . '.' . pathinfo($_FILES['banner']['name'], PATHINFO_EXTENSION);

    if (!move_uploaded_file($posterNombre, $posterDestino)) {
        throw new Exception('Error al subir el poster.');
    }

    if (!move_uploaded_file($bannerNombre, $bannerDestino)) {
        throw new Exception('Error al subir el banner.');
    }

    $stmt = $pdo->prepare("UPDATE titulo SET imagen = :imagen WHERE titulo_id = :titulo_id");
    $stmt->execute([
        ':imagen' => basename($posterDestino),
        ':titulo_id' => $tituloId
    ]);
} catch (PDOException $e) {
    error_log('Error al dar de alta un titulo: ' . $e->getMessage());
    $_SESSION['error'] = 'Error al dar de alta el titulo. Revisa los logs.';
    header('Location: ../admin/alta_titulo.php');
    exit();
}

$_SESSION['exito'] = 'Titulo dado de alta correctamente.';
header('Location: ../admin/alta_titulo.php');
exit();
?>