<?php
require '../logica/funciones.php';
include '../logica/database.php';

session_start();

if (!isset($_SESSION['rol']) || $_SESSION['rol'] !== 'ADMIN') {
    header('Location: ../index.php');
    exit();
}

$stmt = $pdo->query("SELECT * FROM usuario ORDER BY nombre_usuario");
$usuarios = $stmt->fetchAll();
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

        .fila-titulo.seleccionado {
            background-color: rgba(37, 99, 235, 0.18);
            box-shadow: inset 3px 0 0 #3b82f6;
        }
    </style>
</head>

<body class="min-h-screen flex flex-col">
    <?php include '../partes/navegacion.php' ?>
    <main class="flex-grow w-full max-w-7xl mx-auto px-4 py-8 sm:px-6 lg:px-8">
        <header class="mb-6">
            <h1 class="text-3xl font-bold text-white">Administrar usuarios</h1>
            <p class="mt-2 text-gray-400">Selecciona un usuario para editar sus datos o eliminarlo.</p>
        </header>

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

        <div class="grid grid-cols-1 items-start gap-6 lg:grid-cols-3">
            <section class="overflow-hidden rounded-2xl border border-gray-700 bg-gray-800 shadow-xl lg:col-span-2">
                <div class="border-b border-gray-700 px-5 py-4">
                    <h2 class="font-semibold text-white">Lista de usuarios</h2>
                    <p class="mt-1 text-sm text-gray-400"><?= count($usuarios) ?> usuarios</p>
                </div>
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-sm">
                        <thead class="bg-gray-900/70 text-xs uppercase tracking-wide text-gray-400">
                            <tr>
                                <th scope="col" class="px-5 py-3">Usuario</th>
                                <th scope="col" class="px-5 py-3">Correo</th>
                                <th scope="col" class="px-5 py-3">Rol</th>
                                <th scope="col" class="px-5 py-3">Fecha de nacimiento</th>
                                <th scope="col" class="px-5 py-3">Fecha de registro</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-700">
                            <?php if (empty($usuarios)): ?>
                                <tr>
                                    <td colspan="5" class="px-5 py-8 text-center text-gray-400">Todavía no hay usuarios en el sistema (como llegaste aqui??)</td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($usuarios as $usuario): ?>
                                    <?php
                                    $datos = $usuario;
                                    $datos['id_eliminar'] = $usuario['usuario_id'];
                                    $datosJson = json_encode($datos, JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP | JSON_HEX_TAG);
                                    ?>
                                    <tr tabindex="0" data-datos="<?= htmlspecialchars($datosJson, ENT_QUOTES, 'UTF-8') ?>" class="fila-titulo cursor-pointer text-gray-300 transition hover:bg-gray-700/60 focus:outline-none focus:ring-2 focus:ring-inset focus:ring-blue-500">
                                        <td class="whitespace-nowrap px-5 py-3"><?= htmlspecialchars($usuario['nombre_usuario']) ?></td>
                                        <td class="whitespace-nowrap px-5 py-3"><?= htmlspecialchars($usuario['email']) ?></td>
                                        <td class="whitespace-nowrap px-5 py-3"><?= htmlspecialchars($usuario['rol']) ?></td>
                                        <td class="whitespace-nowrap px-5 py-3"><?= htmlspecialchars(date('Y-m-d', strtotime($usuario['fecha_nacimiento']))) ?></td>
                                        <td class="whitespace-nowrap px-5 py-3"><?= htmlspecialchars($usuario['fecha_registro']) ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </section>

            <section class="rounded-2xl border border-gray-700 bg-gray-800 p-5 shadow-xl sm:p-6 lg:col-span-1">
                <form id="formulario-editar" action="../logica/editar_usuario.php" method="POST" enctype="multipart/form-data" class="space-y-5">
                    <input id="_csrf" name="_csrf" type="hidden" required value="<?= htmlspecialchars($csrf_token) ?>">
                    <input id="usuario_id" name="usuario_id" type="hidden" required value="-1">

                    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                        <div class="sm:col-span-2">
                            <label for="nombre_usuario" class="mb-1.5 block text-sm font-medium text-gray-300">Nombre de usuario</label>
                            <input required type="text" id="nombre_usuario" name="nombre_usuario" class="block w-full rounded-lg border border-gray-600 bg-gray-900 px-4 py-2.5 text-white focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-500/40">
                        </div>
                        <div class="sm:col-span-2">
                            <label for="email" class="mb-1.5 block text-sm font-medium text-gray-300">Email</label>
                            <input required type="email" id="email" name="email" class="block w-full rounded-lg border border-gray-600 bg-gray-900 px-4 py-2.5 text-white focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-500/40">
                        </div>
                        <div class="sm:col-span-2">
                            <label for="biografia" class="mb-1.5 block text-sm font-medium text-gray-300">Biografía</label>
                            <textarea id="biografia" name="biografia" rows="4" class="block w-full resize-y rounded-lg border border-gray-600 bg-gray-900 px-4 py-2.5 text-white focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-500/40"></textarea>
                        </div>
                        <div>
                            <label for="ubicacion" class="mb-1.5 block text-sm font-medium text-gray-300">Ubicación</label>
                            <input type="text" id="ubicacion" name="ubicacion" class="block w-full rounded-lg border border-gray-600 bg-gray-900 px-4 py-2.5 text-white focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-500/40">
                        </div>
                        <div>
                            <label for="fecha_nacimiento" class="mb-1.5 block text-sm font-medium text-gray-300">Fecha de nacimiento</label>
                            <input required type="date" id="fecha_nacimiento" name="fecha_nacimiento" class="block w-full rounded-lg border border-gray-600 bg-gray-900 px-4 py-2.5 text-white focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-500/40">
                        </div>
                        <div>
                            <label for="rol" class="mb-1.5 block text-sm font-medium text-gray-300">Rol</label>
                            <select required id="rol" name="rol" class="block w-full rounded-lg border border-gray-600 bg-gray-900 px-4 py-2.5 text-white focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-500/40">
                                <option value="USUARIO">Usuario</option>
                                <option value="ADMIN">Administrador</option>
                            </select>
                        </div>
                    </div>

                    <div class="flex flex-col gap-3 border-t border-gray-700 pt-5 sm:flex-row">
                        <button id="boton-editar" type="submit" class="inline-flex flex-1 items-center justify-center gap-2 rounded-lg bg-blue-600 px-4 py-3 font-semibold text-white transition hover:bg-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-400">
                            <i class="fa-solid fa-floppy-disk"></i>
                            Guardar cambios
                        </button>
                    </div>
                </form>

                <form id="form-eliminar" action="../logica/eliminar_usuario.php" method="POST" class="mt-3">
                    <input name="_csrf" type="hidden" value="<?= htmlspecialchars($csrf_token) ?>">
                    <input id="id_eliminar" name="usuario_id" type="hidden">
                    <button id="boton-eliminar" type="submit" class="inline-flex w-full items-center justify-center gap-2 rounded-lg border border-red-500/50 px-4 py-3 font-semibold text-red-300 transition hover:bg-red-500/10 focus:outline-none focus:ring-2 focus:ring-red-400" onclick="return confirm('¿Eliminar este usuario? Esta acción no se puede deshacer.');">
                        <i class="fa-solid fa-trash"></i>
                        Eliminar usuario
                    </button>
                </form>
            </section>
        </div>
    </main>

    <footer class="bg-gray-900 border-t border-gray-800 py-8 text-center text-gray-500 text-sm">
        <p>&copy; 2026 CinemaScore - Proyecto Fundamentos de Desarrollo Web.</p>
    </footer>
    <script src="../assets/js/selector.js?v=<?= time() ?>"></script>
</body>

</html>