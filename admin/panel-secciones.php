<?php
require '../includes/funciones.php';

$auth = adminAutenticado();

if (!$auth) {
  header('Location: login.php');
  exit;
}

// Obtener el nombre del administrador de la sesión
$nombreAdministrador = isset($_SESSION['nombre']) ? $_SESSION['nombre'] : 'Usuario';

// Verificar el rol del administrador
$rolAdministrador = isset($_SESSION['rol']) ? $_SESSION['rol'] : null;

// Verificar el rol del administrador
$idAdministrador = isset($_SESSION['id']) ? $_SESSION['id'] : null;

//* Conexión a la base de datos
require '../includes/config/database.php';
$db = conectarDB();

//? Consulta de secciones
$consultaSecciones = "SELECT * FROM secciones";
$resultadoSecciones = mysqli_query($db, $consultaSecciones);

// Muestra un mensaje condicional
$resultado = $_GET["resultado"] ?? null;

if ($_SERVER['REQUEST_METHOD'] === "POST") {
  $id = $_POST['id'];
  $id = filter_var($id, FILTER_VALIDATE_INT);

  if ($id) {
    // Elimina la sección
    $query = "DELETE FROM secciones WHERE id = {$id}";

    $resultado = mysqli_query($db, $query);

    if ($resultado) {
      header('Location: panel-secciones.php?resultado=3');
    }
  }
}

incluirTemplate('sidebar');
?>

<!-- Contenido Principal -->
<div class="container main--content">
  <div class="header--wrapper">
    <div class="header--title">
      <span style="display: flex; border: 2.3px solid #09a787; padding: 2px; margin-bottom: 10px; border-radius: 5px; color: #09a787; width: 230px; text-transform: uppercase">
        <?php if ($rolAdministrador === '1') {
          echo 'Administrador general';
        } else {
          echo 'Administrador';
        } ?>
      </span>
      <span>Bienvenido, <?php echo ($nombreAdministrador); ?></span>
      <h2>Panel de secciones</h2>
    </div>
    <div class="user--info">
      <div class="search--box">
        <i class="fas fa-search"></i>
        <input type="text" id="buscar" placeholder="Buscar" />
      </div>
      <img src="../public/img/logouttn.png" alt="Foto de perfil" />
    </div>
  </div>

  <div class="tabular--wrapper">
    <h3 class="main--title">Secciones</h3>
    <div class="tabular--botones">
      <a href="./secciones/crear-seccion.php">
        <button title="Añadir Sección" class="btnAgregar">
          <i class="fas fa-plus"></i> Registrar sección
        </button>
      </a>
    </div>
    <?php if (intval($resultado) === 1): ?>
      <p class="alerta exito fade-out">Sección agregada correctamente</p>
    <?php elseif (intval($resultado) === 2): ?>
      <p class="alerta exito fade-out">Sección actualizada correctamente</p>
    <?php elseif (intval($resultado) === 3): ?>
      <p class="alerta exito fade-out">Sección eliminada correctamente</p>
    <?php endif; ?>
    <div class="table--container">
      <table>
        <thead>
          <tr>
            <th>#</th>
            <th>Sección</th>
            <th>Color</th>
            <th>Acciones</th>
          </tr>
        </thead>
        <tbody id="resultadoBusqueda">
          <?php $fila = 1;
          while ($seccion = mysqli_fetch_assoc($resultadoSecciones)): ?>
            <tr>
              <td><?php echo $fila; ?></td>
              <td><?php echo $seccion['nombre_seccion']; ?></td>
              <td>
                <button title="<?php echo $seccion['nombre_seccion']; ?>" style="background-color: <?php echo $seccion['color']; ?>" class="reservacion--libro"></button>
              </td>
              <td>
                <div class="botones--accion--container">
                  <a href="./secciones/actualizar-seccion.php?id=<?php echo $seccion['id']; ?>">
                    <button title="Editar" class="btnAceptado">Editar</button>
                  </a>
                  <form id="eliminar-form-<?php echo $seccion['id']; ?>" method="POST">
                    <input type="hidden" name="id" value="<?php echo $seccion['id']; ?>">
                    <button type="button" title="Eliminar" class="btnCancelar" onclick="confirmarEliminacion(<?php echo $seccion['id']; ?>, '<?php echo addslashes($seccion['nombre_seccion']); ?>')">Eliminar</button>
                  </form>
                </div>
              </td>
            </tr>
          <?php $fila++;
          endwhile ?>
        </tbody>
      </table>
    </div>
  </div>
</div>
</div>

<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script>
  $(document).ready(function() {
    $('#buscar').on('input', function() {
      var query = $(this).val();
      $.ajax({
        url: 'buscar_secciones.php',
        method: 'GET',
        data: {
          query: query
        },
        success: function(data) {
          $('#resultadoBusqueda').html(data);
        }
      });
    });
  });

  function confirmarEliminacion(id, titulo) {
    Swal.fire({
      title: `¿Estás seguro de eliminar la sección de "${titulo}"?`,
      text: "¡No podrás revertir esto!",
      icon: "warning",
      showCancelButton: true,
      confirmButtonColor: "#3085d6",
      cancelButtonColor: "#d33",
      confirmButtonText: "¡Sí, elimínala!"
    }).then((result) => {
      if (result.isConfirmed) {
        document.getElementById('eliminar-form-' + id).submit();
      }
    });
  }
</script>

<?php
//* Cerramos la conexión a la base de datos
mysqli_close($db);

incluirTemplate('footer');

?>