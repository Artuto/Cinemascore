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
    error_log('CSRF Inválido. Recibido: ' . $csrf_token . ' Esperado: ' . $_SESSION['_csrf_token']);
    header('Location: ../admin/editar_titulo.php');
    exit();
}

$tituloId = filter_input(INPUT_POST, 'titulo_id', FILTER_VALIDATE_INT);
$campos = [];
foreach (['nombre_titulo', 'sinopsis', 'productora', 'distribuidora', 'fecha_lanzamiento', 'duracion', 'pais', 'idioma'] as $campo) {
    $valor = $_POST[$campo] ?? '';
    if (!is_string($valor)) {
        $_SESSION['error'] = 'Revisa los datos del formulario.';
        header('Location: ../admin/editar_titulo.php');
        exit();
    }
    $campos[$campo] = trim($valor);
}

$generosEnviados = $_POST['genero_ids'] ?? [];
if (!$tituloId || in_array('', $campos, true)) {
    $_SESSION['error'] = 'Selecciona un título y completa todos los campos.';
    header('Location: ../admin/editar_titulo.php');
    exit();
}

if (!is_array($generosEnviados) || count($generosEnviados) === 0) {
    $_SESSION['error'] = 'Selecciona al menos un género para el título.';
    header('Location: ../admin/editar_titulo.php');
    exit();
}

$generoIds = [];
foreach ($generosEnviados as $generoEnviado) {
    if (!is_string($generoEnviado) && !is_int($generoEnviado)) {
        $_SESSION['error'] = 'La selección de géneros no es válida.';
        header('Location: ../admin/editar_titulo.php');
        exit();
    }
    $generoId = filter_var($generoEnviado, FILTER_VALIDATE_INT);
    if (!$generoId || $generoId < 1) {
        $_SESSION['error'] = 'La selección de géneros no es válida.';
        header('Location: ../admin/editar_titulo.php');
        exit();
    }
    $generoIds[$generoId] = $generoId;
}
$generoIds = array_values($generoIds);

$staffEnviado = $_POST['staff'] ?? [];
if (!is_array($staffEnviado)) {
    $_SESSION['error'] = 'Los datos del staff no son válidos.';
    header('Location: ../admin/editar_titulo.php');
    exit();
}

$miembrosStaff = [];
foreach ($staffEnviado as $miembro) {
    if (!is_array($miembro)) {
        $_SESSION['error'] = 'Los datos del staff no son válidos.';
        header('Location: ../admin/editar_titulo.php');
        exit();
    }

    $persona = $miembro['persona'] ?? '';
    $rol = $miembro['rol'] ?? '';
    if (!is_string($persona) || !is_string($rol)) {
        $_SESSION['error'] = 'Los datos del staff no son válidos.';
        header('Location: ../admin/editar_titulo.php');
        exit();
    }

    $persona = trim($persona);
    $rol = trim($rol);
    if ($persona === '' && $rol === '') {
        continue;
    }
    if ($persona === '' || $rol === '') {
        $_SESSION['error'] = 'Completa el nombre y el rol de cada miembro del staff.';
        header('Location: ../admin/editar_titulo.php');
        exit();
    }

    $miembrosStaff[] = ['persona' => $persona, 'rol' => $rol];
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

    $placeholders = implode(',', array_fill(0, count($generoIds), '?'));
    $stmt = $pdo->prepare("SELECT genero_id FROM Genero WHERE genero_id IN ($placeholders)");
    $stmt->execute($generoIds);
    if (count($stmt->fetchAll(PDO::FETCH_COLUMN)) !== count($generoIds)) {
        throw new RuntimeException('Uno o más géneros seleccionados ya no están disponibles.');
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

    $pdo->beginTransaction();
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

    $stmt = $pdo->prepare('DELETE FROM Titulo_Genero WHERE titulo_id = :titulo_id');
    $stmt->execute([':titulo_id' => $tituloId]);

    $stmtRelacion = $pdo->prepare('INSERT INTO Titulo_Genero (titulo_id, genero_id) VALUES (:titulo_id, :genero_id)');
    foreach ($generoIds as $generoId) {
        $stmtRelacion->execute([
            ':titulo_id' => $tituloId,
            ':genero_id' => $generoId,
        ]);
    }

    $stmt = $pdo->prepare('DELETE FROM Titulo_Staff WHERE titulo_id = :titulo_id');
    $stmt->execute([':titulo_id' => $tituloId]);

    $stmtStaff = $pdo->prepare('INSERT INTO Titulo_Staff (titulo_id, persona, rol) VALUES (:titulo_id, :persona, :rol)');
    foreach ($miembrosStaff as $miembro) {
        $stmtStaff->execute([
            ':titulo_id' => $tituloId,
            ':persona' => $miembro['persona'],
            ':rol' => $miembro['rol'],
        ]);
    }

    $pdo->commit();
} catch (PDOException $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    error_log('Error al editar un título: ' . $e->getMessage());
    $_SESSION['error'] = 'No se pudo guardar el título. Revisa los logs.';
    header('Location: ../admin/editar_titulo.php');
    exit();
} catch (RuntimeException $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    $_SESSION['error'] = $e->getMessage();
    header('Location: ../admin/editar_titulo.php');
    exit();
}

$_SESSION['exito'] = 'Título actualizado correctamente.';
header('Location: ../admin/editar_titulo.php');
exit();
