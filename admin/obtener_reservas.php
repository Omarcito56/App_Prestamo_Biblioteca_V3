<?php
session_start();

if (!isset($_SESSION['login']) || $_SESSION['login'] !== true) {
    http_response_code(403);
    header('Content-Type: application/json');
    echo json_encode(['success' => false, 'message' => 'No autorizado']);
    exit;
}

require '../includes/config/database.php';

try {
    $db = conectarDB();

    // Configurar el encabezado de respuesta para JSON y evitar problemas de cacheo
    header('Content-Type: application/json');
    header('Cache-Control: no-cache, must-revalidate');
    header('Expires: Mon, 26 Jul 1997 05:00:00 GMT');

    // Obtener las reservaciones de la base de datos
    $query = "SELECT reservaciones.id,
    reservaciones.fecha_reservacion AS fecha, 
    reservaciones.cantidad,
    usuarios.nombre AS estudiante, 
    usuarios.apellido,
    usuarios.matricula, 
    usuarios.carreraId, 
    libros.codigo, 
    secciones.color AS color_libro
    FROM reservaciones 
    JOIN usuarios ON reservaciones.Estudiantes_id = usuarios.id 
    JOIN libros ON reservaciones.Libros_id = libros.id 
    JOIN secciones ON libros.seccionId = secciones.id";

    $resultado = mysqli_query($db, $query);

    // Verificar si la consulta se realizó correctamente
    if ($resultado) {
        $reservas = [];
        while ($row = mysqli_fetch_assoc($resultado)) {
            $reservas[] = $row;
        }
        // Devolver las reservaciones como JSON
        echo json_encode($reservas, JSON_UNESCAPED_UNICODE);
    } else {
        // En caso de error, devolver un mensaje de error en formato JSON
        echo json_encode(["error" => "Error al obtener las reservaciones: " . mysqli_error($db)]);
    }
} catch (Exception $e) {
    // En caso de error, devolver un mensaje de error en formato JSON
    echo json_encode(["error" => "Error al cargar las reservas: " . $e->getMessage()]);
}
