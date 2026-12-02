<?php
require 'funciones.php';
include 'database.php';

session_start();

function extensionImagenValida($informacion) {
    if ($informacion === false || !isset($informacion[2])) {
        throw new RuntimeException('El archivo seleccionado no es una imagen válida.');
    }

    $extensiones = [
        IMAGETYPE_JPEG => 'jpg',
        IMAGETYPE_PNG => 'png',
        IMAGETYPE_GIF => 'gif',
    ];
    if (defined('IMAGETYPE_WEBP')) {
        $extensiones[IMAGETYPE_WEBP] = 'webp';
    }

    if (!isset($extensiones[$informacion[2]])) {
        throw new RuntimeException('La imagen debe ser JPG, PNG, GIF o WEBP.');
    }

    return $extensiones[$informacion[2]];
}

function descargarImagenTmdb($ruta) {
    if (!is_string($ruta) || !preg_match('#^/[A-Za-z0-9._-]+$#', $ruta)) {
        throw new RuntimeException('TMDB no proporcionó una ruta de imagen válida.');
    }
    if (!function_exists('curl_init')) {
        throw new RuntimeException('No se puede descargar imágenes de TMDB: falta habilitar cURL en PHP.');
    }

    $contenido = '';
    $curl = curl_init('https://image.tmdb.org/t/p/original' . $ruta);
    curl_setopt_array($curl, [
        CURLOPT_RETURNTRANSFER => false,
        CURLOPT_CONNECTTIMEOUT => 5,
        CURLOPT_TIMEOUT => 20,
        CURLOPT_PROTOCOLS => CURLPROTO_HTTPS,
        CURLOPT_WRITEFUNCTION => static function ($curl, $fragmento) use (&$contenido) {
            if (strlen($contenido) + strlen($fragmento) > 10 * 1024 * 1024) {
                return 0;
            }
            $contenido .= $fragmento;
            return strlen($fragmento);
        },
    ]);

    $resultado = curl_exec($curl);
    $estadoHttp = curl_getinfo($curl, CURLINFO_HTTP_CODE);
    $errorCurl = curl_error($curl);
    curl_close($curl);

    if ($resultado === false || $estadoHttp < 200 || $estadoHttp >= 300) {
        error_log('Error al descargar imagen de TMDB: ' . $errorCurl);
        throw new RuntimeException('No se pudo descargar una imagen desde TMDB. Selecciona el archivo manualmente.');
    }

    $extension = extensionImagenValida(@getimagesizefromstring($contenido));
    return ['contenido' => $contenido, 'extension' => $extension];
}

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

$staffEnviado = $_POST['staff'] ?? [];
if (!is_array($staffEnviado)) {
    $_SESSION['error'] = 'Los datos del staff no son válidos.';
    header('Location: ../admin/alta_titulo.php');
    exit();
}

$miembrosStaff = [];
foreach ($staffEnviado as $miembro) {
    if (!is_array($miembro)) {
        $_SESSION['error'] = 'Los datos del staff no son válidos.';
        header('Location: ../admin/alta_titulo.php');
        exit();
    }

    $persona = $miembro['persona'] ?? '';
    $rol = $miembro['rol'] ?? '';
    if (!is_string($persona) || !is_string($rol)) {
        $_SESSION['error'] = 'Los datos del staff no son válidos.';
        header('Location: ../admin/alta_titulo.php');
        exit();
    }

    $persona = trim($persona);
    $rol = trim($rol);
    if ($persona === '' && $rol === '') {
        continue;
    }
    if ($persona === '' || $rol === '') {
        $_SESSION['error'] = 'Completa el nombre y el rol de cada miembro del staff.';
        header('Location: ../admin/alta_titulo.php');
        exit();
    }

    $miembrosStaff[] = ['persona' => $persona, 'rol' => $rol];
}

$imagenes = [];
foreach (['poster' => 'tmdb_poster_path', 'banner' => 'tmdb_backdrop_path'] as $tipo => $campoTmdb) {
    $archivo = $_FILES[$tipo] ?? null;
    $errorArchivo = is_array($archivo) ? ($archivo['error'] ?? UPLOAD_ERR_NO_FILE) : UPLOAD_ERR_NO_FILE;
    if ($errorArchivo === UPLOAD_ERR_OK) {
        $rutaTemporal = $archivo['tmp_name'] ?? '';
        try {
            $extension = extensionImagenValida(@getimagesize($rutaTemporal));
        } catch (RuntimeException $e) {
            $_SESSION['error'] = $e->getMessage();
            header('Location: ../admin/alta_titulo.php');
            exit();
        }
        $imagenes[$tipo] = [
            'origen' => 'subida',
            'ruta_temporal' => $rutaTemporal,
            'extension' => $extension,
        ];
        continue;
    }

    if ($errorArchivo !== UPLOAD_ERR_NO_FILE) {
        $_SESSION['error'] = 'No se pudo subir la imagen de ' . $tipo . '.';
        header('Location: ../admin/alta_titulo.php');
        exit();
    }

    $rutaTmdb = $_POST[$campoTmdb] ?? '';
    if (!is_string($rutaTmdb) || $rutaTmdb === '') {
        $_SESSION['error'] = 'Selecciona o importa el póster y el banner.';
        header('Location: ../admin/alta_titulo.php');
        exit();
    }
    try {
        $imagenes[$tipo] = ['origen' => 'tmdb'] + descargarImagenTmdb($rutaTmdb);
    } catch (RuntimeException $e) {
        $_SESSION['error'] = $e->getMessage();
        header('Location: ../admin/alta_titulo.php');
        exit();
    }
}

if ($imagenes['poster']['extension'] !== $imagenes['banner']['extension']) {
    $_SESSION['error'] = 'El póster y el banner deben usar el mismo formato de imagen.';
    header('Location: ../admin/alta_titulo.php');
    exit();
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

    $stmtStaff = $pdo->prepare('INSERT INTO Titulo_Staff (titulo_id, persona, rol) VALUES (:titulo_id, :persona, :rol)');
    foreach ($miembrosStaff as $miembro) {
        $stmtStaff->execute([
            ':titulo_id' => $tituloId,
            ':persona' => $miembro['persona'],
            ':rol' => $miembro['rol'],
        ]);
    }

    foreach (['poster', 'banner'] as $tipo) {
        $directorio = __DIR__ . '/../assets/img/titulos/' . $tipo;
        $destino = $directorio . '/' . $tituloId . '.' . $imagenes[$tipo]['extension'];
        if (!is_dir($directorio)) {
            throw new RuntimeException('No existe el directorio para guardar la imagen de ' . $tipo . '.');
        }

        if ($imagenes[$tipo]['origen'] === 'subida') {
            $guardado = move_uploaded_file($imagenes[$tipo]['ruta_temporal'], $destino);
        } else {
            $guardado = file_put_contents($destino, $imagenes[$tipo]['contenido'], LOCK_EX) !== false;
        }
        if (!$guardado) {
            throw new RuntimeException('Error al guardar la imagen de ' . $tipo . '.');
        }
        $archivosMovidos[] = $destino;
    }

    $stmt = $pdo->prepare('UPDATE titulo SET imagen = :imagen WHERE titulo_id = :titulo_id');
    $stmt->execute([
        ':imagen' => basename($archivosMovidos[0]),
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
