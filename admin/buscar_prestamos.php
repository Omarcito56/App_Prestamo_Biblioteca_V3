<?php
require '../includes/funciones.php';

$auth = adminAutenticado();

if (!$auth) {
    header('Location: login.php');
    exit;
}

require '../includes/config/database.php';
$db = conectarDB();

$query = $_GET['query'] ?? '';

$sql = "SELECT * FROM prestamos 
        WHERE status = '1' AND Libros_id IN (
            SELECT id FROM libros 
            WHERE titulo LIKE ? OR isbn LIKE ? OR codigo LIKE ?
        )";

$stmt = $db->prepare($sql);
$searchQuery = '%' . $query . '%';
$stmt->bind_param('sss', $searchQuery, $searchQuery, $searchQuery);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows > 0) {
    while ($prestamo = $result->fetch_assoc()) {
        // Consulta para obtener información adicional del libro y usuario asociado
        $consultaLibro = "SELECT libros.codigo, secciones.color 
                          FROM libros 
                          INNER JOIN secciones ON libros.seccionId = secciones.id 
                          WHERE libros.id = ?";
        $stmtLibro = $db->prepare($consultaLibro);
        $stmtLibro->bind_param('i', $prestamo['Libros_id']);
        $stmtLibro->execute();
        $resultadoLibro = $stmtLibro->get_result();
        $libro = $resultadoLibro->fetch_assoc();
        $stmtLibro->close();

        $consultaUsuario = "SELECT usuarios.nombre, usuarios.apellido, carreras.nombre_carrera AS carrera, especialidades.nombre_especialidad AS especialidad 
                            FROM usuarios 
                            LEFT JOIN carreras ON usuarios.carreraId = carreras.id 
                            LEFT JOIN especialidades ON usuarios.especialidadId = especialidades.id 
                            WHERE usuarios.id = ?";
        $stmtUsuario = $db->prepare($consultaUsuario);
        $stmtUsuario->bind_param('i', $prestamo['Estudiantes_id']);
        $stmtUsuario->execute();
        $resultadoUsuario = $stmtUsuario->get_result();
        $usuario = $resultadoUsuario->fetch_assoc();
        $stmtUsuario->close();

        echo '<tr>
                <td class="textosm">' . date('d/m/Y', strtotime($prestamo['fecha_prestamo'])) . '</td>
                <td class="textosm">' . date('d/m/Y', strtotime($prestamo['fecha_devolucion'])) . '</td>
                <td class="textosm">Prestamo</td>
                <td class="textosm">
                    <button style="background-color: ' . $libro['color'] . '" class="reservacion--libro"></button>
                    ' . $libro['codigo'] . '
                </td>
                <td class="textosm">' . $prestamo['cantidad'] . '</td>
                <td class="textosm">' . $usuario['apellido'] . ' ' . $usuario['nombre'] . '</td>
                <td class="textosm">' . $usuario['carrera'] . '</td>
                <td class="textosm">' . $usuario['especialidad'] . '</td>
                <td>
                    <div class="botones--accion--container">
                        <button title="Devuelto" type="button" class="btnAceptado" value="' . $prestamo['id'] . '" >Devuelto</button>
                  </div>
                </td>
            </tr>';
    }
} else {
    echo "<tr><td colspan='9'>No se encontraron resultados</td></tr>";
}

$stmt->close();
$db->close();
?>

<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script>
    $(document).ready(function() {
        $('.btnAceptado').on('click', function() {
            var prestamoId = $(this).val(); // Obtener el valor del atributo 'value'

            $.ajax({
                url: 'devolver_prestamo.php',
                method: 'POST',
                data: {
                    prestamoId: prestamoId
                },
                dataType: 'json',
                success: function(response) {
                    if (response.success) {
                        Swal.fire({
                            title: "Préstamo devuelto correctamente",
                            icon: "success"
                        }).then(() => {
                            window.location = "panel-prestamos.php"; // Redirige al usuario al panel de prestamos
                        });
                        // location.reload(); // Recargar la página para actualizar los datos
                    } else {
                        alert('Hubo un error al devolver el préstamo: ' + response.message);
                    }
                },
                error: function(xhr, status, error) {
                    console.log(xhr.responseText); // Mostrar la respuesta completa del servidor en la consola
                    alert('Error en la solicitud AJAX: ' + error); // Mostrar un mensaje de error genérico
                }
            });
        });
    });
</script>