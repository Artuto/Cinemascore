<?php
require __DIR__ . '/../logica/funciones.php';
session_start();
header('Content-Type: application/json; charset=utf-8');

function responderTmdb($estado, $datos) {
    http_response_code($estado);
    echo json_encode($datos, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);
    exit();
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    responderTmdb(405, ['error' => 'Método no permitido.']);
}

if (!isset($_SESSION['rol']) || $_SESSION['rol'] !== 'ADMIN') {
    responderTmdb(403, ['error' => 'No tienes permiso para importar películas.']);
}

$tokenCsrf = $_POST['_csrf_token_interno'] ?? '';
if (!validar_csrf_token_interno($tokenCsrf)) {
    responderTmdb(403, ['error' => 'La sesión expiró. Recarga la página e inténtalo de nuevo.']);
}

$tokenTmdb = getenv('TMDB_API_READ_TOKEN');
if (!is_string($tokenTmdb) || trim($tokenTmdb) === '') {
    responderTmdb(503, ['error' => 'La integración no está configurada. Define la variable de entorno TMDB_API_READ_TOKEN en el servidor.']);
}

if (!function_exists('curl_init')) {
    responderTmdb(503, ['error' => 'La integración requiere que la extensión cURL de PHP esté habilitada.']);
}

$accion = $_POST['accion'] ?? '';
$mediaType = $_POST['media_type'] ?? '';
if (!is_string($mediaType) || !in_array($mediaType, ['movie', 'tv'], true)) {
    responderTmdb(400, ['error' => 'Selecciona películas o series para buscar.']);
}

$url = '';
if ($accion === 'buscar') {
    $consulta = $_POST['consulta'] ?? '';
    if (!is_string($consulta) || trim($consulta) === '' || strlen($consulta) > 360) {
        responderTmdb(400, ['error' => 'Escribe un nombre de película válido.']);
    }

    $url = 'https://api.themoviedb.org/3/search/' . $mediaType . '?' . http_build_query([
        'query' => trim($consulta),
        'language' => 'es-MX',
        'include_adult' => 'false',
    ]);
} elseif ($accion === 'detalle') {
    $contenidoId = filter_var($_POST['contenido_id'] ?? null, FILTER_VALIDATE_INT);
    if (!$contenidoId || $contenidoId < 1) {
        responderTmdb(400, ['error' => 'Selecciona un título válido.']);
    }

    $url = 'https://api.themoviedb.org/3/' . $mediaType . '/' . $contenidoId . '?' . http_build_query([
        'language' => 'es-MX',
        'append_to_response' => $mediaType === 'tv' ? 'aggregate_credits' : 'credits',
    ]);
} else {
    responderTmdb(400, ['error' => 'Acción de importación no válida.']);
}

$curl = curl_init($url);
curl_setopt_array($curl, [
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_HTTPHEADER => [
        'Authorization: Bearer ' . trim($tokenTmdb),
        'Accept: application/json',
    ],
    CURLOPT_CONNECTTIMEOUT => 5,
    CURLOPT_TIMEOUT => 15,
    CURLOPT_PROTOCOLS => CURLPROTO_HTTPS,
]);

$respuesta = curl_exec($curl);
$errorCurl = curl_error($curl);
$estadoHttp = curl_getinfo($curl, CURLINFO_HTTP_CODE);
curl_close($curl);

if ($respuesta === false) {
    error_log('Error al consultar TMDB: ' . $errorCurl);
    responderTmdb(502, ['error' => 'No se pudo conectar con TMDB. Inténtalo de nuevo.']);
}

$datos = json_decode($respuesta, true);
if (!is_array($datos)) {
    error_log('TMDB devolvió una respuesta JSON no válida.');
    responderTmdb(502, ['error' => 'TMDB devolvió una respuesta no válida.']);
}

if ($estadoHttp < 200 || $estadoHttp >= 300) {
    error_log('TMDB respondió con el estado HTTP ' . $estadoHttp . '.');
    responderTmdb(502, ['error' => 'TMDB no pudo completar la solicitud. Verifica la configuración de la API.']);
}

if ($accion === 'buscar') {
    $resultados = [];
    foreach (($datos['results'] ?? []) as $resultado) {
        $nombre = $mediaType === 'tv' ? ($resultado['name'] ?? null) : ($resultado['title'] ?? null);
        if (!isset($resultado['id']) || !is_string($nombre)) {
            continue;
        }
        $resultados[] = [
            'id' => (int) $resultado['id'],
            'title' => $nombre,
            'release_date' => (string) ($mediaType === 'tv'
                ? ($resultado['first_air_date'] ?? '')
                : ($resultado['release_date'] ?? '')),
            'overview' => (string) ($resultado['overview'] ?? ''),
            'poster_path' => $resultado['poster_path'] ?? null,
        ];
    }
    responderTmdb(200, ['results' => $resultados]);
}

$staff = [];
$creditos = $mediaType === 'tv'
    ? ($datos['aggregate_credits'] ?? [])
    : ($datos['credits'] ?? []);
foreach (array_slice($creditos['cast'] ?? [], 0, 20) as $miembro) {
    if (!empty($miembro['name'])) {
        $staff[] = ['persona' => (string) $miembro['name'], 'rol' => 'Actor'];
    }
}

$rolesTecnicos = [
    'Director',
    'Producer',
    'Executive Producer',
    'Writer',
    'Screenplay',
    'Director of Photography',
    'Editor',
    'Original Music Composer',
];
foreach ($creditos['crew'] ?? [] as $miembro) {
    if (empty($miembro['name'])) {
        continue;
    }

    $trabajos = $mediaType === 'tv'
        ? array_column($miembro['jobs'] ?? [], 'job')
        : [$miembro['job'] ?? ''];
    foreach ($trabajos as $trabajo) {
        if (in_array($trabajo, $rolesTecnicos, true)) {
            $staff[] = [
                'persona' => (string) $miembro['name'],
                'rol' => (string) $trabajo,
            ];
        }
    }
}

$fecha = $mediaType === 'tv'
    ? ($datos['first_air_date'] ?? '')
    : ($datos['release_date'] ?? '');
$nombre = $mediaType === 'tv'
    ? ($datos['name'] ?? '')
    : ($datos['title'] ?? '');
$duracion = $mediaType === 'tv'
    ? ($datos['episode_run_time'][0] ?? null)
    : ($datos['runtime'] ?? null);
$paises = $mediaType === 'tv'
    ? ($datos['origin_country'] ?? [])
    : array_map(
        static function ($pais) {
            return $pais['name'] ?? null;
        },
        $datos['production_countries'] ?? []
    );

responderTmdb(200, [
    'title' => (string) $nombre,
    'overview' => (string) ($datos['overview'] ?? ''),
    'release_date' => (string) $fecha,
    'runtime' => $duracion,
    'production_companies' => array_values(array_filter(array_map(
        static function ($empresa) {
            return isset($empresa['name']) ? (string) $empresa['name'] : null;
        },
        $datos['production_companies'] ?? []
    ))),
    'production_countries' => array_values(array_filter($paises)),
    'spoken_languages' => array_values(array_filter(array_map(
        static function ($idioma) {
            return isset($idioma['name']) ? (string) $idioma['name'] : null;
        },
        $datos['spoken_languages'] ?? []
    ))),
    'genres' => array_values(array_filter(array_map(
        static function ($genero) {
            return isset($genero['name']) ? (string) $genero['name'] : null;
        },
        $datos['genres'] ?? []
    ))),
    'poster_path' => $datos['poster_path'] ?? null,
    'backdrop_path' => $datos['backdrop_path'] ?? null,
    'staff' => $staff,
]);
