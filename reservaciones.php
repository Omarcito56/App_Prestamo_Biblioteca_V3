<?php
require 'includes/funciones.php';
require 'includes/config/csrf.php';
$auth = usuarioAutenticado();

if (!$auth) {
    header('Location: iniciar-sesion.php');
    exit;
}

// Obtener el nombre del usuario de la sesión
$nombreUsuario = isset($_SESSION['nombre']) ? $_SESSION['nombre'] : 'Usuario';

// Convertir el nombre a minúsculas y luego aplicar ucfirst() a la primera letra
$nombreUsuario = ucwords(strtolower($nombreUsuario));

$matricula = isset($_SESSION['usuario']) ? $_SESSION['usuario'] : '';
$idusuario = isset($_SESSION['id']) ? $_SESSION['id'] : 0;

//* Importar la conexión 
require 'includes/config/database.php';
$db = conectarDB();

// Consulta para obtener las reservaciones del usuario
$sql = "SELECT r.*, l.titulo, l.codigo, l.autor, l.imagen 
        FROM reservaciones r 
        INNER JOIN libros l ON r.Libros_id = l.id 
        WHERE r.Estudiantes_id = ?";
$stmt = $db->prepare($sql);
$stmt->bind_param("i", $idusuario);
$stmt->execute();
$result = $stmt->get_result();

// Consulta para contar el número de reservaciones del usuario
$sqlCountReservaciones = "SELECT COUNT(*) as totalReservaciones FROM reservaciones WHERE Estudiantes_id = ?";
$stmtCountReservaciones = $db->prepare($sqlCountReservaciones);
$stmtCountReservaciones->bind_param("i", $idusuario);
$stmtCountReservaciones->execute();
$resultCountReservaciones = $stmtCountReservaciones->get_result();
$totalReservaciones = $resultCountReservaciones->fetch_assoc()['totalReservaciones'];

// Consulta para contar el número de préstamos del usuario con estado 1
$sqlCountPrestamos = "SELECT COUNT(*) as totalPrestamos FROM prestamos WHERE Estudiantes_id = ? AND status = 1";
$stmtCountPrestamos = $db->prepare($sqlCountPrestamos);
$stmtCountPrestamos->bind_param("i", $idusuario);
$stmtCountPrestamos->execute();
$resultCountPrestamos = $stmtCountPrestamos->get_result();
$totalPrestamos = $resultCountPrestamos->fetch_assoc()['totalPrestamos'];

incluirTemplate('header-user');
?>

<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <title>Mis Reservaciones</title>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11.4.10/dist/sweetalert2.all.min.js"></script>
</head>

<body>
    <div class="container">
        <h1>Mis Reservaciones</h1>
        <p style="line-height: 1.5;">Hola <?php echo $nombreUsuario ?>, bienvenido a la sección de reservaciones, aquí puedes ver todas las reservas que has realizado o si necesitas <strong>cancelar</strong> alguna reservación, puedes hacerlo fácilmente desde aquí.</p> <br>
        <p><strong>Recuerda: </strong>Puedes tener hasta 2 préstamos de libros activos.</p>
        <div class="contadores-usuarios" style="display: flex; margin-top: 30px; gap: 25px">
            <p><strong>Reservaciones: </strong><?php echo $totalReservaciones; ?></p>
            <p><strong>Préstamos: </strong><?php echo $totalPrestamos; ?></p>
        </div>
    </div>

    <div class="container">
        <div class="libros_contenedor" id="libros_contenedor">
            <?php while ($row = $result->fetch_assoc()): ?>
                <div class="libro-item">
                    <div class="libro-img">
                        <div class="libro-info">
                            <h3>FECHA DE RESERVACIÓN:</h3>
                            <p><?php echo date('d-m-Y', strtotime($row['fecha_reservacion'])); ?></p>
                        </div> <br>
                        <img src="imagenes/<?php echo $row['imagen']; ?>" alt="<?php echo $row['titulo']; ?>" />
                    </div>
                    <div class="libro-info">
                        <p>#<?php echo $row['codigo']; ?></p>
                        <h3><?php echo $row['titulo']; ?></h3>
                        <p><?php echo $row['autor']; ?></p>
                    </div>
                    <form action="eliminar_reservacion.php" method="POST" class="delete-form">
                        <?php echo generarTokenCSRF(); ?>
                        <input type="hidden" name="id_reservacion" value="<?php echo $row['id']; ?>">
                        <input type="submit" value="Cancelar" style="background-color: #e20e0e; padding: 8px; color: white; margin: 15px auto; display: block; border: none; outline: none; cursor: pointer;">
                    </form>
                </div>

            <?php endwhile; ?>
        </div>
    </div>

    <footer>
        <div class="content-slim" style="margin-top: 40px;">
            <p> &copy; <?php echo date('Y'); ?> | Universidad Tecnológica de Tamaulipas Norte</p>
        </div>
        </div>
    </footer>

    <script>
        // Script para mandar a llamar la alerta de confirmación
        document.addEventListener('DOMContentLoaded', function() {
            const deleteForms = document.querySelectorAll('.delete-form');
            deleteForms.forEach(function(form) {
                form.addEventListener('submit', function(event) {
                    event.preventDefault();
                    Swal.fire({
                        title: '¿Estás seguro?',
                        text: '¡Atención! Esta acción es permanente. No podrás recuperar tu reservación.',
                        icon: 'warning',
                        showCancelButton: true,
                        confirmButtonColor: '#3085d6',
                        cancelButtonColor: '#d33',
                        confirmButtonText: 'Sí, cancelar',
                        cancelButtonText: 'Cancelar'
                    }).then((result) => {
                        if (result.isConfirmed) {
                            form.submit();
                        }
                    });
                });
            });
        });
    </script>
</body>

</html>



<?php
incluirTemplate('footer');
?>

<?php
$stmt->close();
$db->close();
?>