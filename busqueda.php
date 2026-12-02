<?php
include 'logica/database.php';
session_start();

$stmt = $pdo->query('SELECT genero_id, nombre_genero FROM Genero ORDER BY nombre_genero');
$generos = $stmt->fetchAll();
$generosParaFiltro = [];
$generosFiltrablesPorId = [];
$generosPorTipo = [];
foreach ($generos as $genero) {
    $generoIdActual = (int) $genero['genero_id'];
    $nombreNormalizado = strtolower(trim($genero['nombre_genero']));
    $nombreNormalizado = strtr($nombreNormalizado, [
        'á' => 'a',
        'é' => 'e',
        'í' => 'i',
        'ó' => 'o',
        'ú' => 'u',
        'Á' => 'a',
        'É' => 'e',
        'Í' => 'i',
        'Ó' => 'o',
        'Ú' => 'u',
    ]);
    $esGeneroTipo = false;
    if ($nombreNormalizado === 'pelicula') {
        $esGeneroTipo = true;
        if (!isset($generosPorTipo['movie'])) {
            $generosPorTipo['movie'] = $generoIdActual;
        }
    } elseif ($nombreNormalizado === 'serie de tv') {
        $esGeneroTipo = true;
        if (!isset($generosPorTipo['tv'])) {
            $generosPorTipo['tv'] = $generoIdActual;
        }
    }

    if (!$esGeneroTipo) {
        $generosParaFiltro[] = $genero;
        $generosFiltrablesPorId[$generoIdActual] = $genero;
    }
}

$consulta = $_GET['q'] ?? '';
$generoEnviado = $_GET['genero_id'] ?? '';
$tipoEnviado = $_GET['tipo'] ?? '';
$generoId = null;
$tipo = null;
$error = '';
$titulos = [];

if (!is_string($consulta)) {
    $consulta = '';
    $error = 'La búsqueda no es válida.';
} else {
    $consulta = trim($consulta);
    if (strlen($consulta) > 120) {
        $consulta = '';
        $error = 'La búsqueda no puede superar los 120 caracteres.';
    }
}

if ($error === '') {
    if (!is_string($generoEnviado)) {
        $error = 'El género seleccionado no es válido.';
    } elseif ($generoEnviado !== '') {
        $generoIdValidado = filter_var($generoEnviado, FILTER_VALIDATE_INT);
        if (
            $generoIdValidado === false ||
            $generoIdValidado < 1 ||
            !isset($generosFiltrablesPorId[$generoIdValidado])
        ) {
            $error = 'El género seleccionado ya no está disponible.';
        } else {
            $generoId = $generoIdValidado;
        }
    }
}

if ($error === '') {
    if (!is_string($tipoEnviado)) {
        $error = 'El tipo de título seleccionado no es válido.';
    } elseif ($tipoEnviado !== '') {
        if (!in_array($tipoEnviado, ['movie', 'tv'], true)) {
            $error = 'El tipo de título seleccionado no es válido.';
        } elseif (!isset($generosPorTipo[$tipoEnviado])) {
            $nombreTipo = $tipoEnviado === 'tv' ? 'Serie de TV' : 'Película';
            $error = 'No se encontró el género «' . $nombreTipo . '», necesario para clasificar este tipo de título.';
        } else {
            $tipo = $tipoEnviado;
        }
    }
}

if ($error === '' && ($consulta !== '' || $generoId !== null || $tipo !== null)) {
    $consultaEscapada = str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $consulta);
    $sql = "SELECT titulo_id, nombre_titulo, fecha_lanzamiento, duracion, imagen
            FROM titulo
            WHERE nombre_titulo LIKE :consulta ESCAPE '!'";
    $parametros = [':consulta' => '%' . $consultaEscapada . '%'];

    if ($generoId !== null) {
        $sql .= ' AND EXISTS (
            SELECT 1
            FROM Titulo_Genero
            WHERE Titulo_Genero.titulo_id = titulo.titulo_id
              AND Titulo_Genero.genero_id = :genero_id
        )';
        $parametros[':genero_id'] = $generoId;
    }

    if ($tipo !== null) {
        $sql .= ' AND EXISTS (
            SELECT 1
            FROM Titulo_Genero
            WHERE Titulo_Genero.titulo_id = titulo.titulo_id
              AND Titulo_Genero.genero_id = :tipo_genero_id
        )';
        $parametros[':tipo_genero_id'] = $generosPorTipo[$tipo];
    }

    $sql .= ' ORDER BY nombre_titulo LIMIT 50';
    $stmt = $pdo->prepare($sql);
    $stmt->execute($parametros);
    $titulos = $stmt->fetchAll();
}
?>

<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Buscar títulos | CinemaScore</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        body {
            font-family: 'Inter', sans-serif;
            background-color: #111827;
            color: #f3f4f6;
        }

        .poster-aspect {
            aspect-ratio: 2 / 3;
        }
    </style>
</head>

