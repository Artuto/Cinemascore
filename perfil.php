<?php
require 'logica/funciones.php';
include 'logica/database.php';

session_start();

$usuarioId = $_GET['usuario_id'] ?? ($_SESSION['usuario_id'] ?? null);
$esMiPerfil = isset($_SESSION['usuario_id']) && $usuarioId == $_SESSION['usuario_id'];

if (!isset($_SESSION['usuario_id']) && !isset($usuarioId)) {
    header('Location: login.php');
    exit();
}

$stmt = $pdo->prepare("SELECT * FROM usuario WHERE usuario_id = :usuario_id");
$stmt->execute(['usuario_id' => $usuarioId]);
$usuario = $stmt->fetch();

$stmt = $pdo->prepare("SELECT * FROM Review
    INNER JOIN titulo ON Review.titulo_id = titulo.titulo_id
    WHERE usuario_id = :usuario_id ORDER BY fecha_calificacion DESC");
$stmt->execute(['usuario_id' => $usuarioId]);
$reviews = $stmt->fetchAll();

$stmt = $pdo->prepare("SELECT * FROM Watchlist
    INNER JOIN titulo ON Watchlist.titulo_id = titulo.titulo_id
    WHERE usuario_id = :usuario_id");
$stmt->execute(['usuario_id' => $usuarioId]);
$watchlist = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>CinemaScore | Mi Perfil</title>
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
    <main class="flex-grow w-full max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
        <section>
            <div class="bg-gray-800 rounded-2xl p-6 md:p-8 mb-8 border border-gray-700 flex flex-col md:flex-row items-center gap-8">
                <img src="https://placehold.co/120x120/<?= color_usuario($usuario['nombre_usuario']) ?>/ffffff?text=<?= strtoupper(substr($usuario['nombre_usuario'], 0, 1)) ?>" alt="Avatar" class="w-24 h-24 md:w-32 md:h-32 rounded-full border-4 border-gray-900">
                <div class="text-center md:text-left flex-1">
                    <h1 class="text-3xl font-bold text-white"><?= $usuario['nombre_usuario'] ?></h1>
                    <p class="text-gray-400 text-sm mb-4">Miembro desde <?= date('F Y', strtotime($usuario['fecha_registro'])) ?></p>
                    <div class="flex justify-center md:justify-start gap-6 text-center">
                        <div><span class="block text-2xl font-bold"><?= count($reviews) ?></span><span class="text-xs text-gray-400 uppercase">Reseñas</span></div>
                        <div><span class="block text-2xl font-bold"><?= count($watchlist) ?></span><span class="text-xs text-gray-400 uppercase">Watchlist</span></div>
                    </div>
                </div>
                <?php if ($esMiPerfil): ?>
                <a href="editar_perfil.php" class="ml-auto rounded-lg bg-gray-700 px-4 py-2 font-medium text-white transition hover:bg-gray-600">
                    <i class="fa-solid fa-gear"></i> Editar Perfil
                </a>
                <?php endif; ?>
            </div>
            <h2 class="text-xl font-bold mb-4">Mi Watchlist</h2>
            <article class="bg-gray-800 rounded-xl p-5 border border-gray-700 mb-8">
                <div class="grid grid-cols-3 md:grid-cols-6 lg:grid-cols-8 gap-4">
                    <?php if (empty($watchlist)): ?>
                    <p class="text-gray-400 col-span-full text-center">No hay títulos en la watchlist.</p>
                    <?php else: ?>
                    <?php foreach ($watchlist as $item): ?>
                    <a href="titulo.php?id=<?= $item['titulo_id'] ?>" alt="<?= htmlspecialchars($item['nombre_titulo']) ?>" class="group">
                        <img src="assets/img/titulos/poster/<?= $item['imagen'] ?>" alt="<?= htmlspecialchars($item['nombre_titulo']) ?>" class="w-full poster-aspect object-cover rounded-lg">
                    </a>
                    <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </article>
            <h2 class="text-xl font-bold mb-4">Mis Reseñas Recientes</h2>
            <article class="bg-gray-800 rounded-xl p-5 border border-gray-700 mb-8">
                <?php if (empty($reviews)): ?>
                <p class="text-gray-400 col-span-full text-center">No hay reseñas.</p>
                <?php else: ?>
                <?php foreach ($reviews as $item): ?>
                <div class="flex gap-4">
                    <a href="titulo.php?id=<?= $item['titulo_id'] ?>" alt="<?= htmlspecialchars($item['nombre_titulo']) ?>">
                        <img src="assets/img/titulos/poster/<?= $item['imagen'] ?>" alt="<?= htmlspecialchars($item['nombre_titulo']) ?>" class="w-16 h-24 rounded object-cover">
                    </a>
                    <div>
                        <a href="titulo.php?id=<?= $item['titulo_id'] ?>">
                            <h3 class="font-bold text-lg"><?= htmlspecialchars($item['nombre_titulo']) ?> <span class="text-gray-400 text-sm font-normal"><?= DATE('Y', strtotime($item['fecha_lanzamiento'])) ?></span></h3>
                        </a>
                        <div class="text-yellow-400 text-xs mb-2">
                            <?= estrellas($item['calificacion']) ?>
                            <?php if ($item['me_gusta']): ?>
                                <i style="padding-left: 15px;" class="text-red-400 fa-solid fa-heart"></i>
                            <?php endif; ?>
                        </div>
                        <p class="text-gray-300 text-sm italic"><?= htmlspecialchars($item['texto_review']) ?></p>
                        <h4 class="text-gray-400 text-xs mt-2">Reseñado el <?= date('d M Y', strtotime($item['fecha_calificacion'])) ?></h4>
                    </div>
                </div>
                <?php endforeach; ?>
                <?php endif; ?>
            </article>
        </section>
    </main>
    <footer class="bg-gray-900 border-t border-gray-800 py-8 text-center text-gray-500 text-sm">
        <p>&copy; 2026 CinemaScore - Proyecto Fundamentos de Desarrollo Web.</p>
    </footer>
</body>

</html>