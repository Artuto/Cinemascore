<nav class="bg-gray-800 border-b border-gray-700 sticky top-0 z-50">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="flex items-center justify-between h-16">
            <a href="<?= $_SERVER['HTTP_HOST'] !== 'localhost' ? '' : '/cinemascore' ?>/index.php" class="flex items-center gap-2">
                <i class="fa-solid fa-film text-blue-500 text-2xl"></i>
                <span class="font-bold text-xl tracking-wider text-white">CinemaScore</span>
            </a>
            <div class="hidden md:flex items-baseline space-x-4">
            <?php if (isset($_SESSION['usuario_id'])): ?>
                <?php if (isset($_SESSION['rol']) && $_SESSION['rol'] === 'ADMIN'): ?>
                <a href="<?= $_SERVER['HTTP_HOST'] !== 'localhost' ? '' : '/cinemascore' ?>/admin/index.php" class="px-3 py-2 rounded-md text-sm font-medium text-gray-300 hover:bg-gray-700 hover:text-white">Panel de Administración</a>
                <?php endif; ?>
                <a href="<?= $_SERVER['HTTP_HOST'] !== 'localhost' ? '' : '/cinemascore' ?>/perfil.php?usuario_id=<?= $_SESSION['usuario_id'] ?>" class="px-3 py-2 rounded-md text-sm font-medium text-gray-300 hover:bg-gray-700 hover:text-white">Mi Perfil</a>
                <a href="<?= $_SERVER['HTTP_HOST'] !== 'localhost' ? '' : '/cinemascore' ?>/login.php?cerrar" class="px-3 py-2 rounded-md text-sm font-medium text-gray-300 hover:bg-gray-700 hover:text-white">Cerrar Sesión</a>
            <?php else: ?>
                <a href="<?= $_SERVER['HTTP_HOST'] !== 'localhost' ? '' : '/cinemascore' ?>/registro.php" class="px-3 py-2 rounded-md text-sm font-medium text-gray-300 hover:bg-gray-700 hover:text-white">Registrarse</a>
                <a href="<?= $_SERVER['HTTP_HOST'] !== 'localhost' ? '' : '/cinemascore' ?>/login.php" class="px-3 py-2 rounded-md text-sm font-medium text-gray-300 hover:bg-gray-700 hover:text-white">Iniciar Sesión</a>
            <?php endif; ?>
            </div>
        </div>
    </div>
</nav>
