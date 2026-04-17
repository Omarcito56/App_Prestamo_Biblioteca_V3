<?php
require '../../includes/funciones.php';

$auth = adminAutenticado();

if (!$auth) {
    header('Location: ../login.php');
    exit;
}

//* Validando que el id sea un número
$id = $_GET['id'];
$id = filter_var($id, FILTER_VALIDATE_INT);

if (!$id) {
    header('Location: ../panel-administradores.php');
}

//* Conexión a base de datos
require '../../includes/config/database.php';
$db = conectarDB();

//? Consulta para obtener los datos de los administradores
$consultaAdministrador = "SELECT * FROM administradores WHERE id = {$id}";
$resultadoAdministrador = mysqli_query($db, $consultaAdministrador);
$administrador = mysqli_fetch_assoc($resultadoAdministrador);

//* Arreglo con mensajes de errores
$errores = [
    'nombre' => '',
    'matricula' => '',
    'rol' => '',
];

$nombre = $administrador['nombre'];
$matricula = $administrador['matricula'];
$rol = $administrador['rol'];

//* Ejecutar el código después de que el usuario envie el formulario
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $nombre = mysqli_real_escape_string($db, $_POST["nombre"]);
    $matricula = mysqli_real_escape_string($db, $_POST["matricula"]);
    $rol = mysqli_real_escape_string($db, $_POST["rol"]);

    if (!$nombre) {
        $errores['nombre'] = "El nombre del administrador es obligatorio";
    } else if (strlen($nombre) > 100) {
        $errores['nombre'] = "El nombre no puede exceder los 100 caracteres";
    }

    if (!$matricula) {
        $errores['matricula'] = "La matrícula del administrador es obligatoria";
    } else if (!preg_match('/^[0-9]+$/', $matricula)) {
        $errores['matricula'] = "La matrícula solo debe contener números";
    } else if (strlen($matricula) > 20) {
        $errores['matricula'] = "La matrícula no puede exceder los 20 dígitos";
    } else {
        // Verificar si la matrícula ya está registrada por otro administrador
        $consultaMatricula = "SELECT id FROM administradores WHERE matricula = '$matricula' AND id != {$id} LIMIT 1";
        $resultadoMatricula = mysqli_query($db, $consultaMatricula);
        if ($resultadoMatricula && mysqli_num_rows($resultadoMatricula) > 0) {
            $errores['matricula'] = "Esta matrícula ya está registrada";
        }
    }

    //* Revisar que el arreglo de errores esté vacio 
    if (!array_filter($errores)) {
        //* Actualizar a la base de datos
        $query = "UPDATE administradores SET nombre = '{$nombre}', matricula = '{$matricula}', rol = '{$rol}' WHERE id = {$id}";
        $resultado = mysqli_query($db, $query);

        if ($resultado) {
            // Redireccionar al usuario
            header("Location: ../panel-administradores.php?resultado=3");
        }
    }
}

incluirTemplate('sidebar-formularios');
?>
<!-- Contenido Principal -->
<div class="container main--content">
    <div class="tabular--wrapper">
        <div class="tabular--botones">
            <a href="../panel-administradores.php">
                <button title="Volver" class="btnAgregar">
                    <i class="fas fa-arrow-left"></i> Volver
                </button>
            </a>
        </div>
        <div class="table--container">
            <form class="book-form" method="POST" enctype="multipart/form-data">
                <h1>Actualizar administrador</h1>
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
                        <label for="rol">Tipo de administrador:</label>
                        <select id="rol" name="rol">
                            <option selected disabled>Seleccionar</option>
                            <option value="1" <?php echo $rol === "1" ? 'selected' : '' ?>
                                style="text-transform: uppercase">ADMINISTRADOR GENERAL</option>
                            <option value="0" <?php echo $rol === "0" ? 'selected' : '' ?>
                                style="text-transform: uppercase">ADMINISTRADOR</option>
                        </select>
                        <?php if ($errores['rol']): ?>
                            <div class="alerta error"><?php echo $errores['rol']; ?></div>
                        <?php endif; ?>
                    </div>
                </div>
                <button type="submit" class="btnAceptado"><i class="fas fa-save" style="margin-right: 5px;"></i>Guardar
                    cambios</button>
            </form>
        </div>
    </div>
</div>
<?php
incluirTemplate('footer');
?>