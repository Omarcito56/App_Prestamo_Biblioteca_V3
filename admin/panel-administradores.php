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

$idAdministrador = isset($_SESSION['id']) ? $_SESSION['id'] : null;

// Conexión a base de datos
require '../includes/config/database.php';
$db = conectarDB();

$query = "SELECT * FROM administradores";
$resultado = mysqli_query($db, $query);

// Muestra un mensaje condicional
$resultadoMensaje = $_GET["resultado"] ?? null;

if ($_SERVER['REQUEST_METHOD'] === "POST") {
  $id = $_POST['id'];
  $id = filter_var($id, FILTER_VALIDATE_INT);

  if ($id) {
    // Elimina el administrador
    $query = "DELETE FROM administradores WHERE id = {$id}";

    $resultado = mysqli_query($db, $query);

    if ($resultado) {
      header('Location: panel-administradores.php?resultado=2');
    }
  }
}

incluirTemplate('sidebar');
?>

<!-- Contenido Principal -->
<div class="container main--content">
  <div class="header--wrapper">
    <div class="header--title">
      <span
        style="display: flex; border: 2.3px solid #09a787; padding: 2px; margin-bottom: 10px; border-radius: 5px; color: #09a787; width: 230px; text-transform: uppercase">
        <?php if ($rolAdministrador === '1') {
          echo 'Administrador general';
        } else {
          echo 'Administrador';
        } ?>
      </span>
      <span>Bienvenido, <?php echo htmlspecialchars($nombreAdministrador); ?></span>
      <h2>Panel de administradores</h2>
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
    <h3 class="main--title">Administradores</h3>
    <div class="tabular--botones">
      <a href="./administradores/crear-administrador.php">
        <button title="Añadir Administrador" class="btnAgregar">
          <i class="fas fa-plus"></i> Registrar administrador
        </button>
      </a>
    </div>
    <?php if (intval($resultadoMensaje) === 1): ?>
      <p class="alerta exito fade-out">Administrador agregado correctamente</p>
    <?php elseif (intval($resultadoMensaje) === 2): ?>
      <p class="alerta exito fade-out">Administrador eliminado correctamente</p>
    <?php elseif (intval($resultadoMensaje) === 3): ?>
      <p class="alerta exito fade-out">Administrador actualizado correctamente</p>
    <?php endif; ?>
    <div class="table--container">
      <table>
        <thead>
          <tr>
            <th>#</th>
            <th>Nombre</th>
            <th>Matrícula</th>
            <th>Tipo de administrador</th>
            <th>Acciones</th>
          </tr>
        </thead>
        <tbody id="resultadoBusqueda">
          <?php $fila = 1;
          while ($administrador = mysqli_fetch_assoc($resultado)): ?>
            <tr>
              <td><?php echo $fila; ?></td>
              <td><?php echo htmlspecialchars($administrador['nombre']); ?></td>
              <td><?php echo htmlspecialchars($administrador['matricula']); ?></td>
              <td>
                <?php if ($administrador['rol'] == 1) {
                  echo "ADMINISTRADOR GENERAL";
                } else {
                  echo "ADMINISTRADOR";
                }
                ; ?>

              </td>
              <td>
                <div class="botones--accion--container">
                  <a href="./administradores/actualizar-administrador.php?id=<?php echo $administrador['id']; ?>">
                    <button title="Editar" class="btnAceptado">Editar</button>
                  </a>
                  <form id="eliminar-form-<?php echo $administrador['id']; ?>" method="POST">
                    <input type="hidden" name="id" value="<?php echo $administrador['id']; ?>">
                    <button type="button" title="Eliminar" class="btnCancelar"
                      onclick="confirmarEliminacion(<?php echo $administrador['id']; ?>, '<?php echo addslashes($administrador['nombre']); ?>')">Eliminar</button>
                  </form>
                </div>
              </td>
            </tr>
            <?php $fila++;
          endwhile; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>

<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script>
  $(document).ready(function () {
    $('#buscar').on('input', function () {
      var query = $(this).val();
      $.ajax({
        url: 'buscar_administradores.php',
        method: 'GET',
        data: {
          query: query
        },
        success: function (data) {
          $('#resultadoBusqueda').html(data);
        }
      });
    });
  });

  function confirmarEliminacion(id, titulo) {
    Swal.fire({
      title: `¿Estás seguro de eliminar al administrador "${titulo}"?`,
      text: "¡No podrás revertir esto!",
      icon: "warning",
      showCancelButton: true,
      confirmButtonColor: "#3085d6",
      cancelButtonColor: "#d33",
      confirmButtonText: "¡Sí, elimínalo!"
    }).then((result) => {
      if (result.isConfirmed) {
        document.getElementById('eliminar-form-' + id).submit();
      }
    });
  }
</script>

<?php
incluirTemplate('footer');
?>