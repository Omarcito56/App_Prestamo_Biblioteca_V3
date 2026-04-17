<?php
require 'phpmailer.php';
require 'includes/funciones.php';
require 'includes/config/csrf.php';
$auth = usuarioAutenticado();

if (!$auth) {
  header('Location: iniciar-sesion.php');
  exit;
}

// Validando que el id sea un número
$id = $_GET['id'];
$id = filter_var($id, FILTER_VALIDATE_INT);

if (!$id) {
  header('Location: index.php');
  exit;
}

// Base de datos
require 'includes/config/database.php';
$db = conectarDB();

// Consulta para obtener los datos de los libros
$consultaLibros = "SELECT libros.*, 
                          idiomas.idioma AS idioma_nombre, 
                          secciones.nombre_seccion AS seccion_nombre, 
                          secciones.color AS seccion_color 
                   FROM libros 
                   LEFT JOIN idiomas ON libros.idiomaId = idiomas.id 
                   LEFT JOIN secciones ON libros.seccionId = secciones.id 
                   WHERE libros.id = ?";
$stmtLibro = $db->prepare($consultaLibros);
$stmtLibro->bind_param('i', $id);
$stmtLibro->execute();
$resultadoLibros = $stmtLibro->get_result();
$libro = mysqli_fetch_assoc($resultadoLibros);

$mensaje = '';

if (isset($_SESSION['id'])) {
  $usuarioId = $_SESSION['id'];
} else {
  header('Location: iniciar-sesion.php');
  exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  if (!verificarTokenCSRF()) {
    $mensaje = "<p class='alerta error'>Token de seguridad inválido. Recarga la página.</p>";
  } else {
  $cantidad = $_POST['cantidad'];

  $stmtUsuario = $db->prepare("SELECT * FROM usuarios WHERE id = ?");
  $stmtUsuario->bind_param('i', $usuarioId);
  $stmtUsuario->execute();
  $resultadoUsuario = $stmtUsuario->get_result();
  $usuario = mysqli_fetch_assoc($resultadoUsuario);

  $correoElectronico = $usuario['email'];

  // Verificar si el usuario ya tiene 2 reservas en total
  $stmtReservasTotales = $db->prepare("SELECT COUNT(*) as cantidad_reservas_totales FROM reservaciones WHERE Estudiantes_id = ?");
  $stmtReservasTotales->bind_param('i', $usuarioId);
  $stmtReservasTotales->execute();
  $resultadoReservasTotales = $stmtReservasTotales->get_result();
  $reservasTotales = mysqli_fetch_assoc($resultadoReservasTotales);

  if ($reservasTotales['cantidad_reservas_totales'] >= 2) {
    $mensaje = "<p class= 'alerta error'>Ya has alcanzado el límite de 2 reservas</p>";
  } else {
    // Verificar si el usuario ya ha pedido la cantidad máxima para este libro
    $stmtMismoLibro = $db->prepare("SELECT SUM(cantidad) as cantidad_reservas_mismo_libro FROM reservaciones WHERE Libros_id = ? AND Estudiantes_id = ?");
    $stmtMismoLibro->bind_param('ii', $id, $usuarioId);
    $stmtMismoLibro->execute();
    $resultadoReservasMismoLibro = $stmtMismoLibro->get_result();
    $reservasMismoLibro = mysqli_fetch_assoc($resultadoReservasMismoLibro);

    // Verificar si el usuario tiene préstamos activos
    $stmtPrestamos = $db->prepare("SELECT COUNT(*) as cantidad_prestamos_activos FROM prestamos WHERE Estudiantes_id = ? AND status = 1");
    $stmtPrestamos->bind_param('i', $usuarioId);
    $stmtPrestamos->execute();
    $resultadoPrestamosActivos = $stmtPrestamos->get_result();
    $prestamosActivos = mysqli_fetch_assoc($resultadoPrestamosActivos);

    if ($prestamosActivos['cantidad_prestamos_activos'] >= 2) {
      $mensaje = "<p class= 'alerta error'>Ya tienes 2 préstamos activos, no puedes realizar otra reservación.</p>";
    } elseif ($reservasMismoLibro['cantidad_reservas_mismo_libro'] < 2) {
      $stmtInsert = $db->prepare("INSERT INTO reservaciones (fecha_reservacion, Libros_id, Estudiantes_id, cantidad) VALUES (NOW(), ?, ?, ?)");
      $stmtInsert->bind_param('iii', $id, $usuarioId, $cantidad);
      $resultado = $stmtInsert->execute();

      if ($resultado) {
        // Obtener el nombre de la sección desde la base de datos
        $seccionId = $libro['seccionId'];
        $stmt = $db->prepare("SELECT nombre_seccion FROM secciones WHERE id = ?");
        $stmt->bind_param('i', $seccionId);
        $stmt->execute();
        $result = $stmt->get_result();
        $seccion = $result->fetch_assoc();
        $libro_seccion_nombre = $seccion['nombre_seccion'];

        $mensaje = "<p class='alerta exito'>Reservación realizada con éxito, revisa tu correo electrónico <strong>$correoElectronico</strong> para más información.</p>";

        $stmtStatus = $db->prepare("UPDATE libros SET status = 'Inactivo' WHERE id = ?");
        $stmtStatus->bind_param('i', $id);
        $stmtStatus->execute();

        // Enviar el correo electrónico
        enviarCorreoReserva($usuario, $libro, $cantidad, $libro_seccion_nombre);
        // Redirigir después de 5 segundos
        echo "<meta http-equiv='refresh' content='3;url=index.php'>";
      } else {
        $mensaje = "<p class= 'alerta error'>Error al realizar la reserva</p>";
      }
    } else {
      $mensaje = "<p class= 'alerta error'>Ya has alcanzado el límite de 2 reservaciones. Vista la sección de 'Reservaciones' para cancelar alguna.</p>";
    }
  }
  } // cierre del else de CSRF
}

