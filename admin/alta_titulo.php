<?php
require '../logica/funciones.php';
include '../logica/database.php';

session_start();

if (!isset($_SESSION['rol']) || $_SESSION['rol'] !== 'ADMIN') {
    header('Location: ../index.php');
    exit();
}

$stmt = $pdo->query('SELECT genero_id, nombre_genero FROM Genero ORDER BY nombre_genero');
$generos = $stmt->fetchAll();
$csrf_token         = generar_csrf_token();
$csrf_token_interno = generar_csrf_token_interno();
?>

<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>CinemaScore | Administración</title>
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
    <?php include '../partes/navegacion.php' ?>
    <main class="flex-grow w-full max-w-5xl mx-auto px-4 py-10 sm:px-6 lg:px-8">
        <section class="overflow-hidden rounded-2xl border border-gray-700 bg-gray-800 shadow-2xl">
            <header class="border-b border-gray-700 px-6 py-6 sm:px-8">
                <div class="flex items-center gap-4">
                    <span class="flex h-12 w-12 shrink-0 items-center justify-center rounded-xl bg-blue-600/20 text-blue-400">
                        <i class="fa-solid fa-film text-xl"></i>
                    </span>
                    <div>
                        <h1 class="text-2xl font-bold text-white sm:text-3xl">Dar de Alta un Título</h1>
                    </div>
                </div>
            </header>

            <div class="p-6 sm:p-8">
                <?php if (isset($_SESSION['error'])): ?>
                    <p role="alert" class="mb-6 flex items-start gap-3 rounded-lg border border-red-500/30 bg-red-500/10 px-4 py-3 text-sm text-red-300">
                        <i class="fa-solid fa-circle-exclamation mt-0.5"></i>
                        <span><?= htmlspecialchars($_SESSION['error']) ?></span>
                    </p>
                    <?php unset($_SESSION['error']); ?>
                <?php endif; ?>

                <?php if (isset($_SESSION['exito'])): ?>
                    <p role="status" class="mb-6 flex items-start gap-3 rounded-lg border border-green-500/30 bg-green-500/10 px-4 py-3 text-sm text-green-300">
                        <i class="fa-solid fa-circle-check mt-0.5"></i>
                        <span><?= htmlspecialchars($_SESSION['exito']) ?></span>
                    </p>
                    <?php unset($_SESSION['exito']); ?>
                <?php endif; ?>

                <section class="mb-8 rounded-xl border border-blue-500/30 bg-blue-500/5 p-4 sm:p-5">
                    <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
                        <div>
                            <h2 class="font-semibold text-white">Importar desde TMDB</h2>
                            <p class="mt-1 text-sm text-gray-400">Busca una película o serie para completar sus datos, imágenes y staff.</p>
                        </div>
                        <button type="button" id="tmdb-abrir" class="inline-flex shrink-0 items-center justify-center gap-2 rounded-lg bg-blue-600 px-4 py-2.5 font-semibold text-white transition hover:bg-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-400">
                            <i class="fa-solid fa-cloud-arrow-down"></i>
                            Buscar título
                        </button>
                    </div>
                </section>

                <div id="tmdb-modal" hidden data-token-interno="<?= htmlspecialchars($csrf_token_interno, ENT_QUOTES, 'UTF-8') ?>" class="fixed inset-0 z-[60] overflow-y-auto bg-gray-950/80 px-4 py-8" role="dialog" aria-modal="true" aria-labelledby="tmdb-titulo">
                    <div class="mx-auto w-full max-w-2xl overflow-hidden rounded-2xl border border-gray-700 bg-gray-800 shadow-2xl">
                        <div class="flex items-start justify-between border-b border-gray-700 px-5 py-4 sm:px-6">
                            <div>
                                <h2 id="tmdb-titulo" class="text-xl font-bold text-white">Buscar en TMDB</h2>
                                <p class="mt-1 text-xs text-gray-400">Los datos se importan al formulario para que puedas revisarlos antes de guardar.</p>
                            </div>
                            <button type="button" id="tmdb-cerrar" class="rounded-lg px-3 py-2 text-gray-400 hover:bg-gray-700 hover:text-white" aria-label="Cerrar">
                                <i class="fa-solid fa-xmark"></i>
                            </button>
                        </div>
                        <div class="space-y-4 p-5 sm:p-6">
                            <form id="tmdb-busqueda" class="flex flex-col gap-3 sm:flex-row">
                                <select id="tmdb-tipo" class="rounded-lg border border-gray-600 bg-gray-900 px-3 py-3 text-white focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-500/40">
                                    <option value="movie">Películas</option>
                                    <option value="tv">Series</option>
                                </select>
                                <input id="tmdb-consulta" type="search" required maxlength="120" placeholder="Nombre de la película" class="min-w-0 flex-1 rounded-lg border border-gray-600 bg-gray-900 px-4 py-3 text-white placeholder-gray-500 focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-500/40">
                                <button type="submit" class="inline-flex items-center justify-center gap-2 rounded-lg bg-blue-600 px-5 py-3 font-semibold text-white transition hover:bg-blue-500">
                                    <i class="fa-solid fa-magnifying-glass"></i>
                                    Buscar
                                </button>
                            </form>
                            <p id="tmdb-mensaje" role="status" aria-live="polite" class="text-sm text-gray-400"></p>
                            <div id="tmdb-resultados" class="max-h-96 space-y-2 overflow-y-auto"></div>
                            <p class="border-t border-gray-700 pt-4 text-xs text-gray-500">
                                Datos proporcionados por
                                <a href="https://www.themoviedb.org/" target="_blank" rel="noopener noreferrer" class="text-blue-400 hover:underline">TMDB</a>.
                            </p>
                        </div>
                    </div>
                </div>

                <form action="../logica/alta_titulo.php" method="POST" enctype="multipart/form-data" class="space-y-8" data-validar-generos>
                    <input id="_csrf" name="_csrf" type="hidden" required value="<?= htmlspecialchars($csrf_token) ?>">

                    <div class="grid grid-cols-1 gap-5 md:grid-cols-2">
                        <div class="md:col-span-2">
                            <label for="nombre_titulo" class="mb-1.5 block text-sm font-medium text-gray-300">Nombre del título</label>
                            <input required type="text" id="nombre_titulo" name="nombre_titulo" class="block w-full rounded-lg border border-gray-600 bg-gray-900 px-4 py-2.5 text-white placeholder-gray-500 transition focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-500/40">
                        </div>

                        <div class="md:col-span-2">
                            <label for="sinopsis" class="mb-1.5 block text-sm font-medium text-gray-300">Sinopsis</label>
                            <textarea required id="sinopsis" name="sinopsis" rows="4" class="block w-full resize-y rounded-lg border border-gray-600 bg-gray-900 px-4 py-2.5 text-white placeholder-gray-500 transition focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-500/40"></textarea>
                        </div>

                        <div>
                            <label for="productora" class="mb-1.5 block text-sm font-medium text-gray-300">Productora</label>
                            <input required type="text" id="productora" name="productora" class="block w-full rounded-lg border border-gray-600 bg-gray-900 px-4 py-2.5 text-white placeholder-gray-500 transition focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-500/40">
                        </div>

                        <div>
                            <label for="distribuidora" class="mb-1.5 block text-sm font-medium text-gray-300">Distribuidora</label>
                            <input required type="text" id="distribuidora" name="distribuidora" class="block w-full rounded-lg border border-gray-600 bg-gray-900 px-4 py-2.5 text-white placeholder-gray-500 transition focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-500/40">
                        </div>

                        <div>
                            <label for="fecha_lanzamiento" class="mb-1.5 block text-sm font-medium text-gray-300">Fecha de lanzamiento</label>
                            <input required type="date" id="fecha_lanzamiento" name="fecha_lanzamiento" class="block w-full rounded-lg border border-gray-600 bg-gray-900 px-4 py-2.5 text-white transition focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-500/40">
                        </div>

                        <div>
                            <label for="duracion" class="mb-1.5 block text-sm font-medium text-gray-300">Duración <span class="text-gray-500">(minutos)</span></label>
                            <input required type="text" id="duracion" name="duracion" class="block w-full rounded-lg border border-gray-600 bg-gray-900 px-4 py-2.5 text-white placeholder-gray-500 transition focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-500/40">
                        </div>

                        <div>
                            <label for="pais" class="mb-1.5 block text-sm font-medium text-gray-300">País</label>
                            <input required type="text" id="pais" name="pais" class="block w-full rounded-lg border border-gray-600 bg-gray-900 px-4 py-2.5 text-white placeholder-gray-500 transition focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-500/40">
                        </div>

                        <div>
                            <label for="idioma" class="mb-1.5 block text-sm font-medium text-gray-300">Idioma</label>
                            <input required type="text" id="idioma" name="idioma" class="block w-full rounded-lg border border-gray-600 bg-gray-900 px-4 py-2.5 text-white placeholder-gray-500 transition focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-500/40">
                        </div>
                    </div>

                    <fieldset class="border-t border-gray-700 pt-6">
                        <legend class="mb-2 text-sm font-semibold uppercase tracking-wide text-gray-300">Géneros</legend>
                        <p class="mb-3 text-xs text-gray-500">Selecciona al menos uno.</p>
                        <?php if (empty($generos)): ?>
                            <p class="rounded-lg border border-yellow-500/30 bg-yellow-500/10 px-4 py-3 text-sm text-yellow-200">No hay géneros disponibles. Crea uno desde Administración antes de dar de alta un título.</p>
                        <?php else: ?>
                            <details class="group relative">
                                <summary class="flex cursor-pointer list-none items-center justify-between rounded-lg border border-gray-600 bg-gray-900 px-4 py-3 text-sm text-gray-200 transition hover:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-500/40">
                                    <span>Seleccionar géneros</span>
                                    <span class="ml-auto mr-3 text-xs text-gray-400" data-generos-contador>Sin selección</span>
                                    <i class="fa-solid fa-chevron-down text-xs transition group-open:rotate-180"></i>
                                </summary>
                                <div class="absolute z-20 mt-2 max-h-64 w-full overflow-y-auto rounded-lg border border-gray-600 bg-gray-900 p-3 shadow-xl">
                                    <div class="space-y-1">
                                        <?php foreach ($generos as $genero): ?>
                                            <label class="flex cursor-pointer items-center gap-3 rounded-md px-3 py-2 text-sm text-gray-300 transition hover:bg-gray-800">
                                                <input type="checkbox" name="genero_ids[]" value="<?= (int) $genero['genero_id'] ?>" class="h-4 w-4 rounded border-gray-600 bg-gray-800 text-blue-600 focus:ring-2 focus:ring-blue-500">
                                                <span><?= htmlspecialchars($genero['nombre_genero']) ?></span>
                                            </label>
                                        <?php endforeach; ?>
                                    </div>
                                </div>
                            </details>
                        <?php endif; ?>
                    </fieldset>

                    <section class="border-t border-gray-700 pt-6" data-staff-editor>
                        <div class="mb-4 flex flex-wrap items-center justify-between gap-3">
                            <div>
                                <h2 class="text-sm font-semibold uppercase tracking-wide text-gray-300">Miembros del staff</h2>
                                <p class="mt-1 text-xs text-gray-500">Agrega personas y su rol en la película.</p>
                            </div>
                            <button type="button" data-staff-agregar class="inline-flex items-center gap-2 rounded-lg border border-gray-600 px-3 py-2 text-sm font-medium text-gray-200 transition hover:border-blue-500 hover:bg-gray-700">
                                <i class="fa-solid fa-plus"></i>
                                Agregar miembro
                            </button>
                        </div>
                        <div class="overflow-x-auto rounded-lg border border-gray-700">
                            <table class="w-full min-w-[32rem] text-left text-sm">
                                <thead class="bg-gray-900/70 text-xs uppercase tracking-wide text-gray-400">
                                    <tr>
                                        <th scope="col" class="px-4 py-3">Persona</th>
                                        <th scope="col" class="px-4 py-3">Rol</th>
                                        <th scope="col" class="px-4 py-3"><span class="sr-only">Acciones</span></th>
                                    </tr>
                                </thead>
                                <tbody data-staff-filas class="divide-y divide-gray-700"></tbody>
                            </table>
                        </div>
                        <template data-staff-plantilla>
                            <tr>
                                <td class="px-3 py-2">
                                    <input type="text" data-staff-campo="persona" name="staff[__indice__][persona]" placeholder="Nombre de la persona" class="block w-full rounded-md border border-gray-600 bg-gray-900 px-3 py-2 text-white placeholder-gray-500 focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-500/40">
                                </td>
                                <td class="px-3 py-2">
                                    <input type="text" data-staff-campo="rol" name="staff[__indice__][rol]" placeholder="Ej. Director, Actor" class="block w-full rounded-md border border-gray-600 bg-gray-900 px-3 py-2 text-white placeholder-gray-500 focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-500/40">
                                </td>
                                <td class="px-3 py-2 text-right">
                                    <button type="button" data-staff-quitar class="rounded-md px-2 py-2 text-red-300 transition hover:bg-red-500/10 hover:text-red-200" aria-label="Quitar miembro del staff">
                                        <i class="fa-solid fa-trash"></i>
                                    </button>
                                </td>
                            </tr>
                        </template>
                    </section>

                    <div class="border-t border-gray-700 pt-6">
                        <h2 class="mb-4 text-sm font-semibold uppercase tracking-wide text-gray-300">Imágenes del título</h2>
                        <div class="grid grid-cols-1 gap-5 md:grid-cols-2">
                            <div>
                                <label for="poster" class="mb-1.5 block text-sm font-medium text-gray-300">Póster</label>
                                <input type="hidden" id="tmdb_poster_path" name="tmdb_poster_path">
                                <input required type="file" id="poster" name="poster" accept="image/*" data-tmdb-image="tmdb_poster_path" class="block w-full cursor-pointer rounded-lg border border-gray-600 bg-gray-900 text-sm text-gray-300 file:mr-4 file:cursor-pointer file:border-0 file:bg-gray-700 file:px-4 file:py-2.5 file:font-medium file:text-white hover:file:bg-gray-600 focus:outline-none focus:ring-2 focus:ring-blue-500/40">
                                <div data-tmdb-preview="poster" hidden class="mt-3 items-center gap-3 rounded-lg border border-gray-700 bg-gray-900/60 p-2">
                                    <img data-tmdb-preview-image alt="Vista previa del póster" class="h-20 w-14 rounded object-cover">
                                    <span data-tmdb-preview-label class="text-xs text-green-300"></span>
                                </div>
                                <p class="mt-1.5 text-xs text-gray-500">Selecciona una imagen para el póster.</p>
                            </div>

                            <div>
                                <label for="banner" class="mb-1.5 block text-sm font-medium text-gray-300">Banner</label>
                                <input type="hidden" id="tmdb_backdrop_path" name="tmdb_backdrop_path">
                                <input required type="file" id="banner" name="banner" accept="image/*" data-tmdb-image="tmdb_backdrop_path" class="block w-full cursor-pointer rounded-lg border border-gray-600 bg-gray-900 text-sm text-gray-300 file:mr-4 file:cursor-pointer file:border-0 file:bg-gray-700 file:px-4 file:py-2.5 file:font-medium file:text-white hover:file:bg-gray-600 focus:outline-none focus:ring-2 focus:ring-blue-500/40">
                                <div data-tmdb-preview="banner" hidden class="mt-3 items-center gap-3 rounded-lg border border-gray-700 bg-gray-900/60 p-2">
                                    <img data-tmdb-preview-image alt="Vista previa del banner" class="h-16 w-28 rounded object-cover">
                                    <span data-tmdb-preview-label class="text-xs text-green-300"></span>
                                </div>
                                <p class="mt-1.5 text-xs text-gray-500">Selecciona una imagen para el banner.</p>
                            </div>
                        </div>
                    </div>

                    <div class="flex justify-end border-t border-gray-700 pt-6">
                        <button type="submit" <?= empty($generos) ? 'disabled' : '' ?> class="inline-flex w-full items-center justify-center gap-2 rounded-lg bg-blue-600 px-6 py-3 font-semibold text-white shadow-lg shadow-blue-900/20 transition hover:bg-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-400 focus:ring-offset-2 focus:ring-offset-gray-800 disabled:cursor-not-allowed disabled:opacity-50 sm:w-auto">
                            <i class="fa-solid fa-plus"></i>
                            Agregar título
                        </button>
                    </div>
                </form>
            </div>
        </section>
    </main>

    <footer class="bg-gray-900 border-t border-gray-800 py-8 text-center text-gray-500 text-sm">
        <p>&copy; 2026 CinemaScore - Proyecto Fundamentos de Desarrollo Web.</p>
    </footer>
    <script src="../assets/js/staff_form.js?v=<?= time() ?>"></script>
    <script src="../assets/js/validar_generos.js?v=<?= time() ?>"></script>
    <script src="../assets/js/tmdb_import.js?v=<?= time() ?>"></script>
</body>

</html>