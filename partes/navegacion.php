<?php $rutaBase = ($_SERVER['HTTP_HOST'] ?? '') === 'localhost' ? '/cinemascore' : ''; ?>
<nav class="sticky top-0 z-50 border-b border-gray-700 bg-gray-800">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="flex items-center justify-between h-16">
            <a href="<?= $rutaBase ?>/index.php" class="flex items-center gap-2">
                <i class="fa-solid fa-film text-blue-500 text-2xl"></i>
                <span class="font-bold text-xl tracking-wider text-white">CinemaScore</span>
            </a>
            <div class="flex items-center gap-2">
                <div class="hidden md:flex items-baseline space-x-4">
            <?php if (isset($_SESSION['usuario_id'])): ?>
                <?php if (isset($_SESSION['rol']) && $_SESSION['rol'] === 'ADMIN'): ?>
                <a href="<?= $rutaBase ?>/admin/index.php" class="px-3 py-2 rounded-md text-sm font-medium text-gray-300 hover:bg-gray-700 hover:text-white">Panel de Administración</a>
                <?php endif; ?>
                <a href="<?= $rutaBase ?>/perfil.php?usuario_id=<?= (int) $_SESSION['usuario_id'] ?>" class="px-3 py-2 rounded-md text-sm font-medium text-gray-300 hover:bg-gray-700 hover:text-white">Mi Perfil</a>
                <a href="<?= $rutaBase ?>/login.php?cerrar" class="px-3 py-2 rounded-md text-sm font-medium text-gray-300 hover:bg-gray-700 hover:text-white">Cerrar Sesión</a>
            <?php else: ?>
                <a href="<?= $rutaBase ?>/registro.php" class="px-3 py-2 rounded-md text-sm font-medium text-gray-300 hover:bg-gray-700 hover:text-white">Registrarse</a>
                <a href="<?= $rutaBase ?>/login.php" class="px-3 py-2 rounded-md text-sm font-medium text-gray-300 hover:bg-gray-700 hover:text-white">Iniciar Sesión</a>
            <?php endif; ?>
                </div>
                <button type="button" id="abrir-busqueda" class="rounded-md px-3 py-2 text-gray-300 transition hover:bg-gray-700 hover:text-white focus:outline-none focus:ring-2 focus:ring-blue-500" aria-label="Buscar títulos">
                    <i class="fa-solid fa-magnifying-glass"></i>
                </button>
            </div>
        </div>
    </div>
</nav>

<dialog id="dialogo-busqueda" class="w-[calc(100%-2rem)] max-w-lg rounded-2xl border border-gray-700 bg-gray-800 p-0 text-gray-100 shadow-2xl backdrop:bg-gray-950/80">
    <div class="flex items-center justify-between border-b border-gray-700 px-5 py-4">
        <h2 id="titulo-dialogo-busqueda" class="text-lg font-semibold text-white">Buscar títulos</h2>
        <button type="button" id="cerrar-busqueda" class="rounded-md px-3 py-2 text-gray-400 transition hover:bg-gray-700 hover:text-white" aria-label="Cerrar búsqueda">
            <i class="fa-solid fa-xmark"></i>
        </button>
    </div>
    <form action="<?= $rutaBase ?>/busqueda.php" method="GET" class="space-y-4 p-5">
        <label for="consulta-titulos" class="block text-sm text-gray-300">Escribe el nombre de la película o serie</label>
        <div class="flex gap-2">
            <input id="consulta-titulos" name="q" type="search" maxlength="120" required autofocus placeholder="Ej. Interstellar" class="min-w-0 flex-1 rounded-lg border border-gray-600 bg-gray-900 px-4 py-3 text-white placeholder-gray-500 focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-500/40">
            <button type="submit" class="inline-flex items-center gap-2 rounded-lg bg-blue-600 px-4 py-3 font-semibold text-white transition hover:bg-blue-500">
                <i class="fa-solid fa-magnifying-glass"></i>
                Buscar
            </button>
        </div>
    </form>
</dialog>

<script>
    const dialogoBusqueda = document.getElementById('dialogo-busqueda');
    const botonAbrirBusqueda = document.getElementById('abrir-busqueda');
    const campoBusqueda = document.getElementById('consulta-titulos');

    botonAbrirBusqueda.addEventListener('click', () => {
        dialogoBusqueda.showModal();
        campoBusqueda.focus();
    });
    document.getElementById('cerrar-busqueda').addEventListener('click', () => dialogoBusqueda.close());
    dialogoBusqueda.addEventListener('click', evento => {
        if (evento.target === dialogoBusqueda) {
            dialogoBusqueda.close();
        }
    });
</script>
