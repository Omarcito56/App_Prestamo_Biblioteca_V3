<?php
// Inicializando la sesión
session_start();

// Regresando la sesión a un arreglo vacío
$_SESSION = [];

// Redirigir al usuario
header("Location: iniciar-sesion.php");
