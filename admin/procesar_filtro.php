<?php
// Incluir archivo de funciones para conectar a la base de datos
require '../includes/config/database.php';

// Conectar a la base de datos
$db = conectarDB();

// Capturar los datos enviados por el formulario
$fechaInicio = $_POST['fechaInicio'] ?? null;
$fechaFin = $_POST['fechaFin'] ?? null;

// Construir la consulta SQL para usuarios
$sqlUsuarios = "SELECT DATE_FORMAT(registrado, '%c') AS mes, COUNT(*) AS total_usuarios 
                FROM usuarios 
                WHERE registrado BETWEEN '$fechaInicio' AND '$fechaFin' 
                GROUP BY DATE_FORMAT(registrado, '%Y-%m')";
$resultadoUsuarios = mysqli_query($db, $sqlUsuarios);

// Procesar los resultados de la consulta de usuarios
$registros_por_mes = array_fill(0, 12, 0);
while ($fila = mysqli_fetch_assoc($resultadoUsuarios)) {
    $mes = intval($fila['mes']) - 1;
    $registros_por_mes[$mes] = $fila['total_usuarios'];
}

// Construir la consulta SQL para prestamos
$sqlPrestamos = "SELECT DATE_FORMAT(fecha_prestamo, '%c') AS mes, COUNT(*) AS total_prestamos 
                 FROM prestamos 
                 WHERE fecha_prestamo BETWEEN '$fechaInicio' AND '$fechaFin' 
                 GROUP BY DATE_FORMAT(fecha_prestamo, '%Y-%m')";
$resultadoPrestamos = mysqli_query($db, $sqlPrestamos);

// Procesar los resultados de la consulta de prestamos
$prestamos_por_mes = array_fill(0, 12, 0);
while ($fila = mysqli_fetch_assoc($resultadoPrestamos)) {
    $mes = intval($fila['mes']) - 1;
    $prestamos_por_mes[$mes] = $fila['total_prestamos'];
}

// Consulta para alumnos por carrera
$sqlCarreras = "SELECT carreraId, COUNT(*) AS total 
                FROM usuarios 
                GROUP BY carreraId";
$resultadoCarreras = mysqli_query($db, $sqlCarreras);
$alumnosPorCarrera = [];
while ($fila = mysqli_fetch_assoc($resultadoCarreras)) {
    $alumnosPorCarrera[] = ['carreraId' => $fila['carreraId'], 'total' => $fila['total']];
}

// Consulta para prestamos por seccion
$sqlSecciones = "SELECT secciones.nombre_seccion AS seccion, COUNT(*) AS total 
                 FROM prestamos 
                 JOIN libros ON prestamos.Libros_id = libros.id
                 JOIN secciones ON libros.seccionId = secciones.id 
                 WHERE prestamos.fecha_prestamo BETWEEN '$fechaInicio' AND '$fechaFin' 
                 GROUP BY secciones.nombre_seccion";
$resultadoSecciones = mysqli_query($db, $sqlSecciones);
$prestamosPorSeccion = [];
while ($fila = mysqli_fetch_assoc($resultadoSecciones)) {
    $prestamosPorSeccion[] = ['seccion' => $fila['seccion'], 'total' => $fila['total']];
}

// Cerrar la conexión
mysqli_close($db);

// Enviar la respuesta en formato JSON
echo json_encode([
    'usuarios' => $registros_por_mes,
    'prestamos' => $prestamos_por_mes,
    'alumnosPorCarrera' => $alumnosPorCarrera,
    'prestamosPorSeccion' => $prestamosPorSeccion
]);
