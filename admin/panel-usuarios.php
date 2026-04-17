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

// Conexión a la base de datos
require '../includes/config/database.php';
$db = conectarDB();

// Determinar la página actual
$pagina = isset($_GET['pagina']) ? (int) $_GET['pagina'] : 1;

// Calcular el offset para la consulta SQL
$offset = ($pagina - 1) * 20;

// Obtener la sección seleccionada
$carreraId = $_GET['carrera'] ?? null;

// Obtener el estado seleccionado
$especialidadId = $_GET['especialidad'] ?? null;

// Construir la consulta de datos
$query = "SELECT 
    usuarios.id,
    usuarios.nombre, 
    usuarios.apellido, 
    usuarios.matricula, 
    usuarios.email,
    usuarios.carreraId,
    usuarios.especialidadId
  FROM 
    usuarios
  WHERE usuarios.estatus = 1
  ";

// Agregar filtros a la consulta si existen
$conditions = [];
if ($carreraId) {
  $conditions[] = "usuarios.carreraId = " . intval($carreraId);
}
if ($especialidadId) {
  $conditions[] = "usuarios.especialidadId = " . intval($especialidadId);
}

if (count($conditions) > 0) {
  $query .= " WHERE " . implode(" AND ", $conditions);
}

$query .= " ORDER BY usuarios.apellido ASC LIMIT $offset, 20";

// Ejecutar la consulta de usuarios
$resultadoUsuarios = mysqli_query($db, $query);

// Consulta para contar el número total de usuarios
$countQuery = "SELECT COUNT(*) AS total_usuarios FROM usuarios WHERE usuarios.estatus = 1";

if (count($conditions) > 0) {
  $countQuery .= " WHERE " . implode(" AND ", $conditions);
}

$resultadoCount = mysqli_query($db, $countQuery);
$totalUsuarios = mysqli_fetch_assoc($resultadoCount)['total_usuarios'];

// Calcular el número total de páginas
$totalPaginas = ceil($totalUsuarios / 20);

