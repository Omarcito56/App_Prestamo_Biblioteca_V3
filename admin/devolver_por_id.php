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
    $libroId = $_POST['libro_id'] ?? '';

    if (empty($libroId) || !is_numeric($libroId)) {
        echo json_encode(['success' => false, 'message' => 'ID de libro inválido.']);
        exit;
    }

    $db = conectarDB();

    // 1. Buscar préstamos activos para este libro
    // Unimos con la tabla usuarios y libros para tener info completa
    $query = "SELECT p.*, u.nombre, u.apellido, u.email, l.titulo, l.codigo, l.seccionId 
              FROM prestamos p
              JOIN usuarios u ON p.Estudiantes_id = u.id
              JOIN libros l ON p.Libros_id = l.id
              WHERE p.Libros_id = ? AND p.status = '1'";

    $stmt = $db->prepare($query);
    $stmt->bind_param('i', $libroId);
    $stmt->execute();
    $result = $stmt->get_result();

    $prestamos = [];
    while ($row = $result->fetch_assoc()) {
        $prestamos[] = $row;
    }

    // 2. Evaluar resultados
    $count = count($prestamos);

    if ($count === 0) {
        echo json_encode(['success' => false, 'message' => 'No se encontraron préstamos activos para este ID de libro.']);
        mysqli_close($db);
        exit;
    }

    if ($count > 1) {
        // Múltiples préstamos: Retornar advertencia para manejo manual
        $libroTitulo = $prestamos[0]['titulo']; // Tomamos el título del primer resultado
        echo json_encode([
            'success' => false,
            'message' => 'multiple_loans',
            'count' => $count,
            'titulo' => $libroTitulo,
            'data' => $prestamos
        ]);
        mysqli_close($db);
        exit;
    }

    // 3. Caso Único: 1 solo préstamo activo -> Proceder a Devolución
    $prestamo = $prestamos[0];
    $prestamoId = $prestamo['id'];
    $cantidad = $prestamo['cantidad'];

    // Iniciar Transacción para asegurar integridad
    $db->begin_transaction();

    try {
        // A. Actualizar estado del préstamo
        $updatePrestamo = "UPDATE prestamos SET status = '2' WHERE id = ?";
        $stmtUpd = $db->prepare($updatePrestamo);
        $stmtUpd->bind_param('i', $prestamoId);
        $stmtUpd->execute();

        // B. Actualizar stock del libro
        $updateLibro = "UPDATE libros SET status = 'Activo', cantidad = cantidad + ? WHERE id = ?";
        $stmtLib = $db->prepare($updateLibro);
        $stmtLib->bind_param('ii', $cantidad, $libroId);
        $stmtLib->execute();

        $db->commit();

        // C. Enviar Correo (Opcional, no bloqueante)
        // Reutilizamos lógica de correo o funciones si las hay. Por simplicidad, implementamos envio básico aquí.
        // Nota: Idealmente encapsular esto en una función, aquí lo hacemos inline para mantener este script autocontenido
        // o si prefieres, podemos incluir y llamar a 'devolver_prestamo.php' logicamente, pero es mejor tenerlo separado para control.

        $enviado = enviarCorreoConfirmacion($prestamo, $nombreAdministrador);

        echo json_encode([
            'success' => true,
            'message' => 'Préstamo devuelto correctamente.',
            'data' => [
                'titulo' => $prestamo['titulo'],
                'usuario' => $prestamo['nombre'] . ' ' . $prestamo['apellido']
            ]
        ]);

    } catch (Exception $e) {
        $db->rollback();
        echo json_encode(['success' => false, 'message' => 'Error en la base de datos: ' . $e->getMessage()]);
    }

    mysqli_close($db);
}

function enviarCorreoConfirmacion($datos, $adminName)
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

        $mail->CharSet = 'UTF-8';
        $mail->addAddress($datos['email'], $datos['nombre'] . ' ' . $datos['apellido']);
        $mail->isHTML(true);
        $mail->Subject = '📕 Devolución Confirmada (Escáner)';

        // Cuerpo simplificado
        $mail->Body = "
            <h2>Libro Devuelto</h2>
            <p>Hola {$datos['nombre']},</p>
            <p>Se ha registrado la devolución de: <strong>{$datos['titulo']}</strong></p>
            <p>Procesado por: {$adminName}</p>
        ";

        $mail->send();
        return true;
    } catch (Exception $e) {
        return false; // No fallamos la transacción si el correo falla
    }
}
?>