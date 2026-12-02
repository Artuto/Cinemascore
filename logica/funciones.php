<?php

function generar_csrf_token() {
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }

    $_SESSION['_csrf_token'] = bin2hex(random_bytes(32));
    return $_SESSION['_csrf_token'];
}

function generar_csrf_token_interno() {
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }

    $_SESSION['_csrf_token_interno'] = bin2hex(random_bytes(32));
    return $_SESSION['_csrf_token_interno'];
}

function validar_csrf_token($token) {
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }

    if (isset($_SESSION['_csrf_token']) && hash_equals($_SESSION['_csrf_token'], $token)) {
        unset($_SESSION['_csrf_token']);
        return true;
    }

    return false;
}

function validar_csrf_token_interno($token) {
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }

    if (isset($_SESSION['_csrf_token_interno']) && hash_equals($_SESSION['_csrf_token_interno'], $token)) {
        return true;
    }

    return false;
}

function estrellas($calif) {
    $estrellas = '';
    for ($i = 1; $i <= 5; $i++) {
        if ($calif >= $i) {
            $estrellas .= '<i class="fa-solid fa-star"></i>';
        } elseif ($calif >= $i - 0.5) {
            $estrellas .= '<i class="fa-solid fa-star-half-stroke"></i>';
        } else {
            $estrellas .= '<i class="fa-regular fa-star"></i>';
        }
    }
    return $estrellas;
}

function director_titulo($staff) {
    foreach ($staff as $miembro) {
        if ($miembro['rol'] === 'Director') {
            return htmlspecialchars($miembro['persona'] ?? $miembro['nombre'] ?? '');
        }
    }

    return 'Desconocido';
}

function actores_principales($staff) {
    $actores = [];
    $cont = 0;

    foreach ($staff as $miembro) {
        if ($miembro['rol'] === 'Actor') {
            $actores[] = htmlspecialchars($miembro['persona'] ?? $miembro['nombre'] ?? '');
            $cont++;

            if ($cont >= 15) {
                break;
            }
        }
    }

    return implode(', ', $actores);
}

function color_usuario($nombreUsuario) {
    return substr(md5(strtolower(trim($nombreUsuario))), 0, 6);
}