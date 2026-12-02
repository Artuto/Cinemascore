<?php
require 'logica/funciones.php';
include 'logica/database.php';

session_start();

if (!isset($_SESSION['usuario_id'])) {
    header('Location: login.php');
    exit();
}

$tituloId = filter_var($_GET['titulo_id'] ?? null, FILTER_VALIDATE_INT);
if (!$tituloId || $tituloId < 1) {
    http_response_code(400);
    exit('El identificador del título no es válido.');
}

$stmt = $pdo->prepare(
    'SELECT titulo_id, nombre_titulo, fecha_lanzamiento, imagen
     FROM titulo
     WHERE titulo_id = :titulo_id'
);
$stmt->execute([':titulo_id' => $tituloId]);
$titulo = $stmt->fetch();

if (!$titulo) {
    http_response_code(404);
    exit('No se encontró el título.');
}

$stmt = $pdo->prepare(
    'SELECT calificacion, texto_review, me_gusta
     FROM Review
     WHERE usuario_id = :usuario_id AND titulo_id = :titulo_id
     ORDER BY review_id DESC
     LIMIT 1'
);
$stmt->execute([
    ':usuario_id' => $_SESSION['usuario_id'],
    ':titulo_id' => $tituloId,
]);
$resenaExistente = $stmt->fetch() ?: null;
$calificacionActual = $resenaExistente ? (int) $resenaExistente['calificacion'] : 0;
$leGustaTitulo = $resenaExistente && (int) $resenaExistente['me_gusta'] === 1;

$csrfToken = generar_csrf_token();
?>

