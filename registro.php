<?php
require 'logica/funciones.php';
session_start();

if (isset($_SESSION['usuario_id'])) {
    header('Location: index.php');
    exit();
}

$csrf_token = generar_csrf_token();
?>

<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>CinemaScore | Registrarse</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        body {
            font-family: 'Inter', sans-serif;
            background-color: #111827;
            color: #f3f4f6;
        }
    </style>
</head>

<body class="min-h-screen flex flex-col">
    <?php include 'partes/navegacion.php' ?>
    <main class="flex-grow flex items-start justify-center px-4 py-8">
        <section class="w-full max-w-md bg-gray-800 p-8 rounded-2xl shadow-xl border border-gray-700 mt-10">
            <div class="text-center mb-8">
                <?php if (isset($_SESSION['error'])): ?>
                    <p class="text-red-500 text-sm mb-4"><?= htmlspecialchars($_SESSION['error']) ?></p>
                    <?php unset($_SESSION['error']); ?>
                <?php endif; ?>
                <h1 class="text-3xl font-bold text-white mb-2">Crear Cuenta</h1>
            </div>
            <form action="logica/crear_usuario.php" method="POST" class="space-y-5">
                <input id="_csrf" name="_csrf" type="text" hidden required value="<?= htmlspecialchars($csrf_token) ?>">
                <div>
                    <label class="block text-sm font-medium text-gray-300 mb-1" for="usuario">Nombre de usuario</label>
                    <input id="usuario" name="usuario" type="text" required class="w-full bg-gray-900 border border-gray-600 rounded-lg px-4 py-2 text-white">
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-300 mb-1" for="email">Email</label>
                    <input id="email" name="email" type="email" required class="w-full bg-gray-900 border border-gray-600 rounded-lg px-4 py-2 text-white">
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-300 mb-1" for="fecha_nacimiento">Fecha de Nacimiento</label>
                    <input id="fecha_nacimiento" name="fecha_nacimiento" type="date" required class="w-full bg-gray-900 border border-gray-600 rounded-lg px-4 py-2 text-gray-400">
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-300 mb-1" for="password">Contraseña</label>
                    <input id="password" name="password" type="password" required class="w-full bg-gray-900 border border-gray-600 rounded-lg px-4 py-2 text-white">
                </div>
                <button type="submit" class="w-full bg-blue-600 hover:bg-blue-500 text-white font-bold py-3 px-4 rounded-lg">Registrarse</button>
            </form>
            <p class="mt-6 text-center text-sm text-gray-400">¿Ya tienes una cuenta? <a href="iniciar_sesion.php" class="text-blue-400 hover:underline">Iniciar sesión</a></p>
        </section>
    </main>
    <footer class="bg-gray-900 border-t border-gray-800 py-8 text-center text-gray-500 text-sm">
        <p>&copy; 2026 CinemaScore - Proyecto Fundamentos de Desarrollo Web.</p>
    </footer>
</body>

</html>