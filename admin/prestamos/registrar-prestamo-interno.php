<?php
require '../../includes/funciones.php';
$auth = adminAutenticado();
if (!$auth) {
    header('Location: ../login.php');
    exit;
}

// Verificar si el parámetro 'id' está presente en la URL
if (!isset($_GET['id'])) {
    header('Location: ../panel-usuarios.php');
    exit;
}

// Obtener el nombre del administrador de la sesión
$nombreAdministrador = isset($_SESSION['nombre']) ? $_SESSION['nombre'] : 'Usuario';

// Validando que el id sea un número
$id = $_GET['id'];
$id = filter_var($id, FILTER_VALIDATE_INT);

// Obtener el nombre del administrador de la sesión
$nombreAdministrador = isset($_SESSION['nombre']) ? $_SESSION['nombre'] : 'Usuario';

if (!$id) {
    header('Location: ../panel-usuarios.php');
    exit;
}

// Base de datos
require '../../includes/config/database.php';
$db = conectarDB();

//* Incluir PHPMailer
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;
use Dotenv\Dotenv;

require '../../vendor/autoload.php';

// Cargar el archivo .env
$dotenv = Dotenv::createImmutable(__DIR__ . '/../../');
$dotenv->load();

// Consulta para obtener los datos de los usuarios externos
$consultaUsuarios = "SELECT * FROM usuarios WHERE id = {$id}";
$resultadoUsuarios = mysqli_query($db, $consultaUsuarios);
$usuario = mysqli_fetch_assoc($resultadoUsuarios);

// Consulta para obtener las secciones
$consultaSecciones = "SELECT * FROM secciones";
$resultadoSecciones = mysqli_query($db, $consultaSecciones);

// Arreglo con mensajes de errores
$errores = [
    'nombreCompleto' => '',
    'matricula' => '',
    'carreraId' => '',
    'especialidadId' => '',
    'email' => '',
    'cantidad' => '',
    'fecha_prestamo' => '',
    'fecha_devolucion' => '',
    'codigoLibro' => '',
    'seccionId' => '',
    'prestamoActivo' => '',
];

$nombreCompleto = $usuario['nombre'] . " " . $usuario['apellido'];
$matricula = $usuario['matricula'];
$email = $usuario['email'];
$carreraId = $usuario['carreraId'];
$especialidadId = $usuario['especialidadId'];
$codigoLibro = "";
$seccionId = "";
$cantidad = "";
$fechaPrestamo = "";
$fechaDevolucion = "";

