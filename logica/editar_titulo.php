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
$campos = [
    'nombre_titulo' => trim($_POST['nombre_titulo'] ?? ''),
    'sinopsis' => trim($_POST['sinopsis'] ?? ''),
    'productora' => trim($_POST['productora'] ?? ''),
    'distribuidora' => trim($_POST['distribuidora'] ?? ''),
    'fecha_lanzamiento' => trim($_POST['fecha_lanzamiento'] ?? ''),
    'duracion' => trim($_POST['duracion'] ?? ''),
    'pais' => trim($_POST['pais'] ?? ''),
    'idioma' => trim($_POST['idioma'] ?? ''),
];

if (!$tituloId || in_array('', $campos, true)) {
    $_SESSION['error'] = 'Selecciona un título y completa todos los campos.';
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

    $imagen = basename($titulo['imagen']);
    $extensionActual = strtolower(pathinfo($imagen, PATHINFO_EXTENSION));
    if ($extensionActual === 'jpeg') {
        $extensionActual = 'jpg';
    }

    $imagenesSubidas = [];
    foreach (['poster', 'banner'] as $tipo) {
        if (!isset($_FILES[$tipo]) || $_FILES[$tipo]['error'] === UPLOAD_ERR_NO_FILE) {
            continue;
        }

        if ($_FILES[$tipo]['error'] !== UPLOAD_ERR_OK) {
            throw new RuntimeException('No se pudo subir la imagen de ' . $tipo . '.');
        }

        $infoImagen = getimagesize($_FILES[$tipo]['tmp_name']);
        if ($infoImagen === false) {
            throw new RuntimeException('El archivo de ' . $tipo . ' no es una imagen válida.');
        }

        $extensionSubida = strtolower(image_type_to_extension($infoImagen[2], false));
        if ($extensionSubida === 'jpeg') {
            $extensionSubida = 'jpg';
        }
        if (!in_array($extensionSubida, ['jpg', 'png', 'gif', 'webp'], true) || $extensionSubida !== $extensionActual) {
            throw new RuntimeException('Las imágenes nuevas deben usar el mismo formato que las imágenes actuales (' . $extensionActual . ').');
        }

        $imagenesSubidas[] = $tipo;
    }

    foreach ($imagenesSubidas as $tipo) {
        $directorio = __DIR__ . '/../assets/img/titulos/' . $tipo;
        $destino = $directorio . '/' . $imagen;
        if (!is_dir($directorio) || !move_uploaded_file($_FILES[$tipo]['tmp_name'], $destino)) {
            throw new RuntimeException('No se pudo guardar la imagen de ' . $tipo . '.');
        }
    }

    $stmt = $pdo->prepare(
        'UPDATE titulo
         SET nombre_titulo = :nombre_titulo,
             sinopsis = :sinopsis,
             productora = :productora,
             distribuidora = :distribuidora,
             fecha_lanzamiento = :fecha_lanzamiento,
             duracion = :duracion,
             pais = :pais,
             idioma = :idioma
         WHERE titulo_id = :titulo_id'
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
        ':titulo_id' => $tituloId,
    ]);
} catch (PDOException $e) {
    error_log('Error al editar un título: ' . $e->getMessage());
    $_SESSION['error'] = 'No se pudo guardar el título. Revisa los logs.';
    header('Location: ../admin/editar_titulo.php');
    exit();
} catch (RuntimeException $e) {
    $_SESSION['error'] = $e->getMessage();
    header('Location: ../admin/editar_titulo.php');
    exit();
}

$_SESSION['exito'] = 'Título actualizado correctamente.';
header('Location: ../admin/editar_titulo.php');
exit();
