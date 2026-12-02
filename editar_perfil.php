<?php
require 'logica/funciones.php';
include 'logica/database.php';

session_start();

if (!isset($_SESSION['usuario_id'])) {
    header('Location: login.php');
    exit();
}

$usuarioId = filter_var($_SESSION['usuario_id'], FILTER_VALIDATE_INT);
if (!$usuarioId) {
    header('Location: login.php');
    exit();
}

$stmt = $pdo->prepare(
    'SELECT nombre_usuario, email, biografia, ubicacion, fecha_nacimiento
     FROM usuario
     WHERE usuario_id = :usuario_id'
);
$stmt->execute([':usuario_id' => $usuarioId]);
$usuario = $stmt->fetch();

if (!$usuario) {
    $_SESSION['error'] = 'No se encontró tu perfil.';
    header('Location: login.php');
    exit();
}

$csrfToken = generar_csrf_token();
?>

<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Editar mi perfil | CinemaScore</title>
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
    <main class="mx-auto w-full max-w-3xl flex-grow px-4 py-8 sm:px-6 lg:px-8">
        <header class="mb-6">
            <h1 class="text-3xl font-bold text-white">Editar mi perfil</h1>
            <p class="mt-2 text-gray-400">Actualiza la información de tu cuenta.</p>
        </header>

        <?php if (isset($_SESSION['error'])): ?>
            <p role="alert" class="mb-6 flex items-start gap-3 rounded-lg border border-red-500/30 bg-red-500/10 px-4 py-3 text-sm text-red-300">
                <i class="fa-solid fa-circle-exclamation mt-0.5"></i>
                <span><?= htmlspecialchars($_SESSION['error'], ENT_QUOTES, 'UTF-8') ?></span>
            </p>
            <?php unset($_SESSION['error']); ?>
        <?php endif; ?>

        <?php if (isset($_SESSION['exito'])): ?>
            <p role="status" class="mb-6 flex items-start gap-3 rounded-lg border border-green-500/30 bg-green-500/10 px-4 py-3 text-sm text-green-300">
                <i class="fa-solid fa-circle-check mt-0.5"></i>
                <span><?= htmlspecialchars($_SESSION['exito'], ENT_QUOTES, 'UTF-8') ?></span>
            </p>
            <?php unset($_SESSION['exito']); ?>
        <?php endif; ?>

        <section class="rounded-2xl border border-gray-700 bg-gray-800 p-5 shadow-xl sm:p-6">
            <form action="logica/editar_perfil.php" method="POST" class="space-y-5">
                <input name="_csrf" type="hidden" required value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">

                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <div class="sm:col-span-2">
                        <label for="nombre_usuario" class="mb-1.5 block text-sm font-medium text-gray-300">Nombre de usuario</label>
                        <input required type="text" id="nombre_usuario" name="nombre_usuario" value="<?= htmlspecialchars($usuario['nombre_usuario'], ENT_QUOTES, 'UTF-8') ?>" class="block w-full rounded-lg border border-gray-600 bg-gray-900 px-4 py-2.5 text-white focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-500/40">
                    </div>
                    <div class="sm:col-span-2">
                        <label for="email" class="mb-1.5 block text-sm font-medium text-gray-300">Correo electrónico</label>
                        <input required maxlength="254" type="email" id="email" name="email" value="<?= htmlspecialchars($usuario['email'], ENT_QUOTES, 'UTF-8') ?>" class="block w-full rounded-lg border border-gray-600 bg-gray-900 px-4 py-2.5 text-white focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-500/40">
                    </div>
                    <div class="sm:col-span-2">
                        <label for="biografia" class="mb-1.5 block text-sm font-medium text-gray-300">Biografía</label>
                        <textarea id="biografia" name="biografia" rows="4" class="block w-full resize-y rounded-lg border border-gray-600 bg-gray-900 px-4 py-2.5 text-white focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-500/40"><?= htmlspecialchars($usuario['biografia'] ?? '', ENT_QUOTES, 'UTF-8') ?></textarea>
                    </div>
                    <div>
                        <label for="ubicacion" class="mb-1.5 block text-sm font-medium text-gray-300">Ubicación</label>
                        <input type="text" id="ubicacion" name="ubicacion" value="<?= htmlspecialchars($usuario['ubicacion'] ?? '', ENT_QUOTES, 'UTF-8') ?>" class="block w-full rounded-lg border border-gray-600 bg-gray-900 px-4 py-2.5 text-white focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-500/40">
                    </div>
                    <div>
                        <label for="fecha_nacimiento" class="mb-1.5 block text-sm font-medium text-gray-300">Fecha de nacimiento</label>
                        <input required type="date" id="fecha_nacimiento" name="fecha_nacimiento" value="<?= htmlspecialchars($usuario['fecha_nacimiento'], ENT_QUOTES, 'UTF-8') ?>" class="block w-full rounded-lg border border-gray-600 bg-gray-900 px-4 py-2.5 text-white focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-500/40">
                    </div>
                </div>

                <div class="flex flex-col-reverse gap-3 border-t border-gray-700 pt-5 sm:flex-row sm:justify-end">
                    <a href="perfil.php" class="inline-flex items-center justify-center rounded-lg border border-gray-600 px-4 py-3 font-medium text-gray-200 transition hover:bg-gray-700">
                        Cancelar
                    </a>
                    <button type="submit" class="inline-flex items-center justify-center gap-2 rounded-lg bg-blue-600 px-5 py-3 font-semibold text-white transition hover:bg-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-400">
                        <i class="fa-solid fa-floppy-disk"></i>
                        Guardar cambios
                    </button>
                </div>
            </form>
        </section>
    </main>
    <footer class="border-t border-gray-800 bg-gray-900 py-8 text-center text-sm text-gray-500">
        <p>&copy; 2026 CinemaScore - Proyecto Fundamentos de Desarrollo Web.</p>
    </footer>
</body>

</html>
