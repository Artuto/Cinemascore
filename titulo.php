<?php
require 'logica/funciones.php';
include 'logica/database.php';

session_start();

$tituloId = $_GET['id'] ?? die('ID de título no proporcionado.');
$stmt = $pdo->prepare("SELECT *,
    (SELECT ROUND(AVG(calificacion), 1) FROM review WHERE titulo_id = T.titulo_id) AS promedio_calificacion
    FROM titulo T WHERE titulo_id = :titulo_id"
);
$stmt->execute([':titulo_id' => $tituloId]);
$titulo = $stmt->fetch();

if (!$titulo) {
    die('Título no encontrado.');
}

$stmt = $pdo->prepare("SELECT rol, persona FROM Titulo_Staff WHERE titulo_id = :titulo_id ORDER BY rol, persona");
$stmt->execute([':titulo_id' => $tituloId]);
$staff = $stmt->fetchAll();

$stmt = $pdo->prepare("SELECT nombre_genero FROM Titulo_Genero TG
    INNER JOIN Genero G ON TG.genero_id = G.genero_id
    WHERE TG.titulo_id = :titulo_id");
$stmt->execute([':titulo_id' => $tituloId]);
$generos = $stmt->fetchAll();

$stmt = $pdo->prepare("SELECT R.*, U.nombre_usuario,
    (SELECT COUNT(*) FROM Review_Likes WHERE review_id = R.review_id) AS cant_likes,
    EXISTS (
        SELECT 1 FROM Review_Likes
        WHERE review_id = R.review_id AND usuario_id = :usuario_like_id
    ) AS usuario_dio_like
    FROM Review R
    INNER JOIN usuario U ON U.usuario_id = R.usuario_id
    WHERE R.titulo_id = :titulo_id
    ORDER BY cant_likes DESC");
$stmt->execute([
    ':titulo_id' => $tituloId,
    ':usuario_like_id' => $_SESSION['usuario_id'] ?? 0,
]);
$reviews = $stmt->fetchAll();

$reviewPropia = false;
if (isset($_SESSION['usuario_id'])) {
    foreach ($reviews as $review) {
        if ((int) $review['usuario_id'] === (int) $_SESSION['usuario_id']) {
            $reviewPropia = true;
            break;
        }
    }
}

if (isset($_SESSION['usuario_id'])) {
    $stmt = $pdo->prepare("SELECT 1 FROM Watchlist WHERE usuario_id = :usuario_id AND titulo_id = :titulo_id");
    $stmt->execute([':titulo_id' => $tituloId,
        ':usuario_id' => $_SESSION['usuario_id']]);
    $watchlistStatus = $stmt->fetchColumn();
} else {
    $watchlistStatus = false;
}

$csrf_token = generar_csrf_token_interno();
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
                <span><?= htmlspecialchars($_SESSION['exito']) ?></span>
            </p>
            <?php unset($_SESSION['exito']); ?>
        <?php endif; ?>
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
                        </div>
                        <?php if (isset($_SESSION['usuario_id'])): ?>
                        <a href="escribir_review.php?titulo_id=<?= $titulo['titulo_id'] ?>" class="text-white no-underline">
                            <button class="bg-blue-600 hover:bg-blue-500 text-white font-semibold py-2 px-6 rounded-lg">
                            <i class="fa-solid fa-pen"></i> <?= $reviewPropia ? 'Editar Reseña' : 'Escribir Reseña' ?>
                            </button>
                        </a>
                        <button id="watchlist-btn" class="text-gray-400 hover:text-white text-xl" title="Añadir a Watchlist">
                            <i class="<?= $watchlistStatus ? 'fa-solid' : 'fa-regular' ?> fa-bookmark"></i>
                        </button>
                        <?php else: ?>
                        <a href="login.php" class="text-white no-underline">
                            <button class="bg-blue-600 hover:bg-blue-500 text-white font-semibold py-2 px-6 rounded-lg">
                                <i class="fa-solid fa-pen"></i> Únete para escribir reseñas
                            </button>
                        </a>
                        <?php endif; ?>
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
                <div role="tablist" aria-label="Reseñas y créditos" class="mb-6 flex gap-6 border-b border-gray-700">
                    <button type="button" id="tab-resenas" role="tab" aria-controls="panel-resenas" aria-selected="true" tabindex="0" data-tab="resenas" class="border-b-2 border-blue-500 px-1 pb-3 text-sm font-semibold text-blue-400">
                        Reseñas (<?= count($reviews) ?>)
                    </button>
                    <button type="button" id="tab-creditos" role="tab" aria-controls="panel-creditos" aria-selected="false" tabindex="-1" data-tab="creditos" class="border-b-2 border-transparent px-1 pb-3 text-sm font-semibold text-gray-400 transition hover:text-white">
                        Créditos (<?= count($staff) ?>)
                    </button>
                </div>

                <section id="panel-resenas" role="tabpanel" aria-labelledby="tab-resenas" data-tab-panel="resenas">
                    <h2 class="mb-6 text-2xl font-bold">Reseñas de Usuarios</h2>
                    <div class="space-y-6">
                        <?php if (empty($reviews)): ?>
                            <p class="text-sm text-gray-400">No hay reseñas aún.</p>
                        <?php else: ?>
                            <?php foreach ($reviews as $review): ?>
                            <article class="rounded-xl border border-gray-700 bg-gray-800 p-6">
                                <div class="mb-4 flex items-start justify-between">
                                    <div>
                                        <h3 class="font-bold"><?= htmlspecialchars($review['nombre_usuario']) ?></h3>
                                        <div class="text-xs text-yellow-400"><?= estrellas($review['calificacion']) ?></div>
                                    </div>
                                    <span class="text-xs text-gray-500">Hace <?= htmlspecialchars($review['fecha_calificacion']) ?></span>
                                </div>
                                <p class="italic mb-4 text-sm leading-relaxed text-gray-300"><?= htmlspecialchars($review['texto_review']) ?></p>
                                <?php if (isset($_SESSION['usuario_id'])): ?>
                                <form action="logica/actualizar_like_review.php" method="POST" class="mt-4">
                                    <input type="hidden" name="_csrf" value="<?= htmlspecialchars($csrf_token, ENT_QUOTES, 'UTF-8') ?>">
                                    <input type="hidden" name="review_id" value="<?= (int) $review['review_id'] ?>">
                                    <input type="hidden" name="origen" value="titulo">
                                    <input type="hidden" name="titulo_id" value="<?= (int) $titulo['titulo_id'] ?>">
                                    <button type="submit" aria-pressed="<?= $review['usuario_dio_like'] ? 'true' : 'false' ?>" class="inline-flex items-center gap-2 rounded-lg px-3 py-2 text-sm transition <?= $review['usuario_dio_like'] ? 'bg-red-500/10 text-red-300 hover:bg-red-500/20' : 'text-gray-400 hover:bg-gray-700 hover:text-red-300' ?>">
                                        <i class="<?= $review['usuario_dio_like'] ? 'fa-solid' : 'fa-regular' ?> fa-heart" aria-hidden="true"></i>
                                        <?= $review['usuario_dio_like'] ? 'Te gusta' : 'Me gusta' ?>
                                        <span><?= (int) $review['cant_likes'] ?></span>
                                    </button>
                                </form>
                                <?php else: ?>
                                <a class="mt-4 inline-flex items-center gap-2 text-sm text-gray-400 transition hover:text-red-300">
                                    <i class="fa-regular fa-heart" aria-hidden="true"></i>
                                    <span><?= (int) $review['cant_likes'] ?></span>
                                </a>
                                <?php endif; ?>
                            </article>
                            <?php if (isset($_SESSION['usuario_id']) && (($_SESSION['rol'] ?? '') === 'ADMIN' || (int) $review['usuario_id'] === (int) $_SESSION['usuario_id'])): ?>
                                <form action="logica/eliminar_review.php" method="POST" class="mt-2 text-right" onsubmit="return confirm('¿Eliminar esta reseña? Esta acción no se puede deshacer.');">
                                    <input type="hidden" name="_csrf" value="<?= htmlspecialchars($csrf_token, ENT_QUOTES, 'UTF-8') ?>">
                                    <input type="hidden" name="review_id" value="<?= (int) $review['review_id'] ?>">
                                    <input type="hidden" name="origen" value="titulo">
                                    <input type="hidden" name="titulo_id" value="<?= (int) $titulo['titulo_id'] ?>">
                                    <button type="submit" class="inline-flex items-center gap-2 rounded-lg border border-red-500/50 px-3 py-2 text-sm font-medium text-red-300 transition hover:bg-red-500/10">
                                        <i class="fa-solid fa-trash" aria-hidden="true"></i>
                                        Eliminar reseña
                                    </button>
                                </form>
                            <?php endif; ?>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>
                </section>

                <section id="panel-creditos" role="tabpanel" aria-labelledby="tab-creditos" data-tab-panel="creditos" hidden>
                    <h2 class="mb-6 text-2xl font-bold">Créditos</h2>
                    <?php if (empty($staff)): ?>
                        <p class="text-sm text-gray-400">No hay créditos registrados para este título.</p>
                    <?php else: ?>
                        <ul class="grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-3">
                            <?php foreach ($staff as $miembro): ?>
                                <li class="rounded-xl border border-gray-700 bg-gray-800 p-4">
                                    <span class="mb-1 block text-xs font-semibold uppercase tracking-wide text-blue-400"><?= htmlspecialchars($miembro['rol']) ?></span>
                                    <span class="text-sm text-gray-200"><?= htmlspecialchars($miembro['persona']) ?></span>
                                </li>
                            <?php endforeach; ?>
                        </ul>
                    <?php endif; ?>
                </section>
            </div>
        </section>
    </main>
    <footer class="bg-gray-900 border-t border-gray-800 py-8 text-center text-gray-500 text-sm">
        <p>&copy; 2026 CinemaScore - Proyecto Fundamentos de Desarrollo Web.</p>
    </footer>
    <script src="assets/js/tabs.js?v=<?= time() ?>"></script>
    <script>
        const watchlistBtn = document.getElementById('watchlist-btn');
        if (watchlistBtn) {
            const icon = watchlistBtn.querySelector('i');
            watchlistBtn.addEventListener('click', () => {
                icon.classList.remove('fa-regular', 'fa-solid', 'fa-bookmark');
                icon.classList.add('fa-solid', 'fa-spinner');
                watchlistBtn.disabled = true;
                fetch('logica/actualizar_watchlist.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json'
                    },
                    body: JSON.stringify({
                            titulo_id: <?= $tituloId ?>,
                            _csrf: "<?= htmlspecialchars($csrf_token) ?>"
                        })
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        if (data.in_watchlist) {
                            icon.classList.remove('fa-regular');
                            icon.classList.add('fa-solid');
                        } else {
                            icon.classList.remove('fa-solid');
                            icon.classList.add('fa-regular');
                        }
                    } else {
                        alert('Error al actualizar la watchlist.');
                    }
                })
                .catch(error => console.error('Error:', error))
                .finally(() => {
                    watchlistBtn.disabled = false;
                    icon.classList.add('fa-bookmark');
                    icon.classList.remove('fa-spinner');
                });
            });
        }
    </script>
</body>

</html>