<body class="min-h-screen flex flex-col">
    <?php include 'partes/navegacion.php' ?>
    <main class="mx-auto w-full max-w-7xl flex-grow px-4 py-8 sm:px-6 lg:px-8">
        <header class="mb-8">
            <h1 class="text-3xl font-bold text-white">Resultados de búsqueda</h1>
            <?php if ($consulta !== ''): ?>
                <p class="mt-2 text-gray-400">Títulos que coinciden con «<?= htmlspecialchars($consulta, ENT_QUOTES, 'UTF-8') ?>».</p>
            <?php elseif ($generoId !== null || $tipo !== null): ?>
                <p class="mt-2 text-gray-400">Títulos según los filtros seleccionados.</p>
            <?php endif; ?>
        </header>

        <form action="busqueda.php" method="GET" class="mb-8 grid grid-cols-1 items-end gap-4 rounded-xl border border-gray-700 bg-gray-800 p-4 sm:grid-cols-2 lg:grid-cols-[minmax(0,1.3fr)_minmax(0,1fr)_minmax(0,1fr)_auto]">
            <div>
                <label for="busqueda-titulo" class="mb-1.5 block text-sm font-medium text-gray-300">Título</label>
                <input id="busqueda-titulo" name="q" type="search" maxlength="120" value="<?= htmlspecialchars($consulta, ENT_QUOTES, 'UTF-8') ?>" placeholder="Nombre (opcional)" class="block w-full rounded-lg border border-gray-600 bg-gray-900 px-4 py-2.5 text-white placeholder-gray-500 focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-500/40">
            </div>
            <div>
                <label for="filtro-genero" class="mb-1.5 block text-sm font-medium text-gray-300">Género</label>
                <select id="filtro-genero" name="genero_id" class="block w-full rounded-lg border border-gray-600 bg-gray-900 px-4 py-2.5 text-white focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-500/40">
                    <option value="">Todos los géneros</option>
                    <?php foreach ($generosParaFiltro as $genero): ?>
                        <option value="<?= (int) $genero['genero_id'] ?>" <?= $generoId === (int) $genero['genero_id'] ? 'selected' : '' ?>>
                            <?= htmlspecialchars($genero['nombre_genero'], ENT_QUOTES, 'UTF-8') ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div>
                <label for="filtro-tipo" class="mb-1.5 block text-sm font-medium text-gray-300">Tipo de título</label>
                <select id="filtro-tipo" name="tipo" class="block w-full rounded-lg border border-gray-600 bg-gray-900 px-4 py-2.5 text-white focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-500/40">
                    <option value="" <?= $tipo === null ? 'selected' : '' ?>>Películas y series</option>
                    <option value="movie" <?= $tipo === 'movie' ? 'selected' : '' ?>>Película</option>
                    <option value="tv" <?= $tipo === 'tv' ? 'selected' : '' ?>>Serie de TV</option>
                </select>
            </div>
            <button type="submit" class="inline-flex items-center justify-center gap-2 rounded-lg bg-blue-600 px-4 py-2.5 font-semibold text-white transition hover:bg-blue-500">
                <i class="fa-solid fa-filter"></i>
                Filtrar
            </button>
        </form>

        <?php if ($error !== ''): ?>
            <p role="alert" class="rounded-lg border border-red-500/30 bg-red-500/10 px-4 py-3 text-sm text-red-300"><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></p>
        <?php elseif ($consulta === '' && $generoId === null && $tipo === null): ?>
            <p class="rounded-lg border border-gray-700 bg-gray-800 px-4 py-3 text-sm text-gray-300">Escribe el nombre de una película o serie para buscar.</p>
        <?php elseif (empty($titulos)): ?>
            <p class="rounded-lg border border-gray-700 bg-gray-800 px-4 py-3 text-sm text-gray-300">No se encontraron títulos con esos filtros.</p>
        <?php else: ?>
            <p class="mb-5 text-sm text-gray-400"><?= count($titulos) ?> resultado(s), máximo 50.</p>
            <div class="grid grid-cols-2 gap-5 sm:grid-cols-3 md:grid-cols-4 lg:grid-cols-5">
                <?php foreach ($titulos as $titulo): ?>
                    <a href="titulo.php?id=<?= (int) $titulo['titulo_id'] ?>" class="group rounded-xl border border-gray-700 bg-gray-800 p-3 transition hover:border-blue-500 hover:bg-gray-700/70">
                        <img src="assets/img/titulos/poster/<?= rawurlencode(basename($titulo['imagen'])) ?>" alt="Póster de <?= htmlspecialchars($titulo['nombre_titulo'], ENT_QUOTES, 'UTF-8') ?>" class="poster-aspect mb-3 w-full rounded-lg object-cover">
                        <h2 class="font-semibold text-white group-hover:text-blue-300"><?= htmlspecialchars($titulo['nombre_titulo'], ENT_QUOTES, 'UTF-8') ?></h2>
                        <p class="mt-1 text-sm text-gray-400">
                            <?= htmlspecialchars((string) $titulo['fecha_lanzamiento'], ENT_QUOTES, 'UTF-8') ?>
                            · <?= htmlspecialchars((string) $titulo['duracion'], ENT_QUOTES, 'UTF-8') ?> min
                        </p>
                    </a>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </main>
    <footer class="border-t border-gray-800 bg-gray-900 py-8 text-center text-sm text-gray-500">
        <p>&copy; 2026 CinemaScore - Proyecto Fundamentos de Desarrollo Web.</p>
    </footer>
</body>

</html>
