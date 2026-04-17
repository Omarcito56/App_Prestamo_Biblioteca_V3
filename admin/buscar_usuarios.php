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

$sql = "
    SELECT 
        usuarios.id,
        usuarios.nombre, 
        usuarios.apellido, 
        usuarios.matricula, 
        usuarios.email,
        usuarios.carreraId,
        usuarios.especialidadId
    FROM 
        usuarios
    WHERE 
        (usuarios.nombre LIKE ? OR 
        usuarios.apellido LIKE ? OR 
        usuarios.matricula LIKE ?) AND
        usuarios.estatus = 1
    ORDER BY 
        usuarios.apellido ASC
";

$stmt = $db->prepare($sql);
$searchTerm = '%' . $query . '%';
$stmt->bind_param('sss', $searchTerm, $searchTerm, $searchTerm);
$stmt->execute();
$result = $stmt->get_result();

$pagina = $_GET['pagina'] ?? 1; // assume page 1 if not set
$contadorFilas = ($pagina - 1) * 20 + 1;

if ($result->num_rows > 0) {
    while ($usuario = $result->fetch_assoc()) {
?>
        <tr>
            <td class="textosm"><?php echo $contadorFilas; ?></td>
            <td class="textosm"><?php echo htmlspecialchars($usuario['apellido'] . ' ' . $usuario['nombre']); ?></td>
            <td class="textosm"><?php echo htmlspecialchars($usuario['matricula']); ?></td>
            <td class="textosm"><?php echo htmlspecialchars($usuario['carreraId']); ?></td>
            <td class="textosm"><?php echo htmlspecialchars($usuario['especialidadId']); ?></td>
            <td class="textosm"><?php echo htmlspecialchars($usuario['email']); ?></td>
            <td>
                <div class="botones--accion--container">
                    <a href="./prestamos/registrar-prestamo-interno.php?id=' . $usuario['id'] . '">
                        <button title="Prestamo" class="btnAceptado">Prestamo</button>
                    </a>
                </div>
            </td>
        </tr>
    <?php $contadorFilas++;
    }
} else {
    ?>
    <tr>
        <td colspan="7">No hay resultados</td>
    </tr>
<?php
}

$stmt->close();
$db->close();
?>