// Ejecutar el código después de que el usuario envíe el formulario
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $nombreCompleto = mysqli_real_escape_string($db, $_POST["nombreCompleto"]);
    $matricula = mysqli_real_escape_string($db, $_POST["matricula"]);
    $email = mysqli_real_escape_string($db, $_POST["email"]);
    $codigoLibro = $_POST["codigoLibro"];
    // Elimina caracteres no deseados, permitiendo solo números y letras
    $codigoLibro = preg_replace('/[^0-9a-zA-Z]/', '', $codigoLibro);
    // Extrae la parte numérica
    $codigoNumerico = preg_replace('/[^0-9]/', '', $codigoLibro);
    // Rellena la parte numérica con ceros a la izquierda para que tenga 6 dígitos
    $codigoNumerico = str_pad($codigoNumerico, 6, '0', STR_PAD_LEFT);
    // Extrae el sufijo (letra), asumiendo que es el último carácter de la cadena original
    $sufijo = strtoupper(substr($codigoLibro, -1));
    // Verifica si el sufijo es una letra (A-Z)
    if (preg_match('/[A-Z]/', $sufijo)) {
        // Concatena la parte numérica con el sufijo separado por un guion
        $codigoLibro = $codigoNumerico . '-' . $sufijo;
    } else {
        // Si no hay sufijo válido, solo usa la parte numérica
        $codigoLibro = $codigoNumerico;
    }
    $seccionId = mysqli_real_escape_string($db, $_POST["seccionId"]);
    $cantidad = mysqli_real_escape_string($db, $_POST["cantidad"]);
    $fechaPrestamo = mysqli_real_escape_string($db, $_POST["fecha_prestamo"]);
    $fechaDevolucion = mysqli_real_escape_string($db, $_POST["fecha_devolucion"]);

    if (!$nombreCompleto) {
        $errores['nombreCompleto'] = "El nombre es obligatorio";
    }

    if (!$matricula) {
        $errores['matricula'] = "La matricula es obligatoria";
    }

    if (!$email) {
        $errores['email'] = "El correo electrónico es obligatorio";
    }

    if (!$codigoLibro) {
        $errores['codigoLibro'] = "El código del libro es obligatorio";
    }

    if (!$seccionId) {
        $errores['seccionId'] = "La sección del libro es obligatoria";
    }

    if (!$cantidad) {
        $errores['cantidad'] = "Este campo no puede estar vacío";
    }

    if (!$fechaPrestamo) {
        $errores['fecha_prestamo'] = "Este campo no puede estar vacío";
    }

    if (!$fechaDevolucion) {
        $errores['fecha_devolucion'] = "Este campo no puede estar vacío";
    }

    if (!$carreraId) {
        $errores['carreraId'] = "Este campo no puede estar vacío";
    }

    if (!$especialidadId) {
        $errores['especialidadId'] = "Este campo no puede estar vacío";
    }

    // Validar que el código del libro no exista en la sección o esté inactivo
    $queryVerificarLibro = "SELECT id, status FROM libros WHERE codigo = '$codigoLibro' AND seccionId = '$seccionId'";
    $resultadoVerificarLibro = mysqli_query($db, $queryVerificarLibro);

    if (mysqli_num_rows($resultadoVerificarLibro) > 0) {
        $libro = mysqli_fetch_assoc($resultadoVerificarLibro);
        if ($libro['status'] === 'Inactivo') {
            $errores['codigoLibro'] = 'El libro está inactivo.';
        }
    } else {
        $errores['codigoLibro'] = 'El libro no existe en la sección especificada.';
    }

    // Verificar si el usuario ya tiene 2 préstamos activos
    $consultaPrestamosActivos = "SELECT COUNT(*) as cantidad_prestamos_activos 
    FROM prestamos 
    WHERE status = 1 
    AND Estudiantes_id = '{$id}'";
    $resultadoPrestamosActivos = mysqli_query($db, $consultaPrestamosActivos);
    $prestamosActivos = mysqli_fetch_assoc($resultadoPrestamosActivos);

    if ($prestamosActivos['cantidad_prestamos_activos'] >= 2) {
        $errores['prestamoActivo'] = "Ya tienes 2 préstamos activos, no puedes solicitar otro préstamo.";
    }

    if (!array_filter($errores)) {
        $libroId = $libro['id'];

        // Insertar a la base de datos
        $query = "INSERT INTO prestamos (fecha_prestamo, fecha_devolucion, status, Libros_id, Estudiantes_id, cantidad, entregado) VALUES ('$fechaPrestamo', '$fechaDevolucion', 1, '$libroId', '$id', '$cantidad', '$nombreAdministrador')";
        $resultado = mysqli_query($db, $query);

        if ($resultado) {
            // Actualizar la cantidad de libros en la tabla libros
            $queryActualizarLibro = "UPDATE libros SET cantidad = cantidad - $cantidad WHERE id = '$libroId'";
            mysqli_query($db, $queryActualizarLibro);

            // Cambiar el estado del libro a inactivo si la cantidad llega a 0
            $queryVerificarCantidad = "SELECT cantidad FROM libros WHERE id = '$libroId'";
            $resultadoCantidad = mysqli_query($db, $queryVerificarCantidad);
            $libro = mysqli_fetch_assoc($resultadoCantidad);

            if ($libro['cantidad'] <= 0) {
                $queryActualizarEstatus = "UPDATE libros SET status = 'Inactivo' WHERE id = '$libroId'";
                mysqli_query($db, $queryActualizarEstatus);
            }

            // Enviar correo electrónico de confirmación
            $mail = new PHPMailer(true);
            try {
                $queryLibro = "SELECT l.titulo, l.imagen, s.nombre_seccion FROM libros l INNER JOIN secciones s ON l.seccionId = s.id WHERE l.id = '$libroId'";
                $resultadoLibro = mysqli_query($db, $queryLibro);
                $libro = mysqli_fetch_assoc($resultadoLibro);
                $tituloLibro = $libro['titulo'];
                $portadaLibro = $libro['imagen'];
                $seccionLibro = $libro['nombre_seccion'];
                $fechaPrestamoFormateada = date_format(date_create($fechaPrestamo), 'd-m-Y');
                $fechaDevolucionFormateada = date_format(date_create($fechaDevolucion), 'd-m-Y');

                // Configuración del servidor SMTP y envío del correo
                $mail->isSMTP();
                $mail->Host = $_ENV['SMTP_HOST'];
                $mail->SMTPAuth = $_ENV['SMTP_AUTH'] === 'true';
                $mail->Username = $_ENV['SMTP_USERNAME'];
                $mail->Password = $_ENV['SMTP_PASSWORD'];
                $mail->Port = $_ENV['SMTP_PORT'];
                $mail->SMTPSecure = $_ENV['SMTP_SECURE'];
                $mail->setFrom($_ENV['SMTP_USERNAME'], $_ENV['SMTP_USERADMIN']);

                $mail->CharSet = 'UTF-8';
                $mail->Encoding = 'base64';

                // Configuración del correo
                $mail->addAddress($email, $nombreCompleto);
                $mail->isHTML(true);
                $mail->Subject = '✅ ¡Entregado!';
                $mail->Body = "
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
                                gap: 25px;
                            }
                            .logo {
                                width: 40%;
                                height: auto;
                            }
                            .footer {
                                background-color: #09a787;
                                color: #fff;
                                font-weight: bold;
                                text-align: center;
                            }
                        </style>
                    </head>
                    <body>
                        <div class='container'>
                        <img class='logo' src=" . $_ENV['LOGOUT_IMG_URL'] . " alt='Universidad Tecnológica de Tamaulipas Norte'>
                        <img class='logo' src='" . $_ENV['LOGOCEIT_IMG_URL'] . "' alt='CEIT'>
                        </div>
                        <h2>¡Libro entregado!</h2>
                        <p>Hola, $nombreCompleto</p>
                        <p>Tu libro a préstamo ha sido entregado. A continuación, encontrarás los detalles del préstamo:</p>
                        <hr>
                        <h3>Detalles del préstamo:</h3>
                        <p><strong>Código:</strong> $codigoLibro</p>
                        <p><strong>Disponibles:</strong> $cantidad</p>
                        <p><strong>Título:</strong> $tituloLibro</p>
                        <p><strong>Sección:</strong> $seccionLibro</p>
                        <p><strong>Fecha de préstamo:</strong> $fechaPrestamoFormateada</p>
                        <p><strong>Fecha de devolución:</strong> $fechaDevolucionFormateada</p>
                        <p><strong>Entregado por:</strong> $nombreAdministrador</p>
                        <div class='footer'>
                            <p>© " . date('Y') . " | Universidad Tecnológica de Tamaulipas Norte</p>
                        </div>
                    </body>
                    </html>
                ";
                $mail->send();

                header('Location: ../panel-prestamos.php');
                exit;
            } catch (Exception $e) {
                echo "Error al enviar el correo: {$mail->ErrorInfo}";
            }
        } else {
            echo "Error al realizar el préstamo: " . mysqli_error($db);
        }
    }
}

