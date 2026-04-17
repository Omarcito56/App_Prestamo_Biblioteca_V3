<?php
require '../includes/funciones.php';

$auth = adminAutenticado();

if (!$auth) {
    header('Location: login.php');
    exit;
}

require '../includes/config/database.php';
$db = conectarDB();

$query = isset($_GET['query']) ? $_GET['query'] : '';

$sql = "SELECT * FROM secciones WHERE nombre_seccion LIKE ?";
$stmt = $db->prepare($sql);
$searchQuery = '%' . $query . '%';
$stmt->bind_param('s', $searchQuery);
$stmt->execute();
$resultado = $stmt->get_result();

if ($resultado->num_rows > 0) {
    while ($seccion = $resultado->fetch_assoc()) {
        echo "<tr>
                <td>" . htmlspecialchars($seccion['nombre_seccion']) . "</td>
                <td>
                    <button title='" . htmlspecialchars($seccion['nombre_seccion']) . "' style='background-color: " . htmlspecialchars($seccion['color']) . "' class='reservacion--libro'></button>
                </td>
                <td>
                    <div class='botones--accion--container'>
                        <a href='./secciones/actualizar-seccion.php?id=" . $seccion['id'] . "'>
                            <button title='Editar' class='btnAceptado'>Editar</button>
                        </a>
                        <form id='eliminar-form-" . $seccion['id'] . "' method='POST'>
                            <input type='hidden' name='id' value='" . $seccion['id'] . "'>
                            <button type='button' title='Eliminar' class='btnCancelar' onclick='confirmarEliminacion(" . $seccion['id'] . ", \"" . addslashes($seccion['nombre_seccion']) . "\")'>Eliminar</button>
                        </form>
                    </div>
                </td>
              </tr>";
    }
} else {
    echo "<tr><td colspan='3'>No se encontraron resultados</td></tr>";
}
