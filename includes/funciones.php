<?php

require 'app.php';

function incluirTemplate($nombre)
{
    include TEMPLATES_URL . "/{$nombre}.php";
}

/**
 * Función central de autenticación.
 * @param string|null $tipo 'admin' para verificar rol de administrador, null para cualquier usuario autenticado
 */
function estaAutenticado($tipo = null): bool
{
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }

    if (!isset($_SESSION['login']) || $_SESSION['login'] !== true) {
        return false;
    }

    return true;
}

function adminAutenticado(): bool
{
    return estaAutenticado('admin');
}

function usuarioAutenticado(): bool
{
    return estaAutenticado();
}
