<?php
session_start();

require '../includes/config/database.php';
require '../vendor/autoload.php';

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;
use Dotenv\Dotenv;

$dotenv = Dotenv::createImmutable(__DIR__ . '/../');
$dotenv->load();

$db = conectarDB();

// Obtener el nombre del administrador de la sesión
$nombreAdministrador = isset($_SESSION['nombre']) ? $_SESSION['nombre'] : 'Usuario';

$data = json_decode(file_get_contents("php://input"), true);
$id = $data['id'] ?? '';

function enviarCorreo($email, $usuario, $codigoLibro, $tituloLibro, $seccionLibro, $fechaPrestamo, $fechaDevolucion, $nombreAdministrador, $cantidad)
{
    $mail = new PHPMailer(true);

    try {
        // Configuración del servidor de correo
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

        // Remitente y destinatario
        $mail->addAddress($email, $usuario);

        // Contenido del correo
        $mail->isHTML(true);
        $mail->Subject = '¡✅Entregado!';
        $mail->Body = "
            <html>
            <head>
                <title>¡Libro entregado!</title>
                <style>
                    body {
                        font-family: Arial, sans-serif;
                    }
                    .footer {
                        background-color: #09a787;
                        color: #fff;
                        font-weight: bold;
                        text-align: center;
                    }
                    .container {
                        display: flex;
                        justify-content: space-between;
                        gap: 25px;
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
                <h2>¡Libro entregado!</h2>
                <p>Hola, {$usuario}</p>
                <p>Tu libro a préstamo ha sido entregado. A continuación, encontrarás los detalles del préstamo:</p>
                <hr>
                <h3>Detalles del préstamo:</h3>
                <div class='prestamo-details'>
                    <p><strong>Código:</strong> {$codigoLibro}</p>
                    <p><strong>Disponibles:</strong> {$cantidad}</p>
                    <p><strong>Título:</strong> {$tituloLibro}</p>
                    <p><strong>Sección:</strong> {$seccionLibro}</p>
                    <p><strong>Fecha de préstamo:</strong> {$fechaPrestamo}</p>
                    <p><strong>Fecha de devolución:</strong> {$fechaDevolucion}</p>
                    <p><strong>Entregado por:</strong> {$nombreAdministrador}</p>
                </div>
                <div class='footer'>
                    <p> © " . date('Y') . " | Universidad Tecnológica de Tamaulipas Norte</p>
                </div>
            </body>
            </html>
        ";

        $mail->send();
        return true;
    } catch (Exception $e) {
        return "El correo no pudo ser enviado. Error de Mailer: {$mail->ErrorInfo}";
    }
}

if ($id) {
    // Obtener información de la reservación
    $query_reservacion = "SELECT Estudiantes_id, Libros_id, cantidad FROM reservaciones WHERE id = ?";
    $stmtRes = $db->prepare($query_reservacion);
    $stmtRes->bind_param('i', $id);
    $stmtRes->execute();
    $resultado = $stmtRes->get_result();

    if ($resultado && mysqli_num_rows($resultado) > 0) {
        $reservacion = mysqli_fetch_assoc($resultado);
        $estudiante_id = $reservacion['Estudiantes_id'];
        $libro_id = $reservacion['Libros_id'];
        $cantidad = $reservacion['cantidad'];
        $fecha_prestamo = new DateTime();

        // Calcular fecha de devolución considerando solo días hábiles
        $dias_a_sumar = 3;
        while ($dias_a_sumar > 0) {
            $fecha_prestamo->modify('+1 day');
            if ($fecha_prestamo->format('N') < 6) { // 1 (lunes) a 5 (viernes)
                $dias_a_sumar--;
            }
        }
        $fecha_devolucion = $fecha_prestamo->format('Y-m-d H:i:s');

        // Insertar en la tabla de préstamos
        $query_insert_prestamo = "INSERT INTO prestamos (Estudiantes_id, Libros_id, fecha_prestamo, cantidad, fecha_devolucion, status, entregado)
                                  VALUES (?, ?, NOW(), ?, ?, '1', ?)";
        $stmtInsert = $db->prepare($query_insert_prestamo);
        $stmtInsert->bind_param('iiiss', $estudiante_id, $libro_id, $cantidad, $fecha_devolucion, $nombreAdministrador);
        $resultado_insert_prestamo = $stmtInsert->execute();

        if ($resultado_insert_prestamo) {
            // Actualizar la cantidad de libros disponibles
            $update_query = "UPDATE libros 
                             SET cantidad = cantidad - ?, 
                                 status = IF((cantidad - ?) <= 0, 'Inactivo', 'Activo')
                             WHERE id = ?";
            $stmtUpdate = $db->prepare($update_query);
            $stmtUpdate->bind_param('iii', $cantidad, $cantidad, $libro_id);
            $stmtUpdate->execute();

            // Eliminar la reserva de la tabla de reservaciones
            $delete_query = "DELETE FROM reservaciones WHERE id = ?";
            $stmtDelete = $db->prepare($delete_query);
            $stmtDelete->bind_param('i', $id);
            $resultado_delete = $stmtDelete->execute();

            if ($resultado_delete) {
                // Obtener detalles del préstamo para el correo electrónico
                $select_query = "SELECT e.email, e.nombre, e.apellido, l.codigo AS codigoLibro, l.titulo AS tituloLibro, s.nombre_seccion AS seccionLibro, p.fecha_prestamo, p.fecha_devolucion, p.cantidad
                                 FROM prestamos p
                                 JOIN usuarios e ON p.Estudiantes_id = e.id
                                 JOIN libros l ON p.Libros_id = l.id
                                 JOIN secciones s ON l.seccionId = s.id
                                 WHERE p.id = (SELECT id FROM prestamos ORDER BY id DESC LIMIT 1)";

                $result = mysqli_query($db, $select_query);

                if ($result && mysqli_num_rows($result) > 0) {
                    $prestamo = mysqli_fetch_assoc($result);

                    $email = $prestamo['email'];
                    $usuario = ucwords(strtolower($prestamo['nombre'] . " " . $prestamo['apellido']));
                    $codigoLibro = $prestamo['codigoLibro'];
                    $tituloLibro = $prestamo['tituloLibro'];
                    $seccionLibro = $prestamo['seccionLibro'];
                    $fechaPrestamo = date_format(date_create($prestamo['fecha_prestamo']), 'd-m-Y');
                    $fechaDevolucion = date_format(date_create($prestamo['fecha_devolucion']), 'd-m-Y');
                    $cantidad = $prestamo['cantidad'];

                    // Enviar correo electrónico
                    $envioCorreo = enviarCorreo($email, $usuario, $codigoLibro, $tituloLibro, $seccionLibro, $fechaPrestamo, $fechaDevolucion, $nombreAdministrador, $cantidad);

                    if ($envioCorreo === true) {
                        echo json_encode(['success' => true, 'message' => 'Préstamo autorizado, correo enviado y reserva eliminada.']);
                    } else {
                        echo json_encode(['success' => false, 'error' => $envioCorreo]);
                    }
                } else {
                    echo json_encode(['success' => false, 'error' => 'No se encontraron detalles del préstamo después de la eliminación de la reserva.']);
                }
            } else {
                echo json_encode(['success' => false, 'error' => 'Error al eliminar la reserva.']);
            }
        } else {
            echo json_encode(['success' => false, 'error' => 'Error al autorizar el préstamo.']);
        }
    } else {
        echo json_encode(['success' => false, 'error' => 'No se encontró la reservación.']);
    }
} else {
    echo json_encode(['success' => false, 'error' => 'ID de reservación no proporcionado.']);
}
