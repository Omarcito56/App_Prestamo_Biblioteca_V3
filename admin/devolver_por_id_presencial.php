<?php
session_start();

header('Content-Type: application/json');

require '../includes/config/database.php';
require __DIR__ . '/../vendor/autoload.php';

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;
use Dotenv\Dotenv;

// Cargar variables de entorno
$dotenv = Dotenv::createImmutable(__DIR__ . '/../');
$dotenv->load();

// Verificar autenticación
if (!isset($_SESSION['login'])) {
    echo json_encode(['success' => false, 'message' => 'No autorizado']);
    exit;
}

$nombreAdministrador = $_SESSION['nombre'] ?? 'Sistema';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $libroEscaneadoId = $_POST['libro_id'] ?? '';

    if (empty($libroEscaneadoId) || !is_numeric($libroEscaneadoId)) {
        echo json_encode(['success' => false, 'message' => 'ID de libro escaneado inválido.']);
        exit;
    }

    $db = conectarDB();

    // 1. Obtener la información real del libro escaneado por su ID único (Primary Key)
    $queryLibro = "SELECT l.codigo, l.seccionId, l.titulo, s.nombre_seccion 
                   FROM libros l 
                   JOIN secciones s ON l.seccionId = s.id 
                   WHERE l.id = ?";
    $stmtLibro = $db->prepare($queryLibro);
    $stmtLibro->bind_param('i', $libroEscaneadoId);
    $stmtLibro->execute();
    $resultLibro = $stmtLibro->get_result();

    if ($resultLibro->num_rows === 0) {
        echo json_encode(['success' => false, 'message' => 'El ID escaneado no pertenece a ningún libro registrado en el sistema.']);
        mysqli_close($db);
        exit;
    }

    $libroInfo = $resultLibro->fetch_assoc();
    $codigoLibro = $libroInfo['codigo'];
    $seccionId = $libroInfo['seccionId'];
    $tituloLibro = $libroInfo['titulo'];
    $nombreSeccion = $libroInfo['nombre_seccion'];

    // 2. Buscar préstamos externos activos para ese código y sección
    $queryPrestamos = "SELECT * FROM prestamospresencial WHERE codigoLibro = ? AND seccionId = ? AND estatus = '1'";
    $stmtPrestamos = $db->prepare($queryPrestamos);
    $stmtPrestamos->bind_param('si', $codigoLibro, $seccionId);
    $stmtPrestamos->execute();
    $resultPrestamos = $stmtPrestamos->get_result();

    $prestamos = [];
    while ($row = $resultPrestamos->fetch_assoc()) {
        $row['titulo'] = $tituloLibro;
        $row['nombre_seccion'] = $nombreSeccion;
        $prestamos[] = $row;
    }

    // 3. Evaluar resultados
    $count = count($prestamos);

    if ($count === 0) {
        echo json_encode(['success' => false, 'message' => 'No se encontraron préstamos activos para este ID de libro.']);
        mysqli_close($db);
        exit;
    }

    if ($count > 1) {
        // Múltiples préstamos: Retornar advertencia para manejo manual
        echo json_encode([
            'success' => false,
            'message' => 'multiple_loans',
            'count' => $count,
            'titulo' => $tituloLibro,
            'data' => $prestamos
        ]);
        mysqli_close($db);
        exit;
    }

    // 4. Caso Único: 1 solo préstamo activo -> Proceder a Devolución
    $prestamo = $prestamos[0];
    $prestamoId = $prestamo['id'];
    $cantidad = $prestamo['cantidad'];

    // Iniciar Transacción para asegurar integridad
    $db->begin_transaction();

    try {
        // A. Actualizar estado del préstamo
        $updatePrestamo = "UPDATE prestamospresencial SET estatus = '2' WHERE id = ?";
        $stmtUpd = $db->prepare($updatePrestamo);
        $stmtUpd->bind_param('i', $prestamoId);
        $stmtUpd->execute();

        // B. Actualizar stock del libro
        $updateLibro = "UPDATE libros SET status = 'Activo', cantidad = cantidad + ? WHERE codigo = ? AND seccionId = ?";
        $stmtLib = $db->prepare($updateLibro);
        $stmtLib->bind_param('isi', $cantidad, $libroCodigo, $seccionId);
        $stmtLib->execute();

        $db->commit();

        // C. Enviar Correo
        $fechaPrestamo = date("d-m-Y", strtotime($prestamo['fechaPrestamo']));
        $fechaDevolucion = date("d-m-Y", strtotime($prestamo['fechaDevolucion']));

        $enviado = enviarCorreoConfirmacion($prestamo['email'], ucwords(strtolower($prestamo['nombreCompleto'])), $prestamo['titulo'], $libroCodigo, $prestamo['nombre_seccion'], $cantidad, $fechaPrestamo, $fechaDevolucion, $nombreAdministrador);

        echo json_encode([
            'success' => true,
            'message' => 'Préstamo devuelto correctamente.',
            'data' => [
                'titulo' => $prestamo['titulo'],
                'usuario' => $prestamo['nombreCompleto']
            ]
        ]);

    } catch (Exception $e) {
        $db->rollback();
        echo json_encode(['success' => false, 'message' => 'Error en la base de datos: ' . $e->getMessage()]);
    }

    mysqli_close($db);
}