incluirTemplate('sidebar-formularios');
?>

<!-- Contenido Principal -->
<div class="container main--content">
    <div class="tabular--wrapper">
        <div class="tabular--botones">
            <a href="../panel-usuarios.php">
                <button title="Volver" class="btnAgregar">
                    <i class="fas fa-arrow-left"></i> Volver
                </button>
            </a>
        </div>
        <div class="table--container">
            <form class="book-form" method="POST" enctype="multipart/form-data">
                <h1>Registro de préstamo</h1>
                <div class="form-grid">
                    <div class="form-group">
                        <label for="nombreCompleto">Nombre completo:</label>
                        <input type="text" id="nombreCompleto" name="nombreCompleto"
                            value="<?php echo $nombreCompleto ?>" readonly>
                        <?php if ($errores['nombreCompleto']): ?>
                            <div class="alerta error"><?php echo $errores['nombreCompleto']; ?></div>
                        <?php endif; ?>
                    </div>
                    <div class="form-group">
                        <label for="matricula">Matrícula:</label>
                        <input type="text" id="matricula" name="matricula" value="<?php echo $matricula ?>" readonly>
                        <?php if ($errores['matricula']): ?>
                            <div class="alerta error"><?php echo $errores['matricula']; ?></div>
                        <?php endif; ?>
                    </div>
                    <div class="form-group">
                        <label for="email">Correo electrónico:</label>
                        <input type="email" id="email" name="email" value="<?php echo $email ?>" readonly>
                        <?php if ($errores['email']): ?>
                            <div class="alerta error"><?php echo $errores['email']; ?></div>
                        <?php endif; ?>
                    </div>
                    <div class="form-group">
                        <label for="carreraId">Carrera:</label>
                        <input type="text" id="carreraId" name="carreraId" value="<?php echo $carreraId ?>" readonly>
                        <?php if ($errores['carreraId']): ?>
                            <div class="alerta error"><?php echo $errores['carreraId']; ?></div>
                        <?php endif; ?>
                    </div>
                    <div class="form-group">
                        <label for="especialidadId">Especialidad:</label>
                        <input type="text" id="especialidadId" name="especialidadId"
                            value="<?php echo $especialidadId ?>" readonly>
                        <?php if ($errores['especialidadId']): ?>
                            <div class="alerta error"><?php echo $errores['especialidadId']; ?></div>
                        <?php endif; ?>
                    </div>
                    <div class="form-group">
                        <label for="codigoLibro">Código de libro:</label>
                        <input type="text" id="codigoLibro" name="codigoLibro" value="<?php echo $codigoLibro ?>">
                        <?php if ($errores['codigoLibro']): ?>
                            <div class="alerta error"><?php echo $errores['codigoLibro']; ?></div>
                        <?php endif; ?>
                    </div>
                    <div class="form-group">
                        <label for="seccion">Sección</label>
                        <select id="seccion" name="seccionId">
                            <option selected value="">--Seleccionar--</option>
                            <?php while ($seccion = mysqli_fetch_assoc($resultadoSecciones)): ?>
                                <option <?php echo $seccionId === $seccion['id'] ? 'selected' : ''; ?>
                                    value="<?php echo $seccion['id']; ?>"><?php echo $seccion['nombre_seccion']; ?></option>
                            <?php endwhile ?>
                        </select>
                        <?php if ($errores['seccionId']): ?>
                            <div class="alerta error"><?php echo $errores['seccionId']; ?></div>
                        <?php endif; ?>
                    </div>
                    <div class="form-group">
                        <label for="cantidad">Disponibles:</label>
                        <input readonly type="number" id="cantidad" name="cantidad" value="1">
                        <?php if ($errores['cantidad']): ?>
                            <div class="alerta error"><?php echo $errores['cantidad']; ?></div>
                        <?php endif; ?>
                    </div>

                    <div class="form-group">
                        <label for="fecha_prestamo">Fecha de préstamo:</label>
                        <input type="date" id="fecha_prestamo" name="fecha_prestamo" value="<?php echo date('Y-m-d') ?>"
                            min="<?php echo date('Y-m-d') ?>" max="<?php echo date('Y-m-d') ?>">
                        <?php if ($errores['fecha_prestamo']): ?>
                            <div class="alerta error"><?php echo $errores['fecha_prestamo']; ?></div>
                        <?php endif; ?>
                    </div>

                    <div class="form-group">
                        <label for="fecha_devolucion">Fecha de devolución:</label>
                        <input type="date" id="fecha_devolucion" name="fecha_devolucion"
                            value="<?php echo $fechaDevolucion; ?>" min="<?php echo date('Y-m-d') ?>"
                            max="<?php echo date('Y-m-d', strtotime('+7 days')) ?>">
                        <?php if ($errores['fecha_devolucion']): ?>
                            <div class="alerta error"><?php echo $errores['fecha_devolucion']; ?></div>
                        <?php endif; ?>
                    </div>

                </div>
                <?php if ($errores['prestamoActivo']): ?>
                    <div class="alerta error"><?php echo $errores['prestamoActivo']; ?></div>
                <?php endif; ?>
                <button type="submit" class="btnAceptado"><i class="fas fa-save"
                        style="margin-right: 5px;"></i>Registrar</button>
            </form>
        </div>
    </div>
</div>

<?php
mysqli_close($db);
incluirTemplate('footer');
?>