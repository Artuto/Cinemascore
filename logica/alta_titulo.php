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
    $_SESSION['error'] = 'Acceso inválido.';
    header('Location: ../admin/alta_titulo.php');
    exit();
}

$campos = [];
foreach (['nombre_titulo', 'sinopsis', 'productora', 'distribuidora', 'fecha_lanzamiento', 'duracion', 'pais', 'idioma'] as $campo) {
    $valor = $_POST[$campo] ?? '';
    if (!is_string($valor)) {
        $_SESSION['error'] = 'Revisa los datos del formulario.';
        header('Location: ../admin/alta_titulo.php');
        exit();
    }
    $campos[$campo] = trim($valor);
}

if (in_array('', $campos, true)) {
    $_SESSION['error'] = 'Todos los campos son obligatorios.';
    header('Location: ../admin/alta_titulo.php');
    exit();
}

$generosEnviados = $_POST['genero_ids'] ?? [];
if (!is_array($generosEnviados) || count($generosEnviados) === 0) {
    $_SESSION['error'] = 'Selecciona al menos un género para el título.';
    header('Location: ../admin/alta_titulo.php');
    exit();
}

$generoIds = [];
foreach ($generosEnviados as $generoEnviado) {
    if (!is_string($generoEnviado) && !is_int($generoEnviado)) {
        $_SESSION['error'] = 'La selección de géneros no es válida.';
        header('Location: ../admin/alta_titulo.php');
        exit();
    }
    $generoId = filter_var($generoEnviado, FILTER_VALIDATE_INT);
    if (!$generoId || $generoId < 1) {
        $_SESSION['error'] = 'La selección de géneros no es válida.';
        header('Location: ../admin/alta_titulo.php');
        exit();
    }
    $generoIds[$generoId] = $generoId;
}
$generoIds = array_values($generoIds);

foreach (['poster', 'banner'] as $tipo) {
    if (!isset($_FILES[$tipo]) || $_FILES[$tipo]['error'] !== UPLOAD_ERR_OK) {
        $_SESSION['error'] = 'Debes seleccionar el póster y el banner.';
        header('Location: ../admin/alta_titulo.php');
        exit();
    }
}

$archivosMovidos = [];
try {
    $pdo->beginTransaction();

    $placeholders = implode(',', array_fill(0, count($generoIds), '?'));
    $stmt = $pdo->prepare("SELECT genero_id FROM Genero WHERE genero_id IN ($placeholders)");
    $stmt->execute($generoIds);
    if (count($stmt->fetchAll(PDO::FETCH_COLUMN)) !== count($generoIds)) {
        throw new RuntimeException('Uno o más géneros seleccionados ya no están disponibles.');
    }

    $stmt = $pdo->prepare(
        'INSERT INTO titulo (nombre_titulo, sinopsis, productora, distribuidora, fecha_lanzamiento, duracion, pais, idioma)
         VALUES (:nombre_titulo, :sinopsis, :productora, :distribuidora, :fecha_lanzamiento, :duracion, :pais, :idioma)'
    );
    $stmt->execute([
        ':nombre_titulo' => $campos['nombre_titulo'],
        ':sinopsis' => $campos['sinopsis'],
        ':productora' => $campos['productora'],
        ':distribuidora' => $campos['distribuidora'],
        ':fecha_lanzamiento' => $campos['fecha_lanzamiento'],
        ':duracion' => $campos['duracion'],
        ':pais' => $campos['pais'],
        ':idioma' => $campos['idioma'],
    ]);

    $tituloId = $pdo->lastInsertId();
    $stmtRelacion = $pdo->prepare('INSERT INTO Titulo_Genero (titulo_id, genero_id) VALUES (:titulo_id, :genero_id)');
    foreach ($generoIds as $generoId) {
        $stmtRelacion->execute([
            ':titulo_id' => $tituloId,
            ':genero_id' => $generoId,
        ]);
    }

    $posterDestino = '../assets/img/titulos/poster/' . $tituloId . '.' . pathinfo($_FILES['poster']['name'], PATHINFO_EXTENSION);
    $bannerDestino = '../assets/img/titulos/banner/' . $tituloId . '.' . pathinfo($_FILES['banner']['name'], PATHINFO_EXTENSION);

    if (!move_uploaded_file($_FILES['poster']['tmp_name'], $posterDestino)) {
        throw new RuntimeException('Error al subir el póster.');
    }
    $archivosMovidos[] = $posterDestino;

    if (!move_uploaded_file($_FILES['banner']['tmp_name'], $bannerDestino)) {
        throw new RuntimeException('Error al subir el banner.');
    }
    $archivosMovidos[] = $bannerDestino;

    $stmt = $pdo->prepare('UPDATE titulo SET imagen = :imagen WHERE titulo_id = :titulo_id');
    $stmt->execute([
        ':imagen' => basename($posterDestino),
        ':titulo_id' => $tituloId,
    ]);

    $pdo->commit();
} catch (PDOException $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    foreach ($archivosMovidos as $ruta) {
        if (is_file($ruta) && !unlink($ruta)) {
            error_log('No se pudo limpiar un archivo de título: ' . $ruta);
        }
    }
    error_log('Error al dar de alta un título: ' . $e->getMessage());
    $_SESSION['error'] = 'Error al dar de alta el título. Revisa los logs.';
    header('Location: ../admin/alta_titulo.php');
    exit();
} catch (RuntimeException $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    foreach ($archivosMovidos as $ruta) {
        if (is_file($ruta) && !unlink($ruta)) {
            error_log('No se pudo limpiar un archivo de título: ' . $ruta);
        }
    }
    $_SESSION['error'] = $e->getMessage();
    header('Location: ../admin/alta_titulo.php');
    exit();
}

$_SESSION['exito'] = 'Título dado de alta correctamente.';
header('Location: ../admin/alta_titulo.php');
exit();
