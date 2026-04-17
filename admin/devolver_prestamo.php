<?php
session_start();

// Obtener el nombre del administrador de la sesión
$nombreAdministrador = isset($_SESSION['nombre']) ? $_SESSION['nombre'] : 'Usuario';

require '../includes/config/database.php';
require __DIR__ . '/../vendor/autoload.php';

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;
use Dotenv\Dotenv;

$dotenv = Dotenv::createImmutable(__DIR__ . '/../');
$dotenv->load();


// Establecer cabecera para respuesta JSON
header('Content-Type: application/json');

// Función para enviar correo electrónico
function enviarCorreo($usuarioEmail, $usuarioNombre, $libroTitulo, $libroCodigo, $libroSeccion, $cantidadPrestada, $fechaPrestamo, $fechaDevolucion, $nombreAdministrador)
{
    // Configuración de PHPMailer
    $mail = new PHPMailer(true);

    try {
        // Configuración del servidor SMTP
        $mail->isSMTP();
        $mail->Host = $_ENV['SMTP_HOST'];
        $mail->SMTPAuth = $_ENV['SMTP_AUTH'] === 'true';
        $mail->Username = $_ENV['SMTP_USERNAME'];
        $mail->Password = $_ENV['SMTP_PASSWORD'];
        $mail->Port = $_ENV['SMTP_PORT'];
        $mail->SMTPSecure = $_ENV['SMTP_SECURE'];
        $mail->setFrom($_ENV['SMTP_USERNAME'], $_ENV['SMTP_USERADMIN']);

        // Activar caracteres UTF-8
        $mail->CharSet = 'UTF-8';
        $mail->Encoding = 'base64';

        // Configuración del correo electrónico
        $mail->addAddress($usuarioEmail, $usuarioNombre);
        $mail->isHTML(true);
        $mail->Subject = '📕 Devolución de préstamo';
        $mail->Body = "
            <html>
            <head>
                <style>
                    body {
                        font-family: Arial, sans-serif;
                        font-size: 14px;
                    }
                    .libro-imagen {
                        width: 100px;
                        height: 150px;
                        margin: 10px;
                        border: 1px solid #ddd;
                    }
                    .container {
            display: flex;
            justify-content: space-between;
            gap:25px;
        }
        .logo {
            width: 40%;
            height: auto;
        }
                </style>
            </head>
            <body>
            <div class='container'>
        <img class='logo' src=" . $_ENV['LOGOUT_IMG_URL'] . " alt='Universidad Tecnológica de Tamaulipas Norte'>
        <img class='logo' src=" . $_ENV['LOGOCEIT_IMG_URL'] . " alt='CEIT'>
        </div>
        <h2>Misión cumplida: {$libroTitulo}, devuelto sano y salvo</h2>
        <p>Hola, {$usuarioNombre}</p>
        <p>Tu préstamo del libro <b>{$libroTitulo}</b> ha sido devuelto correctamente.</p>
        <hr>
        <h3>Detalles del préstamo:</h3>
        <p><strong>Código:</strong> {$libroCodigo}</p>
        <p><strong>Sección:</strong> {$libroSeccion}</p>
        <p><strong>Disponibles:</strong> {$cantidadPrestada}</p>
        <p><strong>Fecha de préstamo:</strong> {$fechaPrestamo}</p>
        <p><strong>Fecha de devolución:</strong> {$fechaDevolucion}</p>
        <p><strong>Recibido por:</strong> {$nombreAdministrador}</p>
        
        <div style='background-color: #09a787; color: #fff; font-weight: bold; text-align: center;'>
        <p> © " . date('Y') . " | Universidad Tecnológica de Tamaulipas Norte</p>
        </div>
            </body>
            </html>
        ";

        // Envío del correo electrónico
        $mail->send();
        return true;
    } catch (Exception $e) {
        return $e->getMessage(); // Captura cualquier error de PHPMailer
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Obtener el ID del préstamo desde la solicitud POST
    $prestamoId = $_POST['prestamoId'];

    // Conexión a la base de datos
    $db = conectarDB();

    // Consulta para obtener datos del préstamo
    $consultaPrestamo = "SELECT p.Libros_id, p.cantidad, p.Estudiantes_id, p.fecha_prestamo, p.fecha_devolucion, u.email, u.nombre, u.apellido 
                         FROM prestamos p 
                         INNER JOIN usuarios u ON p.Estudiantes_id = u.id 
                         WHERE p.id = ?";

    // Preparar y ejecutar la consulta
    $stmtPrestamo = $db->prepare($consultaPrestamo);
    $stmtPrestamo->bind_param('i', $prestamoId);
    $stmtPrestamo->execute();
    $resultadoPrestamo = $stmtPrestamo->get_result();

    // Verificar si se encontraron datos del préstamo
    if ($resultadoPrestamo->num_rows === 0) {
        echo json_encode(['success' => false, 'message' => 'No se encontraron datos del préstamo']);
        exit;
    }

    // Obtener datos del préstamo
    $prestamo = $resultadoPrestamo->fetch_assoc();
    $libroId = $prestamo['Libros_id'];
    $cantidadPrestada = $prestamo['cantidad'];
    $usuarioEmail = $prestamo['email'];
    $usuarioNombre = $prestamo['nombre'] . ' ' . $prestamo['apellido'];
    $usuarioNombre = ucwords(strtolower($prestamo['nombre'] . " " . $prestamo['apellido']));
    $fechaPrestamo = date("d-m-Y", strtotime($prestamo['fecha_prestamo']));
    $fechaDevolucion = date("d-m-Y", strtotime($prestamo['fecha_devolucion']));

    // Actualizar el estado del préstamo a 'Devuelto' (status = 2)
    $updatePrestamo = "UPDATE prestamos SET status = '2' WHERE id = ?";
    $stmtUpdatePrestamo = $db->prepare($updatePrestamo);
    $stmtUpdatePrestamo->bind_param('i', $prestamoId);
    $stmtUpdatePrestamo->execute();

    // Actualizar el estado del libro y la cantidad disponible
    $updateLibro = "UPDATE libros SET status = 'Activo', cantidad = cantidad + ? WHERE id = ?";
    $stmtUpdateLibro = $db->prepare($updateLibro);
    $stmtUpdateLibro->bind_param('ii', $cantidadPrestada, $libroId);
    $stmtUpdateLibro->execute();

    // Verificar si se actualizaron correctamente los registros
    if ($stmtUpdatePrestamo->affected_rows > 0 && $stmtUpdateLibro->affected_rows > 0) {
        // Obtener detalles adicionales del libro para el correo electrónico
        $consultaLibro = "SELECT libros.titulo, libros.codigo, secciones.nombre_seccion AS seccion_nombre 
                          FROM libros 
                          INNER JOIN secciones ON libros.seccionId = secciones.id 
                          WHERE libros.id = ?";
        $stmtLibro = $db->prepare($consultaLibro);
        $stmtLibro->bind_param('i', $libroId);
        $stmtLibro->execute();
        $resultadoLibro = $stmtLibro->get_result();

        // Verificar si se encontraron datos del libro
        if ($resultadoLibro->num_rows > 0) {
            $libro = $resultadoLibro->fetch_assoc();
            $libroTitulo = $libro['titulo'];
            $libroCodigo = $libro['codigo'];
            $libroSeccion = $libro['seccion_nombre'];

            // Envío del correo electrónico de confirmación
            $envioCorreo = enviarCorreo($usuarioEmail, $usuarioNombre, $libroTitulo, $libroCodigo, $libroSeccion, $cantidadPrestada, $fechaPrestamo, $fechaDevolucion, $nombreAdministrador);

            if ($envioCorreo === true) {
                echo json_encode(['success' => true, 'message' => 'El préstamo ha sido devuelto correctamente. Se ha enviado un correo electrónico de confirmación.']);
            } else {
                echo json_encode(['success' => true, 'message' => 'El préstamo ha sido devuelto correctamente, pero hubo un error al enviar el correo electrónico.', 'error' => $envioCorreo]);
            }
        } else {
            echo json_encode(['success' => false, 'message' => 'No se encontraron datos del libro para enviar el correo electrónico.']);
        }
    } else {
        echo json_encode(['success' => false, 'message' => 'Error al actualizar el estado del préstamo o el libro.']);
    }

    // Cerrar la conexión a la base de datos
    mysqli_close($db);
    exit;
}
