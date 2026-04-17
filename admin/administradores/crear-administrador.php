<?php
require '../../includes/funciones.php';

$auth = adminAutenticado();

if (!$auth) {
    header('Location: ../login.php');
    exit;
}

//* Base de datos
require '../../includes/config/database.php';
$db = conectarDB();

//* Arreglo con mensajes de errores
$errores = [
    'nombre' => '',
    'matricula' => '',
    'password' => '',
    'confirmarPassword' => '',
    'rol' => '',
];

$nombre = "";
$matricula = "";
$password = "";
$confirmarPassword = "";
$rol = "";

//* Ejecutar el código después de que el usuario envie el formulario
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $nombre = mysqli_real_escape_string($db, $_POST["nombre"]);
    $matricula = mysqli_real_escape_string($db, $_POST["matricula"]);
    $password = mysqli_real_escape_string($db, $_POST["password"]);
    $confirmarPassword = mysqli_real_escape_string($db, $_POST["confirmarPassword"]);
    $rol = mysqli_real_escape_string($db, $_POST["rol"]);

    if (!$nombre) {
        $errores['nombre'] = "El nombre es obligatorio";
    } else if (strlen($nombre) > 100) {
        $errores['nombre'] = "El nombre no puede exceder los 100 caracteres";
    }

    if (!$matricula) {
        $errores['matricula'] = "El número de matrícula es obligatorio";
    } else if (!preg_match('/^[0-9]+$/', $matricula)) {
        $errores['matricula'] = "La matrícula solo debe contener números";
    } else if (strlen($matricula) > 20) {
        $errores['matricula'] = "La matrícula no puede exceder los 20 dígitos";
    } else {
        // Verificar si la matrícula ya está registrada
        $consultaMatricula = "SELECT id FROM administradores WHERE matricula = '$matricula' LIMIT 1";
        $resultadoMatricula = mysqli_query($db, $consultaMatricula);
        if ($resultadoMatricula && mysqli_num_rows($resultadoMatricula) > 0) {
            $errores['matricula'] = "Esta matrícula ya está registrada";
        }
    }

    if (!$password || strlen($password) < 8) {
        $errores['password'] = "La contraseña es obligatoria y debe ser de al menos 8 caracteres";
    } else if (strlen($password) > 72) {
        $errores['password'] = "La contraseña no puede exceder los 72 caracteres";
    }

    if ($password !== $confirmarPassword) {
        $errores['confirmarPassword'] = "Las contraseñas no coinciden";
    }

    if ($rol === '') {
        $errores['rol'] = "El tipo de administrador es obligatorio";
    }

    //* Revisar que el arreglo de errores esté vacio 
    if (!array_filter($errores)) {

        //? Hasheo de password
        $passwordHash = password_hash($password, PASSWORD_BCRYPT);

        //* Insertar a la base de datos
        $query = "INSERT INTO administradores (nombre, matricula,password,rol ,registrado) VALUES ('$nombre','$matricula','$passwordHash','$rol', NOW())";

        $resultado = mysqli_query($db, $query);

        if ($resultado) {
            // Redireccionar al usuario
            header("Location:../panel-administradores.php?resultado=1");
        }
    } else {
    }
}

incluirTemplate('sidebar-formularios');
?>
<link rel="stylesheet" href="../../public/css/bundle.css">
<!-- Contenido Principal -->
<div class="container main--content">
    <div class="tabular--wrapper">
        <!-- <h3 class="main--title">Libros</h3> -->
        <div class="tabular--botones">
            <a href="../panel-administradores.php">
                <button title="Volver" class="btnAgregar">
                    <i class="fas fa-arrow-left"></i> Volver
                </button>
            </a>
        </div>
        <div class="table--container">
            <form class="book-form" method="POST" action="../administradores/crear-administrador.php"
                enctype="multipart/form-data">
                <h1>Registro de administrador</h1>
                <div class="form-grid">
                    <div class="form-group">
                        <label for="nombre">Nombre:</label>
                        <input type="text" id="nombre" name="nombre" value="<?php echo $nombre; ?>" maxlength="100">
                        <?php if ($errores['nombre']): ?>
                            <div class="alerta error"><?php echo $errores['nombre']; ?></div>
                        <?php endif; ?>
                    </div>
                    <div class="form-group">
                        <label for="matricula">Matrícula:</label>
                        <input type="text" id="matricula" name="matricula" value="<?php echo $matricula; ?>"
                            maxlength="20" pattern="[0-9]+" oninput="this.value = this.value.replace(/[^0-9]/g, '')">
                        <?php if ($errores['matricula']): ?>
                            <div class="alerta error"><?php echo $errores['matricula']; ?></div>
                        <?php endif; ?>
                    </div>
                    <div class="form-group">
                        <label for="contrasena">Contraseña:</label>
                        <input type="password" id="password" name="password" value="" maxlength="72" />
                        <?php if ($errores['password']): ?>
                            <div class="alerta error"><?php echo $errores['password']; ?></div>
                        <?php endif; ?>
                        <button type="button" class="toggle-password" onclick="mostrarPassword('password')">
                            Mostrar
                        </button>
                    </div>
                    <div class="form-group">
                        <label for="confirmar-contrasena">Confirmar Contraseña:</label>
                        <input type="password" id="confirmar-contrasena" name="confirmarPassword" maxlength="72" />
                        <?php if ($errores['confirmarPassword']): ?>
                            <div class="alerta error"><?php echo $errores['confirmarPassword']; ?></div>
                        <?php endif; ?>
                        <button type="button" class="toggle-password" onclick="mostrarPassword('confirmar-contrasena')">
                            Mostrar
                        </button>
                    </div>
                    <div class="form-group">
                        <label for="rol">Tipo de administrador:</label>
                        <select name="rol">
                            <option selected disabled>Seleccionar</option>
                            <option value="1" style="text-transform: uppercase">Administrador general</option>
                            <option value="0" style="text-transform: uppercase">Administrador</option>
                        </select>
                        <?php if ($errores['rol']): ?>
                            <div class="alerta error"><?php echo $errores['rol']; ?></div>
                        <?php endif; ?>
                    </div>
                </div>
                <button type="submit" class="btnAceptado"><i class="fas fa-save"
                        style="margin-right: 5px;"></i>Registrar</button>
            </form>
        </div>
    </div>
</div>
<script src="../../public/js/bundle.js"></script>

<?php
//* Cerrar la conexión de base de datos
mysqli_close($db);

incluirTemplate('footer');
?>