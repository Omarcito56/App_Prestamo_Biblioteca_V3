<?php
session_start();

if (!isset($_SESSION['login']) || $_SESSION['login'] !== true) {
    http_response_code(403);
    header('Content-Type: application/json');
    echo json_encode(['success' => false, 'message' => 'No autorizado']);
    exit;
}

require '../includes/config/database.php';
$db = conectarDB();

// Consulta para contar el número total de usuarios
$countQueryUsuarios = "SELECT COUNT(*) AS total_usuarios FROM usuarios WHERE usuarios.estatus = 1";
$resultadoCountUsuarios = mysqli_query($db, $countQueryUsuarios);
$totalUsuarios = mysqli_fetch_assoc($resultadoCountUsuarios)['total_usuarios'];

// Devolver el número total de usuarios en formato JSON
echo json_encode(['total_usuarios' => $totalUsuarios]);

// Cerrar la conexión de la base de datos
mysqli_close($db);