incluirTemplate('header-user');
?>

<div class="container">
  <div class="paginacion_contenedor" style="justify-content: start">
    <a title="Volver a la página principal" href="index.php">&laquo</a>
  </div>
  <div class="detalles_contenedor">
    <div class="detalle_imagen">
      <img src="imagenes/<?php echo $libro['imagen']; ?>" alt="<?php echo $libro['titulo']; ?>"
        title="<?php echo $libro['titulo']; ?>" />
    </div>
    <div class="detalle_info">
      <h1><?php echo $libro['titulo']; ?></h1>
      <div class="detalle_estado">
        <p class="estado_texto" style="text-transform:uppercase">
          <?php
          echo $libro['status']
            ?>
        </p>
        <p id="isbn">CÓDIGO: # <?php echo $libro['codigo']; ?></p>

      </div>
      <hr />
      <?php echo $mensaje; ?>
      <div class="detalle_input">
        <p style="margin-bottom: 15px; font-size: 16px;"><strong>Disponibles en biblioteca:</strong> <span id="cantidadDisponible"><?php echo $libro['cantidad']; ?></span></p>
        <form method="POST">
          <?php echo generarTokenCSRF(); ?>
          <label for="cantidad" id="cantidadLabel">Cantidad a reservar:</label>
          <input style="border: none; width: 30px; font-weight: bold; font-size: 16px; background: transparent;" type="text" name="cantidad" id="cantidad" require value="1" readonly min="0">
          <button type="submit" id="reservar">Reservar</button>
        </form>
      </div>
      <p id="mensaje"></p>
      <div class="detalle_seccion">
        <h4>Sección: <span> <?php echo $libro['seccion_nombre']; ?></span></h4>
        <div class="detalle_color">
          <h4>Color:</h4>
          <button style="background-color: <?php echo $libro['seccion_color']; ?>" id="seccion_color"></button>
        </div>
      </div>
    </div>
  </div>
</div>

<!-- Caracteristicas del libro, reseñas e instrucciones de reservaciónes -->
<div class="container">
  <div class="mas-informacion" id="mas-informacion">
    <div class="tabs">
    </div>
    <div class="tab tab--active" id="caracteristicas">
      <h3 class="tab__titulo">Características</h3>
      <table>
        <tr>
          <th>Atributo</th>
          <th>Valor</th>
        </tr>
        <tr>
          <td>Título</td>
          <td><?php echo $libro['titulo']; ?></td>
        </tr>
        <tr>
          <td>Autor</td>
          <td><?php echo $libro['autor']; ?></td>
        </tr>
        <tr>
          <td>ISBN</td>
          <td><?php echo $libro['isbn']; ?></td>
        </tr>
        <tr>
          <td>Edición</td>
          <td><?php echo $libro['edicion']; ?></td>
        </tr>
        <tr>
          <td>Volumen</td>
          <td><?php echo $libro['volumen']; ?></td>
        </tr>
        <tr>
          <td>Idioma</td>
          <td style="text-transform: uppercase"><?php echo $libro['idioma_nombre']; ?></td>
        </tr>
        <tr>
          <td>Editorial</td>
          <td><?php echo $libro['editorial']; ?></td>
        </tr>
      </table>
    </div>
  </div>