// Muestra un mensaje condicional
$resultado = $_GET["resultado"] ?? null;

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
      <span>Bienvenido, <?php echo ($nombreAdministrador); ?></span>
      <h2>Panel de usuarios</h2>
    </div>
    <div class="user--info">
      <div class="search--box">
        <i class="fas fa-search"></i>
        <input type="text" id="buscar" placeholder="Buscar" />
      </div>
      <img src="../public/img/logouttn.png" alt="Foto de perfil" />
    </div>
  </div>
  <div class="card--container">
    <h3 class="main--title">Datos actuales</h3>
    <div class="card--wrapper">
      <div class="payment--card">
        <div class="card--header">
          <div class="amount">
            <span class="title"> Total de usuarios </span>
            <span class="amount--value"><?php echo $totalUsuarios; ?></span>
          </div>
        </div>
      </div>
    </div>
  </div>
  <div class="tabular--wrapper">

    <?php if ($rolAdministrador == 1): ?>

      <h3 class="main--title">Importar usuarios</h3>
      <div class="tabular--botones">
        <form action="importar_usuarios.php" method="POST" enctype="multipart/form-data">
          <input style="border: 1px solid #ccc; padding: .5rem; border-radius: 5px; margin-bottom: 10px" type="file"
            name="archivo_excel" accept=".xlsx,.xls,.xlsm,.xlsb,.xla" required>
          <button title="Subir archivo" type="submit" id="btnExcel"><i class="fas fa-file-excel"></i> Subir
            archivo</button>
        </form>
        <form id="formEliminarUsuarios" action="eliminar_usuarios.php" method="POST">
          <button title="Eliminar usuarios" type="button" id="btnPDF" onclick="confirmarEliminacion()"><i
              class="fas fa-trash"></i> Eliminar usuarios</button>
          <a title="Exportar PDF" id="btnPDF" href="Reporte de usuarios.php" target="_blank"><i
              class="fas fa-file-pdf"></i> Exportar PDF</a>
          <a title="Exportar Excel" id="btnExcel" href="Reporte de usuarios excel.php" target="_blank"><i
              class="fas fa-file-pdf"></i> Exportar Excel</a>
        </form>
      </div>

      <?php if (intval($resultado) === 1): ?>
        <p class="alerta exito fade-out">Usuarios eliminados correctamente</p>
      <?php elseif (intval($resultado) === 2): ?>
        <p class="alerta exito fade-out">Usuarios importados correctamente</p>
      <?php endif; ?>

    <?php endif; ?>
    <div class="table--container">
      <table>
        <thead>
          <tr>
            <th>#</th>
            <th>Nombre</th>
            <th>Matrícula</th>
            <th>Carrera</th>
            <th>Especialidad</th>
            <th>Correo electrónico</th>
            <th>Acciones</th>
          </tr>
        </thead>
        <tbody id="usuarios-tbody">
          <?php
          // Calcular el número inicial de la fila en función de la página actual
          $contadorFilas = ($pagina - 1) * 20 + 1;
          if (mysqli_num_rows($resultadoUsuarios) > 0):
            while ($usuario = mysqli_fetch_assoc($resultadoUsuarios)): ?>
              <tr>
                <td class="textosm"><?php echo $contadorFilas; ?></td>
                <td class="textosm"><?php echo ($usuario['apellido'] . " " . $usuario['nombre']); ?></td>
                <td class="textosm"><?php echo ($usuario['matricula']); ?></td>
                <td class="textosm"><?php echo ($usuario['carreraId']); ?></td>
                <td class="textosm"><?php echo ($usuario['especialidadId']); ?></td>
                <td class="textosm"><a target="_blank"
                    href="mailto:<?php echo $usuario['email']; ?>"><?php echo $usuario['email']; ?></a></td>
                <td>
                  <div class="botones--accion--container">
                    <a href="./prestamos/registrar-prestamo-interno.php?id=<?php echo $usuario['id']; ?>">
                      <button title="Prestamo" class="btnAceptado">Préstamo</button>
                    </a>
                  </div>
                </td>
              </tr>
              <?php $contadorFilas++;
            endwhile;
          else: ?>
            <tr>
              <td colspan="7">No hay resultados</td>
            </tr>
          <?php endif; ?>
        </tbody>
      </table>
    </div>

    <!-- Paginación -->
    <div class="paginacion_contenedor">
      <?php if ($pagina > 1): ?>
        <a href="?pagina=<?php echo $pagina - 1; ?><?php if ($carreraId)
               echo "&carrera=" . $carreraId; ?><?php if ($especialidadId)
                     echo "&especialidad=" . $especialidadId; ?>">&laquo;
          Anterior</a>
      <?php endif; ?>

      <?php
      $maxLinks = 5; // Número máximo de enlaces de página que se mostrarán
      
      // Calcula el rango de páginas a mostrar
      $start = max(1, $pagina - floor($maxLinks / 2));
      $end = min($totalPaginas, $start + $maxLinks - 1);

      if ($start > 1) {
        echo '<a href="?pagina=1' . ($carreraId ? "&carrera=" . $carreraId : "") . ($especialidadId ? "&especialidad=" . $especialidadId : "") . '">1</a>';
        if ($start > 2) {
          echo '<span>...</span>';
        }
      }

      for ($i = $start; $i <= $end; $i++): ?>
        <a href="?pagina=<?php echo $i; ?><?php if ($carreraId)
             echo "&carrera=" . $carreraId; ?><?php if ($especialidadId)
                   echo "&especialidad=" . $especialidadId; ?>" class="<?php if ($i == $pagina)
                         echo 'active'; ?>"><?php echo $i; ?></a>
      <?php endfor; ?>

      <?php
      if ($end < $totalPaginas) {
        if ($end < $totalPaginas - 1) {
          echo '<span>...</span>';
        }
        echo '<a href="?pagina=' . $totalPaginas . ($carreraId ? "&carrera=" . $carreraId : "") . ($especialidadId ? "&especialidad=" . $especialidadId : "") . '">' . $totalPaginas . '</a>';
      }
      ?>

      <?php if ($pagina < $totalPaginas): ?>
        <a href="?pagina=<?php echo $pagina + 1; ?><?php if ($carreraId)
               echo "&carrera=" . $carreraId; ?><?php if ($especialidadId)
                     echo "&especialidad=" . $especialidadId; ?>">Siguiente
          &raquo;</a>
      <?php endif; ?>
    </div>
  </div>
</div>

<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>

<!-- Script para la búsqueda -->
<script>
  $(document).ready(func tion () {
    $('#buscar').on('input', fun ction () {
      var query = $(this).val();
      $.ajax({
        url: 'buscar_usuarios.php',
        method: 'GET',
        data: {
          query: query
        },
        success: fu nction (data) {
          $('#usuarios-tbody').html(data);
        }
      });
    });
  });

  document.querySelector('.selectCarrera').addEventListener('change', f unction () {
    const carreraId = this.value;
    const urlParams = new URLSearchParams(window.location.search);
    urlParams.set('carrera', carreraId);
    window.location.search = urlParams.toString();
  });

  document.querySelector('.selectEspecialidad').addEventListener('change',  function () {
    const especialidadId = this.value;
    const urlParams = new URLSearchParams(window.location.search);
    urlParams.set('especialidad', especialidadId);
    window.location.search = urlParams.toString();
  });

  function confirmarEliminacion() {
    Swal.fire({
      title: '¿Estás seguro?',
      text: "Esta acción eliminará todos los usuarios automáticamente. Esta acción no se puede deshacer.",
      icon: 'warning',
      showCancelButton: true,
      confirmButtonColor: '#3085d6',
      cancelButtonColor: '#d33',
      confirmButtonText: 'Sí, eliminar usuarios'
    }).then((result) => {
      if (result.isConfirmed) {
        // Enviar el formulario para eliminar todos los usuarios
        document.getElementById('formEliminarUsuarios').submit();
      }
    });
  }
</script>
<?php
mysqli_close($db);
incluirTemplate('footer');
?>