<?php
require '../logica/funciones.php';
include '../logica/database.php';

session_start();

if ($_SESSION['rol'] !== 'ADMIN') {
    header('Location: ../index.php');
    exit();
}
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
    <main class="flex-grow w-full max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
        <section>
            <a href="alta_titulo.php" style="margin: 10px; margin-left: 0px;" class="bg-blue-600 hover:bg-blue-700 text-white font-bold py-2 px-4 rounded">
                <i class="fa-solid fa-plus mr-2"></i>
                Dar de Alta un Título
            </a>
            <a href="editar_titulo.php" style="margin: 10px; margin-left: 0px;" class="bg-green-600 hover:bg-green-700 text-white font-bold py-2 px-4 rounded">
                <i class="fa-solid fa-edit mr-2"></i>
                Editar un Título
            </a>
            <a href="administrar_usuarios.php" style="margin: 10px; margin-left: 0px;" class="bg-purple-600 hover:bg-purple-700 text-white font-bold py-2 px-4 rounded">
                <i class="fa-solid fa-users mr-2"></i>
                Administrar Usuarios
            </a>
            <a href="administrar_generos.php" style="margin: 10px; margin-left: 0px;" class="bg-yellow-600 hover:bg-yellow-700 text-white font-bold py-2 px-4 rounded">
                <i class="fa-solid fa-tags mr-2"></i>
                Administrar Géneros
            </a>
        </section>

        <section>
            <div class="mt-8">
                <h2 class="text-2xl font-bold mb-4">Panel de Administración</h2>
                <p>Bienvenido al panel de administración, <b><?= $_SESSION['username']; ?></b>. Aquí puedes gestionar títulos, usuarios y géneros.</p>
            </div>
        </section>
    </main>

    <footer class="bg-gray-900 border-t border-gray-800 py-8 text-center text-gray-500 text-sm">
        <p>&copy; 2026 CinemaScore - Proyecto Fundamentos de Desarrollo Web.</p>
    </footer>
</body>

</html>