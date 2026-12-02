<?php
require '../logica/funciones.php';
include '../logica/database.php';

session_start();

if ($_SESSION['rol'] !== 'ADMIN') {
    header('Location: ../index.php');
    exit();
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

                <form action="../logica/alta_titulo.php" method="POST" enctype="multipart/form-data" class="space-y-8">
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

                    <div class="border-t border-gray-700 pt-6">
                        <h2 class="mb-4 text-sm font-semibold uppercase tracking-wide text-gray-300">Imágenes del título</h2>
                        <div class="grid grid-cols-1 gap-5 md:grid-cols-2">
                            <div>
                                <label for="poster" class="mb-1.5 block text-sm font-medium text-gray-300">Póster</label>
                                <input required type="file" id="poster" name="poster" accept="image/*" class="block w-full cursor-pointer rounded-lg border border-gray-600 bg-gray-900 text-sm text-gray-300 file:mr-4 file:cursor-pointer file:border-0 file:bg-gray-700 file:px-4 file:py-2.5 file:font-medium file:text-white hover:file:bg-gray-600 focus:outline-none focus:ring-2 focus:ring-blue-500/40">
                                <p class="mt-1.5 text-xs text-gray-500">Selecciona una imagen para el póster.</p>
                            </div>

                            <div>
                                <label for="banner" class="mb-1.5 block text-sm font-medium text-gray-300">Banner</label>
                                <input required type="file" id="banner" name="banner" accept="image/*" class="block w-full cursor-pointer rounded-lg border border-gray-600 bg-gray-900 text-sm text-gray-300 file:mr-4 file:cursor-pointer file:border-0 file:bg-gray-700 file:px-4 file:py-2.5 file:font-medium file:text-white hover:file:bg-gray-600 focus:outline-none focus:ring-2 focus:ring-blue-500/40">
                                <p class="mt-1.5 text-xs text-gray-500">Selecciona una imagen para el banner.</p>
                            </div>
                        </div>
                    </div>

                    <div class="flex justify-end border-t border-gray-700 pt-6">
                        <button type="submit" class="inline-flex w-full items-center justify-center gap-2 rounded-lg bg-blue-600 px-6 py-3 font-semibold text-white shadow-lg shadow-blue-900/20 transition hover:bg-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-400 focus:ring-offset-2 focus:ring-offset-gray-800 sm:w-auto">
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
</body>

</html>