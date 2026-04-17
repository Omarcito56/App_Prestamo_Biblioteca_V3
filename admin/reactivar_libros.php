<?php
session_start();
header('Content-Type: application/json');

if (!isset($_SESSION['login']) || $_SESSION['login'] !== true || !isset($_SESSION['rol']) || (int) $_SESSION['rol'] !== 1) {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'No autorizado']);
    exit;
}

require '../includes/config/csrf.php';
if (!verificarTokenCSRF()) {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Token CSRF inválido']);
    exit;
}

require '../includes/config/database.php';
$db = conectarDB();

$query = "UPDATE libros SET status = 'Activo' WHERE status = 'Inactivo' AND cantidad >= 1";
$resultado = mysqli_query($db, $query);

$response = array('success' => $resultado);

header('Content-Type: application/json');
echo json_encode($response);
