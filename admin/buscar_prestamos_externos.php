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

$sql = "SELECT p.*, l.codigo AS codigoLibro, s.color AS colorSeccion 
        FROM prestamospresencial p 
        LEFT JOIN libros l ON p.codigoLibro = l.codigo 
        LEFT JOIN secciones s ON l.seccionId = s.id
        WHERE p.estatus = '1'";

if (!empty($query)) {
    $sql .= " AND (l.codigo LIKE ? OR p.nombreCompleto LIKE ?)";
}

$stmt = $db->prepare($sql);

if (!empty($query)) {
    $searchQuery = '%' . $query . '%';
    $stmt->bind_param('ss', $searchQuery, $searchQuery);
}

$stmt->execute();
$resultadoUsuario = $stmt->get_result();

if ($resultadoUsuario->num_rows > 0) {
    while ($prestamo = $resultadoUsuario->fetch_assoc()) {
        echo '<tr>
                <td class="textosm">' . date('d/m/Y', strtotime($prestamo['fechaPrestamo'])) . '</td>
                <td class="textosm">' . date('d/m/Y', strtotime($prestamo['fechaDevolucion'])) . '</td>
                <td class="textosm">Prestamo</td>
                <td class="textosm">
                    <button style="background-color: ' . htmlspecialchars($prestamo['colorSeccion']) . '" class="reservacion--libro"></button>
                    ' . htmlspecialchars($prestamo['codigoLibro']) . '
                </td>
                <td class="textosm">' . htmlspecialchars($prestamo['cantidad']) . '</td>
                <td class="textosm">' . htmlspecialchars($prestamo['nombreCompleto']) . '</td>
                <td class="textosm">' . htmlspecialchars($prestamo['email']) . '</td>
                <td>
                <div class="botones--accion--container">
                        <button title="Devuelto" type="button" class="btnAceptado" value="' . $prestamo['id'] . '" >Devuelto</button>
                </div>
                </td>
            </tr>';
    }
} else {
    echo "<tr><td colspan='8'>No se encontraron resultados</td></tr>";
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
                url: 'devolver_prestamo_presencial.php',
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
                            window.location = "panel-prestamos-presenciales.php"; // Redirige al usuario al panel de prestamos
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