function enviarCorreoConfirmacion($usuarioEmail, $usuarioNombre, $libroTitulo, $libroCodigo, $libroSeccion, $cantidadPrestada, $fechaPrestamo, $fechaDevolucion, $nombreAdministrador)
{
    $mail = new PHPMailer(true);
    try {
        $mail->isSMTP();
        $mail->Host = $_ENV['SMTP_HOST'];
        $mail->SMTPAuth = $_ENV['SMTP_AUTH'] === 'true';
        $mail->Username = $_ENV['SMTP_USERNAME'];
        $mail->Password = $_ENV['SMTP_PASSWORD'];
        $mail->Port = $_ENV['SMTP_PORT'];
        $mail->SMTPSecure = $_ENV['SMTP_SECURE'];
        $mail->setFrom($_ENV['SMTP_USERNAME'], $_ENV['SMTP_USERADMIN']);
        $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
        $mail->CharSet = 'UTF-8';
        $mail->Encoding = 'base64';

        $mail->addAddress($usuarioEmail, $usuarioNombre);
        $mail->isHTML(true);
        $mail->Subject = '📕 ¡De vuelta en casa!';
        $mail->Body = "
            <html>
            <head>
                <style>
                    body { font-family: Arial, sans-serif; font-size: 14px; }
                    .container { display: flex; justify-content: space-between; gap: 25px; }
                    .logo { width: 40%; height: auto; }
                </style>
            </head>
            <body>
                <div class='container'>
                    <img class='logo' src=" . $_ENV['LOGOUT_IMG_URL'] . " alt='Universidad Tecnológica de Tamaulipas Norte'>
                    <img class='logo' src=" . $_ENV['LOGOCEIT_IMG_URL'] . " alt='CEIT'>
                </div>
                <h2>Misión cumplida: $libroTitulo, devuelto sano y salvo</h2>
                <p>Hola, $usuarioNombre</p>
                <p>Tu préstamo del libro <b>$libroTitulo</b> ha sido devuelto correctamente mediante escaneo rápido.</p>
                <hr>
                <h3>Detalles del préstamo:</h3>
                <p><strong>Código:</strong> $libroCodigo</p>
                <p><strong>Sección:</strong> $libroSeccion</p>
                <p><strong>Disponibles:</strong> $cantidadPrestada</p>
                <p><strong>Fecha de préstamo:</strong> $fechaPrestamo</p>
                <p><strong>Fecha de devolución:</strong> $fechaDevolucion</p>
                <p><strong>Recibido por:</strong> $nombreAdministrador</p>
                <div style='background-color: #09a787; color: #fff; font-weight: bold; text-align: center;'>
                    <p> © " . date('Y') . " | Universidad Tecnológica de Tamaulipas Norte</p>
                </div>
            </body>
            </html>
        ";
        $mail->send();
        return true;
    } catch (Exception $e) {
        return false;
    }
}
?>