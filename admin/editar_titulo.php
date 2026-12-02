<?php
require '../logica/funciones.php';
include '../logica/database.php';

session_start();

if (!isset($_SESSION['rol']) || $_SESSION['rol'] !== 'ADMIN') {
    header('Location: ../index.php');
    exit();
}

$stmt = $pdo->query("SELECT * FROM titulo ORDER BY nombre_titulo");
$titulos = $stmt->fetchAll();
$stmt = $pdo->query('SELECT genero_id, nombre_genero FROM Genero ORDER BY nombre_genero');
$generos = $stmt->fetchAll();
$stmt = $pdo->query('SELECT titulo_id, genero_id FROM Titulo_Genero');
$generosPorTitulo = [];
foreach ($stmt->fetchAll() as $relacion) {
    $generosPorTitulo[(int) $relacion['titulo_id']][] = (int) $relacion['genero_id'];
}
$csrf_token = generar_csrf_token();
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

        .fila-titulo.seleccionado {
            background-color: rgba(37, 99, 235, 0.18);
            box-shadow: inset 3px 0 0 #3b82f6;
        }
    </style>
</head>

<body class="min-h-screen flex flex-col">
    <?php include '../partes/navegacion.php' ?>
    <main class="flex-grow w-full max-w-7xl mx-auto px-4 py-8 sm:px-6 lg:px-8">
        <header class="mb-6">
            <h1 class="text-3xl font-bold text-white">Editar títulos</h1>
            <p class="mt-2 text-gray-400">Selecciona un título para editar sus datos o eliminarlo.</p>
        </header>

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

        <div class="grid grid-cols-1 items-start gap-6 lg:grid-cols-2">
            <section class="overflow-hidden rounded-2xl border border-gray-700 bg-gray-800 shadow-xl">
                <div class="border-b border-gray-700 px-5 py-4">
                    <h2 class="font-semibold text-white">Catálogo de títulos</h2>
                    <p class="mt-1 text-sm text-gray-400"><?= count($titulos) ?> títulos</p>
                </div>
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-sm">
                        <thead class="bg-gray-900/70 text-xs uppercase tracking-wide text-gray-400">
                            <tr>
                                <th scope="col" class="px-5 py-3">Título</th>
                                <th scope="col" class="px-5 py-3">Estreno</th>
                                <th scope="col" class="px-5 py-3">Duración</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-700">
                            <?php if (empty($titulos)): ?>
                                <tr>
                                    <td colspan="3" class="px-5 py-8 text-center text-gray-400">Todavía no hay títulos en el catálogo.</td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($titulos as $titulo): ?>
                                    <?php
                                    $datos = $titulo;
                                    $datos['genero_ids'] = $generosPorTitulo[(int) $titulo['titulo_id']] ?? [];
                                    $datos['id_eliminar'] = $titulo['titulo_id'];
                                    $datosJson = json_encode($datos, JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP | JSON_HEX_TAG);
                                    ?>
                                    <tr tabindex="0" data-datos="<?= htmlspecialchars($datosJson, ENT_QUOTES, 'UTF-8') ?>" class="fila-titulo cursor-pointer text-gray-300 transition hover:bg-gray-700/60 focus:outline-none focus:ring-2 focus:ring-inset focus:ring-blue-500">
                                        <th scope="row" class="px-5 py-3 font-medium text-white">
                                            <div class="flex items-center gap-3">
                                                <img src="../assets/img/titulos/poster/<?= htmlspecialchars($titulo['imagen'], ENT_QUOTES, 'UTF-8') ?>" alt="" class="h-14 w-10 rounded object-cover">
                                                <span><?= htmlspecialchars($titulo['nombre_titulo']) ?></span>
                                            </div>
                                        </th>
                                        <td class="whitespace-nowrap px-5 py-3"><?= htmlspecialchars(date('Y', strtotime($titulo['fecha_lanzamiento']))) ?></td>
                                        <td class="whitespace-nowrap px-5 py-3"><?= htmlspecialchars($titulo['duracion']) ?> min</td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </section>

            <section class="rounded-2xl border border-gray-700 bg-gray-800 p-5 shadow-xl sm:p-6">
                <form id="formulario-editar" action="../logica/editar_titulo.php" method="POST" enctype="multipart/form-data" class="space-y-5" data-validar-generos>
                    <input id="_csrf" name="_csrf" type="hidden" required value="<?= htmlspecialchars($csrf_token) ?>">
                    <input id="titulo_id" name="titulo_id" type="hidden" required>

                    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                        <div class="sm:col-span-2">
                            <label for="nombre_titulo" class="mb-1.5 block text-sm font-medium text-gray-300">Nombre del título</label>
                            <input required type="text" id="nombre_titulo" name="nombre_titulo" class="block w-full rounded-lg border border-gray-600 bg-gray-900 px-4 py-2.5 text-white focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-500/40">
                        </div>
                        <div class="sm:col-span-2">
                            <label for="sinopsis" class="mb-1.5 block text-sm font-medium text-gray-300">Sinopsis</label>
                            <textarea required id="sinopsis" name="sinopsis" rows="4" class="block w-full resize-y rounded-lg border border-gray-600 bg-gray-900 px-4 py-2.5 text-white focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-500/40"></textarea>
                        </div>
                        <div>
                            <label for="productora" class="mb-1.5 block text-sm font-medium text-gray-300">Productora</label>
                            <input required type="text" id="productora" name="productora" class="block w-full rounded-lg border border-gray-600 bg-gray-900 px-4 py-2.5 text-white focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-500/40">
                        </div>
                        <div>
                            <label for="distribuidora" class="mb-1.5 block text-sm font-medium text-gray-300">Distribuidora</label>
                            <input required type="text" id="distribuidora" name="distribuidora" class="block w-full rounded-lg border border-gray-600 bg-gray-900 px-4 py-2.5 text-white focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-500/40">
                        </div>
                        <div>
                            <label for="fecha_lanzamiento" class="mb-1.5 block text-sm font-medium text-gray-300">Fecha de lanzamiento</label>
                            <input required type="date" id="fecha_lanzamiento" name="fecha_lanzamiento" class="block w-full rounded-lg border border-gray-600 bg-gray-900 px-4 py-2.5 text-white focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-500/40">
                        </div>
                        <div>
                            <label for="duracion" class="mb-1.5 block text-sm font-medium text-gray-300">Duración (minutos)</label>
                            <input required type="text" id="duracion" name="duracion" class="block w-full rounded-lg border border-gray-600 bg-gray-900 px-4 py-2.5 text-white focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-500/40">
                        </div>
                        <div>
                            <label for="pais" class="mb-1.5 block text-sm font-medium text-gray-300">País</label>
                            <input required type="text" id="pais" name="pais" class="block w-full rounded-lg border border-gray-600 bg-gray-900 px-4 py-2.5 text-white focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-500/40">
                        </div>
                        <div>
                            <label for="idioma" class="mb-1.5 block text-sm font-medium text-gray-300">Idioma</label>
                            <input required type="text" id="idioma" name="idioma" class="block w-full rounded-lg border border-gray-600 bg-gray-900 px-4 py-2.5 text-white focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-500/40">
                        </div>
                    </div>

                    <fieldset class="border-t border-gray-700 pt-5">
                        <legend class="mb-2 text-sm font-semibold uppercase tracking-wide text-gray-300">Géneros</legend>
                        <p class="mb-3 text-xs text-gray-500">Selecciona al menos uno.</p>
                        <?php if (empty($generos)): ?>
                            <p class="rounded-lg border border-yellow-500/30 bg-yellow-500/10 px-4 py-3 text-sm text-yellow-200">No hay géneros disponibles. Crea uno desde Administración antes de guardar el título.</p>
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

                    <div class="border-t border-gray-700 pt-5">
                        <h3 class="mb-3 text-sm font-semibold text-gray-300">Cambiar imágenes (opcional)</h3>
                        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                            <div>
                                <label for="poster" class="mb-1.5 block text-sm font-medium text-gray-300">Póster</label>
                                <input type="file" id="poster" name="poster" accept="image/*" class="block w-full text-sm text-gray-300 file:mr-3 file:rounded-md file:border-0 file:bg-gray-700 file:px-3 file:py-2 file:text-white hover:file:bg-gray-600">
                                <p class="mt-1 text-xs text-gray-500">Usa el mismo formato de imagen que el archivo actual.</p>
                            </div>
                            <div>
                                <label for="banner" class="mb-1.5 block text-sm font-medium text-gray-300">Banner</label>
                                <input type="file" id="banner" name="banner" accept="image/*" class="block w-full text-sm text-gray-300 file:mr-3 file:rounded-md file:border-0 file:bg-gray-700 file:px-3 file:py-2 file:text-white hover:file:bg-gray-600">
                                <p class="mt-1 text-xs text-gray-500">Usa el mismo formato de imagen que el archivo actual.</p>
                            </div>
                        </div>
                    </div>

                    <div class="flex flex-col gap-3 border-t border-gray-700 pt-5 sm:flex-row">
                        <button id="boton-editar" type="submit" class="inline-flex flex-1 items-center justify-center gap-2 rounded-lg bg-blue-600 px-4 py-3 font-semibold text-white transition hover:bg-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-400">
                            <i class="fa-solid fa-floppy-disk"></i>
                            Guardar cambios
                        </button>
                    </div>
                </form>

                <form id="form-eliminar" action="../logica/eliminar_titulo.php" method="POST" class="mt-3">
                    <input name="_csrf" type="hidden" value="<?= htmlspecialchars($csrf_token) ?>">
                    <input id="id_eliminar" name="titulo_id" type="hidden">
                    <button id="boton-eliminar" type="submit" class="inline-flex w-full items-center justify-center gap-2 rounded-lg border border-red-500/50 px-4 py-3 font-semibold text-red-300 transition hover:bg-red-500/10 focus:outline-none focus:ring-2 focus:ring-red-400" onclick="return confirm('¿Eliminar este título? Esta acción no se puede deshacer.');">
                        <i class="fa-solid fa-trash"></i>
                        Eliminar título
                    </button>
                </form>
            </section>
        </div>
    </main>

    <footer class="bg-gray-900 border-t border-gray-800 py-8 text-center text-gray-500 text-sm">
        <p>&copy; 2026 CinemaScore - Proyecto Fundamentos de Desarrollo Web.</p>
    </footer>
    <script src="../assets/js/validar_generos.js"></script>
    <script src="../assets/js/selector.js"></script>
</body>

</html>