</div>

<script>
  // Obtener la fecha actual
  var fecha = new Date();

  // Formatear la fecha actual
  var opciones = {
    weekday: 'long',
    year: 'numeric',
    month: 'long',
    day: 'numeric'
  };
  var fechaFormateada = fecha.toLocaleDateString('es-ES', opciones);

  // Calcular las fechas de viernes anterior, domingo próximo y lunes próximo
  // 0 = Domingo, 1 = Lunes, ..., 5 = Viernes, 6 = Sábado
  var diaSemana = fecha.getDay();
  var viernesAnterior = new Date(fecha);
  var domingoProximo = new Date(fecha);
  var lunesProximo = new Date(fecha);

  // Ajustar las fechas
  viernesAnterior.setDate(fecha.getDate() - ((diaSemana + 2) % 7)); // Retroceder al viernes anterior
  domingoProximo.setDate(fecha.getDate() + (7 - diaSemana) % 7); // Avanzar al próximo domingo
  lunesProximo.setDate(fecha.getDate() + ((8 - diaSemana) % 7)); // Avanzar al próximo lunes

  // Obtener los días, meses y años correspondientes
  var diaViernesAnterior = viernesAnterior.getDate();
  var mesViernesAnterior = viernesAnterior.toLocaleDateString('es-ES', {
    month: 'long'
  });
  var añoViernesAnterior = viernesAnterior.getFullYear();
  var diaDomingoProximo = domingoProximo.getDate();
  var mesDomingoProximo = domingoProximo.toLocaleDateString('es-ES', {
    month: 'long'
  });
  var añoDomingoProximo = domingoProximo.getFullYear();
  var diaLunesProximo = lunesProximo.getDate();
  var mesLunesProximo = lunesProximo.toLocaleDateString('es-ES', {
    month: 'long'
  });
  var añoLunesProximo = lunesProximo.getFullYear();

  // Verificar si el día está entre Sábado (6) y Domingo (0)
  if (diaSemana === 6 || diaSemana === 0) {
    // Deshabilitar los botones
    let btnReservar = document.getElementById('reservar');
    let selectCantidad = document.getElementById('cantidad');
    let cantidadLabel = document.getElementById('cantidadLabel');

    btnReservar.style.display = "none";
    selectCantidad.style.display = "none";
    cantidadLabel.style.display = "none";

    // Mostrar mensaje con la fecha actual y los días, meses y años de viernes, domingo y lunes
    document.getElementById('mensaje').innerText = `Las reservaciones están deshabilitadas durante el fin de semana. Se reanudarán el lunes ${diaLunesProximo} de ${mesLunesProximo} de ${añoLunesProximo}.`;
  }

  let cantidadDisponible = document.getElementById('cantidadDisponible');

  if (cantidadDisponible.innerText === "0") {
    let btnReservar = document.getElementById('reservar');
    let selectCantidad = document.getElementById('cantidad');
    let tituloCantidad = document.getElementById('tituloCantidad');
    let cantidadLabel = document.getElementById('cantidadLabel');

    btnReservar.style.display = "none";
    selectCantidad.style.display = "none";
    tituloCantidad.style.display = "none";
    cantidadLabel.style.display = "none";

    // Mostrar mensaje con que el libro no está dispobible
    document.getElementById('mensaje').innerText = `Actualmente no hay cantidad disponible para este libro.`;
  }
</script>

<footer>
  <div class="content-slim" style="margin-top: 50px;">
    <p> &copy; <?php echo date('Y'); ?> | Universidad Tecnológica de Tamaulipas Norte</p>
  </div>
  </div>
</footer>

<?php
//* Cerrar la conexión de la base de datos
mysqli_close($db);

incluirTemplate('footer');
?>