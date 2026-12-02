<?php
require 'logica/funciones.php';
include 'logica/database.php';

session_start();

$tituloId = $_GET['id'] ?? die('ID de título no proporcionado.');
$stmt = $pdo->prepare(
    <<<END
    SELECT *,
    (SELECT AVG(calificacion) FROM review WHERE titulo_id = T.titulo_id) AS promedio_calificacion
    FROM titulo T WHERE titulo_id = :titulo_id
    END
);
$stmt->execute([':titulo_id' => $tituloId]);
$titulo = $stmt->fetch();

if (!$titulo) {
    die('Título no encontrado.');
}

$stmt = $pdo->prepare("SELECT * FROM Titulo_Staff WHERE titulo_id = :titulo_id");
$stmt->execute([':titulo_id' => $tituloId]);
$staff = $stmt->fetchAll();

$stmt = $pdo->prepare("SELECT nombre_genero FROM Titulo_Genero TG
    INNER JOIN Genero G ON TG.genero_id = G.genero_id
    WHERE TG.titulo_id = :titulo_id");
$stmt->execute([':titulo_id' => $tituloId]);
$generos = $stmt->fetchAll();

$stmt = $pdo->prepare("SELECT * FROM Review WHERE titulo_id = :titulo_id");
$stmt->execute([':titulo_id' => $tituloId]);
$reviews = $stmt->fetchAll();
?>

<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($titulo['nombre_titulo']) ?> | CinemaScore</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        body {
            font-family: 'Inter', sans-serif;
            background-color: #111827;
            color: #f3f4f6;
        }

        .banner-aspect {
            aspect-ratio: 16 / 5;
        }
    </style>
</head>

<body class="min-h-screen flex flex-col">
    <?php include 'partes/navegacion.php' ?>
    <main class="flex-grow w-full max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
        <section>
            <div class="w-full bg-gray-800 rounded-t-2xl overflow-hidden relative banner-aspect">
                <img src="assets/img/titulos/banner/<?= $titulo['imagen'] ?>" alt="Banner de <?= htmlspecialchars($titulo['nombre_titulo']) ?>" class="w-full h-full object-cover opacity-60">
            </div>
            <div class="px-6 md:px-10 -mt-20 md:-mt-32 relative z-10 flex flex-col md:flex-row gap-8 mb-12">
                <div class="w-40 md:w-64 flex-shrink-0"><img src="assets/img/titulos/poster/<?= $titulo['imagen'] ?>" alt="<?= htmlspecialchars($titulo['nombre_titulo']) ?>" alt="Poster de <?= htmlspecialchars($titulo['nombre_titulo']) ?>" class="w-full rounded-xl shadow-2xl border-4 border-gray-900"></div>
                <div class="flex-1 pt-4 md:pt-36">
                    <h1 class="text-4xl md:text-5xl font-bold text-white mb-2"><?= htmlspecialchars($titulo['nombre_titulo']) ?> <span class="text-2xl text-gray-400 font-normal">(<?= DATE('Y', strtotime($titulo['fecha_lanzamiento'])) ?>)</span></h1>
                    <div class="flex flex-wrap items-center gap-4 text-sm text-gray-300 mb-6"><span class="bg-gray-800 border border-gray-600 px-2 py-1 rounded"><?= htmlspecialchars(implode(', ', array_column($generos, 'nombre_genero'))) ?></span><span><?= htmlspecialchars($titulo['duracion']) ?> min</span><span>Dirigido por <strong><?= director_titulo($staff) ?></strong></span></div>
                    <div class="flex flex-wrap items-center gap-6 mb-8 bg-gray-800/50 p-4 rounded-xl border border-gray-700 max-w-md">
                        <div class="text-center border-r border-gray-600 pr-6">
                            <div class="text-3xl font-bold"><?= $titulo['promedio_calificacion'] ?></div>
                            <div class="text-yellow-400 text-xs"><?= estrellas($titulo['promedio_calificacion']) ?></div>
                            <div class="text-xs text-gray-400 mt-1"><?= count($reviews); ?> reseñas</div>
                        </div><button class="bg-blue-600 hover:bg-blue-500 text-white font-semibold py-2 px-6 rounded-lg"><i class="fa-solid fa-pen"></i> Escribir Reseña</button><button class="text-gray-400 hover:text-white text-xl" title="Añadir a Watchlist"><i class="fa-solid fa-bookmark"></i></button>
                    </div>
                    <h2 class="text-lg font-bold text-gray-200 mb-2">Sinopsis</h2>
                    <p class="text-gray-400 text-sm leading-relaxed mb-6"><?= htmlspecialchars($titulo['sinopsis']) ?></p>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 text-sm">
                        <div><span class="text-gray-500 block">Actores Principales</span><span class="text-gray-300"><?= actores_principales($staff) ?></span></div>
                        <div><span class="text-gray-500 block">Productora</span><span class="text-gray-300"><?= htmlspecialchars($titulo['productora']) ?></span></div>
                        <div><span class="text-gray-500 block">Distribuidora</span><span class="text-gray-300"><?= htmlspecialchars($titulo['distribuidora']) ?></span></div>
                    </div>
                </div>
            </div>
            <div class="border-t border-gray-800 pt-8">
                <h2 class="text-2xl font-bold mb-6">Reseñas de Usuarios</h2>
                <div class="space-y-6">
                    <?php if (empty($reviews)): ?>
                    <p class="text-gray-400 text-sm">No hay reseñas aún.</p>
                    <?php else: ?>
                    <?php foreach ($reviews as $review): ?>
                    <a href="review.php?id=<?= $review['review_id'] ?>" class="group">
                        <article class="bg-gray-800 p-6 rounded-xl border border-gray-700">
                            <div class="flex justify-between items-start mb-4">
                                <div class="flex items-center gap-3">
                                    <div>
                                        <h3 class="font-bold"><?= htmlspecialchars($review['nombre_usuario']) ?></h3>
                                        <div class="text-yellow-400 text-xs"><?= estrellas($review['calificacion']) ?></div>
                                    </div>
                                </div><span class="text-xs text-gray-500">Hace <?= $review['fecha_calificacion'] ?></span>
                            </div>
                            <p class="text-gray-300 text-sm mb-4 leading-relaxed"><?= htmlspecialchars($review['texto_review']) ?></p>
                            <div class="text-gray-400 text-sm">♥ <?= $review['cant_likes'] ?></div>
                        </article>
                    </a>
                    <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div>
        </section>
    </main>
    <footer class="bg-gray-900 border-t border-gray-800 py-8 text-center text-gray-500 text-sm">
        <p>&copy; 2026 CinemaScore - Proyecto Fundamentos de Desarrollo Web.</p>
    </footer>
</body>

</html>