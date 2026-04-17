<?php
require 'includes/config/database.php';
require 'vendor/autoload.php';

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\SMTP;
use PHPMailer\PHPMailer\Exception;
use Dotenv\Dotenv;

$db = conectarDB();

// Cargar el archivo .env
$dotenv = Dotenv::createImmutable(__DIR__);
$dotenv->load();

$matricula = $_GET['matricula'] ?? '';
$errores = [];
$exito = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $matricula = mysqli_real_escape_string($db, $_POST['matricula']);

    if (!$matricula) {
        $errores[] = "La matrícula es obligatoria";
    }

    if (empty($errores)) {
        // Verificar existencia
        $query = "SELECT * FROM usuarios WHERE matricula = '$matricula' AND estatus = 1 LIMIT 1";
        $resultado = mysqli_query($db, $query);

        if ($resultado->num_rows) {
            $usuario = mysqli_fetch_assoc($resultado);
            $emailDestino = $usuario['email'];

            // Generar token
            $token = bin2hex(random_bytes(16));

            // Actualizar DB con token
            $query_update = "UPDATE usuarios SET token = '$token' WHERE id = " . $usuario['id'];
            mysqli_query($db, $query_update);

            // Enviar email
            $mail = new PHPMailer(true);
            try {
                $mail->isSMTP();
                $mail->Host = $_ENV['SMTP_HOST'];
                $mail->SMTPAuth = $_ENV['SMTP_AUTH'] === 'true';
                $mail->Username = $_ENV['SMTP_USERNAME'];
                $mail->Password = $_ENV['SMTP_PASSWORD'];
                $mail->Port = $_ENV['SMTP_PORT'];
                $mail->SMTPSecure = $_ENV['SMTP_SECURE'];
                $mail->setFrom($_ENV['SMTP_USERNAME'], $_ENV['SMTP_USERADMIN'] ?? 'Biblioteca UTTN');
                $mail->CharSet = 'UTF-8';

                $mail->addAddress($emailDestino, $usuario['nombre'] . ' ' . $usuario['apellido']);

                $mail->isHTML(true);
                $mail->Subject = 'Recuperación de contraseña';

                $host = $_SERVER['HTTP_HOST'];
                $url = "http://$host/App_Prestamo_Biblioteca_TEST3/restablecer-password.php?token=$token";

                $body = "
                    <html>
                    <body>
                        <p>Hola, " . htmlspecialchars($usuario['nombre']) . ".</p>
                        <p>Has solicitado restablecer tu contraseña. Haz clic en el siguiente enlace para continuar:</p>
                        <p><a href='$url'>Restablecer contraseña</a></p>
                        <p>Si no realizaste esta solicitud, ignora este correo.</p>
                        <br>
                        <p>Saludos,<br>Equipo de Biblioteca UTTN</p>
                    </body>
                    </html>
                ";
                $mail->Body = $body;
                $mail->send();
                $exito = true;
            } catch (Exception $e) {
                $errores[] = "No se pudo enviar el correo. Intente más tarde.";
            }
        } else {
            // Mostramos éxito incluso si no existe por seguridad
            $exito = true;
        }
    }
}

require 'includes/funciones.php';
incluirTemplate('header-forms-user');
?>
<div class="container formulario-container">
    <form class="formulario-estudiante" method="POST">
        <h1>Recuperar Contraseña</h1>

        <?php if ($exito): ?>
            <div class="alerta exito"
                style="width: 310px; background-color: #d4edda; color: #155724; border: 1px solid #c3e6cb; padding: 10px; border-radius: 5px; margin-bottom: 15px;">
                Se le envió un correo al email asociado a la matrícula ingresada con un enlace de verificación.
            </div>
            <p style="margin-top: 15px; text-align:center;">
                <a href="iniciar-sesion.php" style="color: #007bff; text-decoration: underline;">Volver a iniciar sesión</a>
            </p>
        <?php else: ?>
            <div class="formulario-grupo">
                <label for="matricula">Matrícula</label>
                <input type="text" id="matricula" name="matricula" value="<?php echo htmlspecialchars($matricula); ?>"
                    required />
                <?php foreach ($errores as $error): ?>
                    <div class="alerta error" style="width: 310px;">
                        <?php echo $error; ?>
                    </div>
                <?php endforeach; ?>
            </div>
            <div class="formulario-grupo">
                <button type="submit" class="btn-submit">Enviar enlace</button>
            </div>
            <p style="margin-top: 15px; text-align:center;">
                <a href="iniciar-sesion.php" style="color: #007bff; text-decoration: underline;">Volver a iniciar sesión</a>
            </p>
        <?php endif; ?>
    </form>
</div>
<footer style="margin-top: 92px;">
    <div class="content-slim">
        <p> &copy;
            <?php echo date('Y'); ?> | Universidad Tecnológica de Tamaulipas Norte
        </p>
    </div>
</footer>
<?php
mysqli_close($db);
incluirTemplate('footer');
?>