<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Escribir reseña | CinemaScore</title>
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
            <h1 class="text-3xl font-bold text-white"><?= $resenaExistente ? 'Editar reseña' : 'Escribir reseña' ?></h1>
            <p class="mt-2 text-gray-400"><?= $resenaExistente ? 'Actualiza tu opinión sobre este título.' : 'Comparte tu opinión sobre este título.' ?></p>
        </header>

        <?php if (isset($_SESSION['error'])): ?>
            <p role="alert" class="mb-6 flex items-start gap-3 rounded-lg border border-red-500/30 bg-red-500/10 px-4 py-3 text-sm text-red-300">
                <i class="fa-solid fa-circle-exclamation mt-0.5"></i>
                <span><?= htmlspecialchars($_SESSION['error'], ENT_QUOTES, 'UTF-8') ?></span>
            </p>
            <?php unset($_SESSION['error']); ?>
        <?php endif; ?>

        <section class="rounded-2xl border border-gray-700 bg-gray-800 p-5 shadow-xl sm:p-6">
            <div class="mb-6 flex items-center gap-4 border-b border-gray-700 pb-5">
                <img src="assets/img/titulos/poster/<?= rawurlencode(basename($titulo['imagen'])) ?>" alt="Póster de <?= htmlspecialchars($titulo['nombre_titulo'], ENT_QUOTES, 'UTF-8') ?>" class="h-24 w-16 rounded-lg object-cover">
                <div>
                    <h2 class="text-xl font-semibold text-white"><?= htmlspecialchars($titulo['nombre_titulo'], ENT_QUOTES, 'UTF-8') ?></h2>
                    <p class="mt-1 text-sm text-gray-400"><?= htmlspecialchars(date('Y', strtotime($titulo['fecha_lanzamiento'])), ENT_QUOTES, 'UTF-8') ?></p>
                </div>
            </div>

            <form action="logica/crear_review.php" method="POST" class="space-y-6">
                <input type="hidden" name="_csrf" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
                <input type="hidden" name="titulo_id" value="<?= (int) $titulo['titulo_id'] ?>">

                <fieldset>
                    <legend class="mb-2 block text-sm font-medium text-gray-300">Calificación</legend>
                    <p class="mb-3 text-xs text-gray-500">Selecciona de 0 a 5 estrellas. Elige 0 para no asignar calificación.</p>
                    <div class="flex flex-wrap items-center gap-1" role="radiogroup" aria-label="Calificación de 0 a 5">
                        <input class="sr-only peer" type="radio" name="calificacion" id="calificacion-0" value="0" <?= $calificacionActual === 0 ? 'checked' : '' ?>>
                        <label for="calificacion-0" data-rating-label="0" class="cursor-pointer rounded-md px-2 py-1 text-sm text-gray-400 transition hover:bg-gray-700 peer-focus-visible:outline peer-focus-visible:outline-2 peer-focus-visible:outline-blue-500">
                            0
                        </label>
                        <?php for ($calificacion = 1; $calificacion <= 5; $calificacion++): ?>
                            <input class="sr-only peer" type="radio" name="calificacion" id="calificacion-<?= $calificacion ?>" value="<?= $calificacion ?>" <?= $calificacionActual === $calificacion ? 'checked' : '' ?> aria-label="<?= $calificacion ?> <?= $calificacion === 1 ? 'estrella' : 'estrellas' ?>">
                            <label for="calificacion-<?= $calificacion ?>" data-rating-label="<?= $calificacion ?>" class="cursor-pointer rounded-md p-1 text-gray-500 transition hover:bg-gray-700 peer-focus-visible:outline peer-focus-visible:outline-2 peer-focus-visible:outline-blue-500">
                                <i class="fa-regular fa-star" aria-hidden="true"></i>
                            </label>
                        <?php endfor; ?>
                    </div>
                    <p id="calificacion-texto" class="mt-2 text-sm text-gray-400" role="status" aria-live="polite">0 de 5 — sin calificación</p>
                </fieldset>

                <div>
                    <label for="texto_review" class="mb-1.5 block text-sm font-medium text-gray-300">Tu reseña</label>
                    <textarea required maxlength="5000" id="texto_review" name="texto_review" rows="7" placeholder="¿Qué te pareció?" class="block w-full resize-y rounded-lg border border-gray-600 bg-gray-900 px-4 py-3 text-white placeholder-gray-500 focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-500/40"><?= htmlspecialchars($resenaExistente['texto_review'] ?? '', ENT_QUOTES, 'UTF-8') ?></textarea>
                    <p class="mt-1 text-xs text-gray-500">Máximo 5000 caracteres.</p>
                </div>

                <div>
                    <input type="hidden" id="me_gusta" name="me_gusta" value="<?= $leGustaTitulo ? '1' : '0' ?>">
                    <button type="button" id="boton-me-gusta" aria-pressed="<?= $leGustaTitulo ? 'true' : 'false' ?>" class="inline-flex items-center gap-2 rounded-lg border px-4 py-3 font-medium transition hover:border-pink-500 hover:text-pink-300 focus:outline-none focus:ring-2 focus:ring-pink-500 <?= $leGustaTitulo ? 'border-pink-500 bg-pink-500/10 text-pink-300' : 'border-gray-600 text-gray-300' ?>">
                        <i class="<?= $leGustaTitulo ? 'fa-solid' : 'fa-regular' ?> fa-heart" aria-hidden="true"></i>
                        <span>Me gusta este título</span>
                    </button>
                </div>

                <div class="flex flex-col-reverse gap-3 border-t border-gray-700 pt-5 sm:flex-row sm:justify-end">
                    <a href="titulo.php?id=<?= (int) $titulo['titulo_id'] ?>" class="inline-flex items-center justify-center rounded-lg border border-gray-600 px-4 py-3 font-medium text-gray-200 transition hover:bg-gray-700">
                        Cancelar
                    </a>
                    <button type="submit" class="inline-flex items-center justify-center gap-2 rounded-lg bg-blue-600 px-5 py-3 font-semibold text-white transition hover:bg-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-400">
                        <i class="fa-solid fa-paper-plane"></i>
                        <?= $resenaExistente ? 'Actualizar reseña' : 'Publicar reseña' ?>
                    </button>
                </div>
            </form>
        </section>
    </main>
    <footer class="border-t border-gray-800 bg-gray-900 py-8 text-center text-sm text-gray-500">
        <p>&copy; 2026 CinemaScore - Proyecto Fundamentos de Desarrollo Web.</p>
    </footer>
    <script>
        const calificacionRadios = document.querySelectorAll('input[name="calificacion"]');
        const textoCalificacion = document.getElementById('calificacion-texto');

        function actualizarCalificacion(valor) {
            document.querySelectorAll('[data-rating-label]').forEach(etiqueta => {
                const valorEstrella = Number(etiqueta.dataset.ratingLabel);
                const icono = etiqueta.querySelector('i');
                if (!icono) {
                    return;
                }

                const seleccionada = valorEstrella <= valor;
                icono.classList.toggle('fa-solid', seleccionada);
                icono.classList.toggle('fa-regular', !seleccionada);
                etiqueta.classList.toggle('text-yellow-300', seleccionada);
                etiqueta.classList.toggle('text-gray-500', !seleccionada);
            });

            textoCalificacion.textContent = valor === 0
                ? '0 de 5 — sin calificación'
                : `${valor} de 5 estrellas`;
        }

        calificacionRadios.forEach(radio => {
            radio.addEventListener('change', () => actualizarCalificacion(Number(radio.value)));
        });
        actualizarCalificacion(Number(document.querySelector('input[name="calificacion"]:checked').value));

        const botonMeGusta = document.getElementById('boton-me-gusta');
        const campoMeGusta = document.getElementById('me_gusta');
        botonMeGusta.addEventListener('click', () => {
            const activo = campoMeGusta.value !== '1';
            campoMeGusta.value = activo ? '1' : '0';
            botonMeGusta.setAttribute('aria-pressed', String(activo));
            botonMeGusta.classList.toggle('border-pink-500', activo);
            botonMeGusta.classList.toggle('bg-pink-500/10', activo);
            botonMeGusta.classList.toggle('text-pink-300', activo);
            botonMeGusta.querySelector('i').classList.toggle('fa-solid', activo);
            botonMeGusta.querySelector('i').classList.toggle('fa-regular', !activo);
        });
    </script>
</body>

</html>