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

// Conexión a la base de datos
require '../includes/config/database.php';
$db = conectarDB();

// Muestra un mensaje condicional
$resultado = $_GET["resultado"] ?? null;

// Consulta para contar el número total de préstamos activos
$countQueryPrestamos = "SELECT COUNT(*) AS total_prestamos FROM prestamospresencial WHERE estatus = '1'";
$resultadoCountPrestamos = mysqli_query($db, $countQueryPrestamos);
$totalPrestamos = mysqli_fetch_assoc($resultadoCountPrestamos)['total_prestamos'];

// Consulta para obtener los datos de los préstamos junto con el color de la sección del libro
$consultaPrestamos = "
  SELECT pp.*, s.color
  FROM prestamospresencial pp
  INNER JOIN libros l ON pp.codigoLibro = l.codigo
  INNER JOIN secciones s ON l.seccionId = s.id
  WHERE pp.estatus = 1 AND pp.seccionId = s.id
";

$resultadoPrestamos = mysqli_query($db, $consultaPrestamos);

// Verificar si la consulta tuvo éxito
if (!$resultadoPrestamos) {
  die('Consulta fallida: ' . mysqli_error($db));
}

incluirTemplate('sidebar');
?>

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
      <h2>Panel de préstamos externos</h2>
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
            <span class="title"> Préstamos activos </span>
            <span class="amount--value" id="numPrestamos"><?php echo $totalPrestamos; ?></span>
          </div>
        </div>
      </div>
    </div>
  </div>

  <div class="card--container">
    <h3 class="main--title">Devolución Rápida</h3>
    <div class="card--wrapper">
      <div class="payment--card" style="width: 100%; display: flex; align-items: center; gap: 20px;">
        <div style="flex: 1;">
          <label for="barcodeInput" style="display: block; font-weight: bold; margin-bottom: 5px; color: #333;">Escanear
            Código de Barras (ID Libro):</label>
          <input type="text" id="barcodeInput" placeholder="Escanea o escribe el ID del libro y presiona Enter..."
            autofocus
            style="width: 100%; padding: 12px; font-size: 16px; border: 2px solid #09a787; border-radius: 5px; outline: none;">
          <small style="color: #666;">Presiona <strong>Enter</strong> para procesar la devolución
            automáticamente.</small>
        </div>
        <div id="barcodeStatus" style="font-weight: bold; color: #666;">Esperando lectura...</div>
      </div>
    </div>
  </div>

  <div class="tabular--wrapper">
    <h3 class="main--title">Préstamos externos</h3>
    <div class="tabular--botones">
      <a href="./prestamos/registrar-prestamo.php">
        <button title="Registrar Prestamo" class="btnAgregar">
          <i class="fas fa-plus"></i> Registrar préstamo
        </button>
      </a>
      <?php if ($rolAdministrador == 1): ?>
        <a title="Exportar PDF" id="btnPDF" href="Reporte de prestamos presenciales.php" target="_blank"><i
            class="fas fa-file-pdf"></i> Exportar PDF</a>
        <a title="Exportar Excel" id="btnExcel" href="Reporte de prestamos presenciales excel.php" target="_blank"><i
            class="fas fa-file-pdf"></i> Exportar PDF</a>
      <?php endif; ?>
    </div>
    <?php if (intval($resultado) === 1): ?>
      <p class="alerta exito fade-out">Libro entregado correctamente</p>
    <?php elseif (intval($resultado) === 2): ?>
      <p class="alerta exito fade-out">Libro devuelto correctamente</p>
    <?php endif; ?>
    <div class="table--container">
      <table>
        <thead>
          <tr>
            <th>Fecha de préstamo</th>
            <th>Fecha de devolución</th>
            <th>Estatus</th>
            <th>Código</th>
            <th>Disponibles</th>
            <th>Usuario</th>
            <th>Correo electrónico</th>
            <?php if ($rolAdministrador == 1): ?>
              <th>Entregado por</th>
            <?php endif; ?>
            <th>Acciones</th>
          </tr>
        </thead>
        <tbody id="tablaPrestamos">
          <?php if (mysqli_num_rows($resultadoPrestamos) > 0): ?>
            <?php while ($prestamo = mysqli_fetch_assoc($resultadoPrestamos)): ?>
              <tr>
                <td class="textosm"><?php echo date('d/m/Y', strtotime($prestamo['fechaPrestamo'])); ?></td>
                <td class="textosm"><?php echo date('d/m/Y', strtotime($prestamo['fechaDevolucion'])); ?></td>

                <td class="textosm">
                  <?php
                  if ($prestamo['estatus'] === '1') {
                    echo "Préstamo";
                  } elseif ($prestamo['estatus'] === '2') {
                    echo "Devuelto";
                  }
                  ?>
                </td>

                <td class="textosm">
                  <button style="background-color: <?php echo htmlspecialchars($prestamo['color']); ?>"
                    class="reservacion--libro"></button>
                  <?php echo htmlspecialchars($prestamo['codigoLibro']); ?>
                </td>
                <td><?php echo htmlspecialchars($prestamo['cantidad']); ?></td>
                <td class="textosm"><?php echo htmlspecialchars($prestamo['nombreCompleto']); ?></td>
                <td class="textosm"><a target="_blank"
                    href="mailto:<?php echo htmlspecialchars($prestamo['email']); ?>?subject=📚 ¡No olvides devolver tu libro!"><?php echo htmlspecialchars($prestamo['email']); ?></a>
                </td>
                <?php if ($rolAdministrador == 1): ?>
                  <td><?php echo htmlspecialchars($prestamo['entregado']); ?></td>
                <?php endif; ?>
                <td>
                  <div class="botones--accion--container">
                    <button title="Devuelto" type="button" class="btnAceptado"
                      value="<?php echo $prestamo['id']; ?>">Devuelto</button>
                  </div>
                </td>
              </tr>
            <?php endwhile; ?>
          <?php else: ?>
            <tr>
              <td colspan="8">No hay préstamos activos</td>
            </tr>
          <?php endif; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>

