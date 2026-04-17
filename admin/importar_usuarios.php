<?php
require '../includes/funciones.php';
$auth = adminAutenticado();

if (!$auth) {
    header('Location: login.php');
    exit;
}

require '../includes/config/database.php';
$db = conectarDB();

require '../vendor/autoload.php';

use Shuchkin\SimpleXLSX;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_FILES['archivo_excel']) && $_FILES['archivo_excel']['error'] === UPLOAD_ERR_OK) {
        $fileTmpPath = $_FILES['archivo_excel']['tmp_name'];
        $fileName = $_FILES['archivo_excel']['name'];
        $fileSize = $_FILES['archivo_excel']['size'];
        $fileType = $_FILES['archivo_excel']['type'];
        $fileNameCmps = explode(".", $fileName);
        $fileExtension = strtolower(end($fileNameCmps));

        $allowedfileExtensions = ['xls', 'xlsx', 'csv'];
        if (in_array($fileExtension, $allowedfileExtensions)) {
            if ($xlsx = SimpleXLSX::parse($fileTmpPath)) {
                foreach ($xlsx->sheetNames() as $sheetIndex => $sheetName) {
                    $rows = $xlsx->rows($sheetIndex);
                    foreach ($rows as $index => $row) {
                        if ($index === 0)
                            continue; // Saltar la fila de encabezado

                        // Omitir filas en blanco
                        if (empty(array_filter($row)))
                            continue;

                        $matricula = $db->real_escape_string($row[1]);
                        $email = $db->real_escape_string($row[4]);

                        // Verificar si el usuario ya existe por matrícula o correo
                        $checkQuery = "SELECT id FROM usuarios WHERE matricula = '$matricula' OR email = '$email'";
                        $checkResult = mysqli_query($db, $checkQuery);

                        if (mysqli_num_rows($checkResult) == 0) {
                            $nombre = $db->real_escape_string($row[2]);
                            $apellido = $db->real_escape_string($row[3]);
                            $carreraId = $db->real_escape_string($row[5]);
                            $especialidadId = $db->real_escape_string($row[6]);

                            // Hashear la matrícula para usarla como contraseña
                            $passwordHashed = password_hash($matricula, PASSWORD_BCRYPT);

                            $query = "INSERT INTO usuarios (nombre, apellido, matricula, email, password, carreraId, especialidadId, estatus, registrado) VALUES (UPPER('$nombre'), UPPER('$apellido'), UPPER('$matricula'), LOWER('$email'), '$passwordHashed', UPPER('$carreraId'), UPPER('$especialidadId'), 1, NOW())";
                            mysqli_query($db, $query);
                        }
                    }
                }
                header('Location: panel-usuarios.php?resultado=2');
                exit;

            } else {
                echo SimpleXLSX::parseError();
            }
        } else {
            echo "Tipo de archivo no permitido.";
        }
    } else {
        echo "Error al cargar el archivo.";
    }
}
