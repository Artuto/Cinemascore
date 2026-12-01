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
    <main class="flex-grow w-full max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <section>
            <div class="mt-8">
                <h2 class="text-2xl font-bold mb-4">Dar de Alta un Título</h2>

                <?php if (isset($_SESSION['error'])): ?>
                    <p class="text-red-500 text-sm mb-4"><?= htmlspecialchars($_SESSION['error']) ?></p>
                    <?php unset($_SESSION['error']); ?>
                <?php endif; ?>

                <?php if (isset($_SESSION['exito'])): ?>
                    <p class="text-green-500 text-sm mb-4"><?= htmlspecialchars($_SESSION['exito']) ?></p>
                    <?php unset($_SESSION['exito']); ?>
                <?php endif; ?>

                <form action="../logica/alta_titulo.php" method="POST" enctype="multipart/form-data">
                    <input id="_csrf" name="_csrf" type="text" hidden required value="<?= htmlspecialchars($csrf_token) ?>">

                    <label for="nombre_titulo" class="block text-sm font-medium text-gray-300">Nombre del Título:</label>
                    <input required type="text" id="nombre_titulo" name="nombre_titulo" class="mt-1 block w-full rounded-md border-gray-700 bg-gray-800 text-white focus:border-blue-500 focus:ring focus:ring-blue-500 focus:ring-opacity-50">

                    <label for="sinopsis" class="block text-sm font-medium text-gray-300">Sinopsis:</label>
                    <textarea required id="sinopsis" name="sinopsis" class="mt-1 block w-full rounded-md border-gray-700 bg-gray-800 text-white focus:border-blue-500 focus:ring focus:ring-blue-500 focus:ring-opacity-50"></textarea>

                    <label for="productora" class="block text-sm font-medium text-gray-300">Productora:</label>
                    <input required type="text" id="productora" name="productora" class="mt-1 block w-full rounded-md border-gray-700 bg-gray-800 text-white focus:border-blue-500 focus:ring focus:ring-blue-500 focus:ring-opacity-50">

                    <label for="distribuidora" class="block text-sm font-medium text-gray-300">Distribuidora:</label>
                    <input required type="text" id="distribuidora" name="distribuidora" class="mt-1 block w-full rounded-md border-gray-700 bg-gray-800 text-white focus:border-blue-500 focus:ring focus:ring-blue-500 focus:ring-opacity-50">
                    
                    <label for="fecha_lanzamiento" class="block text-sm font-medium text-gray-300">Fecha de Lanzamiento:</label>
                    <input required type="date" id="fecha_lanzamiento" name="fecha_lanzamiento" class="mt-1 block w-full rounded-md border-gray-700 bg-gray-800 text-white focus:border-blue-500 focus:ring focus:ring-blue-500 focus:ring-opacity-50">
                    
                    <label for="duracion" class="block text-sm font-medium text-gray-300">Duración (minutos):</label>
                    <input required type="text" id="duracion" name="duracion" class="mt-1 block w-full rounded-md border-gray-700 bg-gray-800 text-white focus:border-blue-500 focus:ring focus:ring-blue-500 focus:ring-opacity-50">

                    <label for="pais" class="block text-sm font-medium text-gray-300">País:</label>
                    <input required type="text" id="pais" name="pais" class="mt-1 block w-full rounded-md border-gray-700 bg-gray-800 text-white focus:border-blue-500 focus:ring focus:ring-blue-500 focus:ring-opacity-50">

                    <label for="idioma" class="block text-sm font-medium text-gray-300">Idioma:</label>
                    <input required type="text" id="idioma" name="idioma" class="mt-1 block w-full rounded-md border-gray-700 bg-gray-800 text-white focus:border-blue-500 focus:ring focus:ring-blue-500 focus:ring-opacity-50">

                    <label for="poster" class="block text-sm font-medium text-gray-300">Poster:</label>
                    <input required type="file" id="poster" name="poster" accept="image/*" class="mt-1 block w-full rounded-md border-gray-700 bg-gray-800 text-white focus:border-blue-500 focus:ring focus:ring-blue-500 focus:ring-opacity-50">

                    <label for="banner" class="block text-sm font-medium text-gray-300">Banner:</label>
                    <input required type="file" id="banner" name="banner" accept="image/*" class="mt-1 block w-full rounded-md border-gray-700 bg-gray-800 text-white focus:border-blue-500 focus:ring focus:ring-blue-500 focus:ring-opacity-50">

                    <button type="submit" class="mt-4 bg-blue-600 hover:bg-blue-700 text-white font-bold py-2 px-4 rounded">
                        <i class="fa-solid fa-plus mr-2"></i>
                        Agregar
                    </button>
                </form>
            </div>
        </section>
    </main>

    <footer class="bg-gray-900 border-t border-gray-800 py-8 text-center text-gray-500 text-sm">
        <p>&copy; 2026 CinemaScore - Proyecto Fundamentos de Desarrollo Web.</p>
    </footer>
</body>

</html>