<!-- Script para la búsqueda -->
<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script>
  $(document).ready(function () {
    $('.btnAceptado').on('click', function () {
      var prestamoId = $(this).val(); // Obtener el valor del atributo 'value'

      $.ajax({
        url: 'devolver_prestamo_presencial.php',
        method: 'POST',
        data: {
          prestamoId: prestamoId
        },
        dataType: 'json',
        success: function (response) {
          if (response.success) {
            Swal.fire({
              title: "¡Libro devuelto!",
              icon: "success"
            }).then(() => {
              window.location = "panel-prestamos-presenciales.php?resultado=2"; // Redirige al usuario al panel de prestamos
            });
            // location.reload(); // Recargar la página para actualizar los datos
          } else {
            alert('Hubo un error al devolver el préstamo: ' + response.message);
          }
        },
        error: function (xhr, status, error) {
          console.log(xhr.responseText); // Mostrar la respuesta completa del servidor en la consola
          alert('Error en la solicitud AJAX: ' + error); // Mostrar un mensaje de error genérico
        }
      });
    });
  });

  $(document).ready(function () {
    $('#buscar').on('input', function () {
      var query = $(this).val();
      $.ajax({
        url: 'buscar_prestamos_externos.php',
        method: 'GET',
        data: {
          query: query
        },
        success: function (data) {
          $('#tablaPrestamos').html(data);
        }
      });
    });

    // Lógica para Devolución por Código de Barras (ID) Presencial
    $('#barcodeInput').on('keypress', function (e) {
      if (e.which == 13) { // Detectar tecla Enter
        e.preventDefault();
        var libroId = $(this).val().trim();

        if (!libroId) return;

        $('#barcodeStatus').html('<span style="color: blue;"><i class="fas fa-spinner fa-spin"></i> Procesando...</span>');
        $(this).prop('disabled', true);

        $.ajax({
          url: 'devolver_por_id_presencial.php',
          method: 'POST',
          data: { libro_id: libroId },
          dataType: 'json',
          success: function (response) {
            $('#barcodeInput').prop('disabled', false).val('').focus(); // Limpiar y enfocar

            if (response.success) {
              Swal.fire({
                title: "¡Devolución Exitosa!",
                text: response.message,
                icon: "success",
                timer: 2000,
                showConfirmButton: false
              }).then(() => {
                location.reload();
              });
              $('#barcodeStatus').html('<span style="color: green;">✔ Último: ' + response.data.titulo + ' devuelto.</span>');
            } else {
              if (response.message === 'multiple_loans') {
                Swal.fire({
                  title: "Atención: Múltiples Préstamos",
                  html: "Hay <strong>" + response.count + "</strong> préstamos externos activos para el código <em>" + response.titulo + "</em>.<br>Por favor, realiza la devolución manualmente en la lista de abajo confirmando el usuario.",
                  icon: "warning"
                });
                $('#barcodeStatus').html('<span style="color: orange;">⚠ Múltiples préstamos detectados.</span>');
              } else {
                Swal.fire({
                  title: "Error",
                  text: response.message,
                  icon: "error"
                });
                $('#barcodeStatus').html('<span style="color: red;">✘ Error: ' + response.message + '</span>');
              }
            }
          },
          error: function (xhr, status, error) {
            $('#barcodeInput').prop('disabled', false).focus();
            console.error(xhr.responseText);
            Swal.fire("Error de Conexión", "No se pudo contactar con el servidor.", "error");
            $('#barcodeStatus').html('<span style="color: red;">✘ Error de conexión.</span>');
          }
        });
      }
    });
  });
</script>

<?php
// Cerrar la conexión a base de datos
mysqli_close($db);

incluirTemplate('footer');
?>