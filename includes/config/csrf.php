<?php

/**
 * Funciones de protección CSRF para formularios y peticiones AJAX
 */

/**
 * Genera un token CSRF y lo almacena en la sesión.
 * Devuelve el input hidden HTML listo para insertar en formularios.
 */
function generarTokenCSRF(): string
{
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }

    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }

    return '<input type="hidden" name="csrf_token" value="' . $_SESSION['csrf_token'] . '">';
}

/**
 * Obtiene el token CSRF actual (para usar en meta tags o JS).
 */
function obtenerTokenCSRF(): string
{
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }

    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }

    return $_SESSION['csrf_token'];
}

/**
 * Verifica que el token CSRF enviado sea válido.
 * Funciona tanto para formularios POST como para peticiones AJAX con header X-CSRF-Token.
 * 
 * @return bool true si el token es válido
 */
function verificarTokenCSRF(): bool
{
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }

    // Obtener token del POST o del header AJAX
    $tokenEnviado = $_POST['csrf_token'] ?? '';

    if (empty($tokenEnviado)) {
        // Intentar obtener del header (para peticiones AJAX)
        $tokenEnviado = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';
    }

    if (empty($tokenEnviado) || empty($_SESSION['csrf_token'])) {
        return false;
    }

    return hash_equals($_SESSION['csrf_token'], $tokenEnviado);
}
