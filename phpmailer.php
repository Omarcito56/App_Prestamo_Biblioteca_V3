<?php

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\SMTP;
use Dotenv\Dotenv;

require 'vendor/autoload.php';

// Cargar el archivo .env
$dotenv = Dotenv::createImmutable(__DIR__);
$dotenv->load();


if (isset($_SESSION['usuario'])) {
  // Redirige al usuario a la secciónn deseada
  $id = $_SESSION['id'];
  header("Location: " . $_ENV['MIS_RESERVACIONES'] . "?id=$id");
  exit();
}

function enviarCorreoReserva($usuario, $libro, $cantidad, $libro_seccion_nombre)
{
  $mail = new PHPMailer(true);

  $id = $_SESSION['id'];

  try {
    // Configuración de la librería phpmailer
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

    // Destinatarios
    $mail->addAddress($usuario['email'], $usuario['nombre'] . " " . $usuario['apellido']);

    // Contenido de email
    $mail->isHTML(true);
    $mail->Subject = '📆 Reserva de libro';

    // Obtener la extensión de la imagen si es dinámica
    $libro_imagen = $libro['imagen'] . ".jpg";

    // Verificar si la imagen existe
    $imagen_path = __DIR__ . '/imagenes/' . $libro_imagen;
    if (!file_exists($imagen_path)) {
      $libro_imagen = 'default.jpg';
    }

    // Crear el cuerpo del correo electrónico con estilos
    $body = '
          <html>
            <head>
              <style>
                body {
                  font-family: Arial, sans-serif;
                  font-size: 14px;
                }
                .libro-info {
                  margin-bottom: 20px;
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
              <div class="container">
                <img class="logo" src="' . $_ENV['LOGOUT_IMG_URL'] . '" alt="Universidad Tecnológica de Tamaulipas Norte">
                <img class="logo" src="' . $_ENV['LOGOCEIT_IMG_URL'] . '" alt="CEIT">
              </div>
              <h2>¡No te pierdas ni una página! ' . $libro['titulo'] . ' te espera</h2>
              <p>Hola, ' . ucwords(strtolower($usuario['nombre'])) . ' </p>
              <p> ¡Tenemos buenas noticias! El libro que reservaste, <strong>' . $libro['titulo'] . '</strong>, ya está disponible para ti en nuestra biblioteca. </p>
            <hr>
              <h3>Recordatorio de tu reserva:</h3>
              <p><strong>Libro: </strong>' . $libro['titulo'] . '</p>
              <p><strong>Código: </strong>' . $libro['codigo'] . '</p>
              <p><strong>Disponibles: </strong>' . $cantidad . '</p>
              <p><strong>Sección: </strong>' . $libro_seccion_nombre . '</p>
         
            <hr>
              <h3>Para recoger tu libro:</h3>
              <p><strong>Horario de atención: </strong>Lunes a Viernes 07:00 AM a 10:00 PM.</p>
              <p><strong>Ubicación: </strong>Centro de Información Tecnológica (CEIT).</p>

            <hr>
              <h3>Importante:</h3>

            <p>¡Atención! Tu reserva <strong>solo estará disponible para su retiro hoy mismo</strong> a partir de este correo electrónico. Si no lo recoges hoy, tu reserva se cancelará automáticamente o puedes cancelarla siguiendo el siguiente enlace <a style="font-weight: bold; color: #09a787; text-decoration: none" href="' . $_ENV['MIS_RESERVACIONES'] . '?id=' . $id . '">Reservaciones</a>.</p>

              <p>Te pedimos que traigas contigo el código del libro y un documento de identidad para que podamos identificarte.</p>

              <p>Esperamos verte pronto en nuestra biblioteca.</p>

            <div style="background-color: #09a787; color: #fff; font-weight: bold; text-align: center;">
                <p> © ' . date('Y') . ' | Universidad Tecnológica de Tamaulipas Norte</p>
            </div>
            </body>
          </html>
        ';

    $mail->Body = $body;
    $mail->send();
    // echo 'El mensaje ha sido enviado';
  } catch (Exception $e) {
    echo "El mensaje no se pudo enviar. Mailer Error: {$mail->ErrorInfo}";
  }
}
