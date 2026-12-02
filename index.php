<?php
require 'logica/funciones.php';
include 'logica/database.php';

session_start();

$lanzamientosRecientes = $pdo->query("SELECT *, (SELECT ROUND(AVG(calificacion), 1)
    FROM review WHERE titulo_id = titulo_id) AS promedio_calificacion
    FROM titulo ORDER BY fecha_lanzamiento DESC LIMIT 5")->fetchAll();

$reviewsPopulares = $pdo->query("SELECT R.*, T.nombre_titulo, U.nombre_usuario,
        (SELECT COUNT(*) FROM review_likes WHERE review_id = R.review_id) AS cant_likes
        FROM review R
        INNER JOIN titulo T ON R.titulo_id = T.titulo_id
        INNER JOIN usuario U ON R.usuario_id = U.usuario_id
        LEFT JOIN review_likes RL ON R.review_id = RL.review_id
        ORDER BY cant_likes ASC LIMIT 4"
    )->fetchAll();
?>

<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>CinemaScore</title>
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
            <div class="bg-gradient-to-r from-blue-900 to-gray-800 rounded-2xl p-8 mb-10 shadow-lg text-center md:text-left flex flex-col md:flex-row items-center gap-6">
                <div class="flex-1">
                    <h1 class="text-4xl font-extrabold mb-4 text-white">Descubre, califica y comparte.</h1>
                    <p class="text-lg text-gray-300 mb-6">Únete a la comunidad de CinemaScore. Lleva un registro de las películas y series que has visto, escribe reseñas y encuentra tu próxima historia favorita gracias a otros cinéfilos.</p>
                    <div class="flex gap-4 justify-center md:justify-start">
                        <a href="registrar.php" class="bg-blue-600 hover:bg-blue-500 text-white font-bold py-2 px-6 rounded-lg">Únete ya</a>
                    </div>
                </div>
            </div>

            <h2 id="lanzamientos" class="text-2xl font-bold mb-6 border-b border-gray-700 pb-2">Lanzamientos Recientes</h2>
            <div class="grid grid-cols-2 md:grid-cols-4 lg:grid-cols-5 gap-6 mb-12">
                <?php foreach ($lanzamientosRecientes as $titulo): ?>
                <a href="titulo.php?id=<?= $titulo['titulo_id'] ?>" class="group"><img src="assets/img/titulos/poster/<?= $titulo['imagen'] ?>" alt="<?= htmlspecialchars($titulo['nombre_titulo']) ?>" class="w-full poster-aspect object-cover rounded-xl mb-2 group-hover:scale-105 transition">
                    <h3 class="font-semibold"><?= htmlspecialchars($titulo['nombre_titulo']); ?></h3>
                    <div class="text-sm text-yellow-400"><?= estrellas($titulo['promedio_calificacion']); ?> <span class="text-gray-400">(<?= $titulo['promedio_calificacion'] ?>)</span></div>
                </a>
                <?php endforeach; ?>
            </div>

            <h2 class="text-2xl font-bold mb-6 border-b border-gray-700 pb-2">Reseñas Populares</h2>
            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                <?php foreach ($reviewsPopulares as $review): ?>
                <a href="review.php?id=<?= $review['review_id'] ?>" class="group">
                    <article class="bg-gray-800 p-5 rounded-xl border border-gray-700">
                        <div class="flex justify-between mb-4">
                            <div>
                                <h3 class="font-bold"><?= htmlspecialchars($review['nombre_usuario']); ?></h3>
                                <p class="text-xs text-gray-400">Reseñó <?= htmlspecialchars($review['nombre_titulo']); ?></p>
                            </div><span class="text-yellow-400"><?= estrellas($review['calificacion']); ?></span>
                        </div>
                        <p class="text-gray-300 text-sm italic mb-4"><?= htmlspecialchars($review['texto_review']); ?></p>
                        <div class="text-gray-400 text-xs"><i style="padding-right: 5px;" class="text-red-400 fa-solid fa-heart"></i> <?= $review['cant_likes'] ?> Likes</div>
                    </article>
                </a>
                <?php endforeach; ?>
            </div>
        </section>
    </main>

    <footer class="bg-gray-900 border-t border-gray-800 py-8 text-center text-gray-500 text-sm">
        <p>&copy; 2026 CinemaScore - Proyecto Fundamentos de Desarrollo Web.</p>
    </footer>
</body>

</html>