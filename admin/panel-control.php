<?php
require '../vendor/autoload.php';
require '../includes/funciones.php';


use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;
use Dotenv\Dotenv;

$dotenv = Dotenv::createImmutable(__DIR__ . '/../');
$dotenv->load();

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

require '../includes/config/database.php';
// Conexión a base de datos
$db = conectarDB();

$queryOldReservations = "SELECT 
                         r.id AS reserva_id, 
                         r.Estudiantes_id, 
                         l.id AS Libros_id,  
                         l.titulo, 
                         l.autor, 
                         l.codigo,
                         l.cantidad, 
                         s.nombre_seccion AS seccion_nombre,  
                         u.email, 
                         u.nombre AS usuario_nombre
                       FROM 
                         reservaciones r
                       JOIN 
                         usuarios u ON r.Estudiantes_id = u.id
                       JOIN 
                         libros l ON r.Libros_id = l.id
                       JOIN 
                         secciones s ON l.seccionId = s.id
                       WHERE 
                         r.fecha_reservacion < CURRENT_DATE";

$resultadoOldReservations = mysqli_query($db, $queryOldReservations);

while ($reserva = mysqli_fetch_assoc($resultadoOldReservations)) {
  $reservaId = $reserva['reserva_id'];
  $usuarioId = $reserva['Estudiantes_id'];
  $libroId = $reserva['Libros_id'];
  $librotitulo = $reserva['titulo'];
  $libroautor = $reserva['autor'];
  $librocodigo = $reserva['codigo'];
  $librocantidad = $reserva['cantidad'];
  $libroseccion = $reserva['seccion_nombre'];
  $usuarioEmail = $reserva['email'];
  $usuarioNombre = $reserva['usuario_nombre'];


  // Eliminar la reservación
  $stmtDeleteOld = $db->prepare("DELETE FROM reservaciones WHERE id = ?");
  $stmtDeleteOld->bind_param('i', $reservaId);
  $stmtDeleteOld->execute();

  // Cambiar el estado del libro a activo
  $stmtUpdateBook = $db->prepare("UPDATE libros SET status = 'Activo' WHERE id = ?");
  $stmtUpdateBook->bind_param('i', $libroId);
  $stmtUpdateBook->execute();

  // Enviar correo electrónico al usuario
  $mail = new PHPMailer(true);
  try {
    // Configuración del servidor SMTP
    $mail->isSMTP();
    $mail->Host = $_ENV['SMTP_HOST'];
    $mail->SMTPAuth = $_ENV['SMTP_AUTH'] === 'true';
    $mail->Username = $_ENV['SMTP_USERNAME'];
    $mail->Password = $_ENV['SMTP_PASSWORD'];
    $mail->Port = $_ENV['SMTP_PORT'];
    $mail->SMTPSecure = $_ENV['SMTP_SECURE'];
    $mail->setFrom($_ENV['SMTP_USERNAME'], $_ENV['SMTP_USERADMIN']);


    // Activar caracteres UTF-8
    $mail->CharSet = 'UTF-8';
    $mail->Encoding = 'base64';

    $mail->addAddress($usuarioEmail, $usuarioNombre);

    // Contenido del correo
    $mail->isHTML(true);
    $mail->Subject = '⌛ ¡Su reservación ha expirado! ';
    $mail->Body = "
                  <html>
                  <head>
                      <style>
                          body {
                              font-family: Arial, sans-serif;
                              font-size: 14px;
                          }
                          .libro-imagen {
                              width: 100px;
                              height: 150px;
                              margin: 10px;
                              border: 1px solid #ddd;
                          }
                          
                          .container {
                  display: flex;
                  justify-content: space-between;
                  gap:25px;
                }
                .logo {
                  width: 40%;
                  height: auto;
                }
                      </style>
                  </head>
                  <body>
                  <div class='container'>
                <img class='logo' src=" . $_ENV['LOGOUT_IMG_URL'] . " alt='Universidad Tecnológica de Tamaulipas Norte'>
                <img class='logo' src=" . $_ENV['LOGOCEIT_IMG_URL'] . " alt='CEIT'>
              </div>
              <h2>¡Tu reserva del libro '{$librotitulo}' ha sido eliminada!</h2>
              <p>Hola {$usuarioNombre},</p>
              <p>Te informamos que tu reservación ha sido eliminada por no recoger el libro en el tiempo establecido y el libro vuelve a estar disponible.</p>
              <hr>
              <h3>Detalles de la cancelación:</h3>
              <p><strong>Libro:</strong> {$librotitulo}</p>
              <p><strong>Autor:</strong> {$libroautor}</p>
              <p><strong>Disponible:</strong> {$librocantidad}</p>
              <p><strong>Código:</strong> {$librocodigo}</p>
              <p><strong>Sección:</strong> {$libroseccion}</p>
              <p>Si tienes alguna pregunta o inquietud, no dudes en contactarnos.</p>
              <div style='background-color: #09a787; color: #fff; font-weight: bold; text-align: center;'>
          <p> © " . date('Y') . " | Universidad Tecnológica de Tamaulipas Norte</p>
      </div>
          </body>
          </html>
      ";

    $mail->send();
  } catch (Exception $e) {
    echo "Error al enviar el correo: {$mail->ErrorInfo}";
  }
}

// Consulta para contar el número total de usuarios
$countQueryUsuarios = "SELECT COUNT(*) AS total_usuarios FROM usuarios WHERE usuarios.estatus = 1";
$resultadoCountUsuarios = mysqli_query($db, $countQueryUsuarios);
$totalUsuarios = mysqli_fetch_assoc($resultadoCountUsuarios)['total_usuarios'];

// Consulta para contar el número total de reservaciones
$countQueryReservaciones = "SELECT COUNT(*) AS total_reservaciones FROM reservaciones";
$resultadoCountReservaciones = mysqli_query($db, $countQueryReservaciones);
$totalReservaciones = mysqli_fetch_assoc($resultadoCountReservaciones)['total_reservaciones'];

// Consulta para contar el número total de préstamos activos
$countQuerPrestamos = "SELECT COUNT(*) AS total_prestamos FROM prestamos WHERE status = 1";
$resultadoCountPrestamos = mysqli_query($db, $countQuerPrestamos);
$totalPrestamos = mysqli_fetch_assoc($resultadoCountPrestamos)['total_prestamos'];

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
      </span>
      <span>Bienvenido, <?php echo ($nombreAdministrador); ?></span>
      <h2>Panel de reservaciones</h2>
    </div>
    <div class="user--info">
      <div class="search--box">
        <i class="fas fa-search"></i>
        <input type="text" id="buscar" placeholder="Buscar" onkeyup="filtrarReservas()" />
      </div>
      <img src="../public/img/logouttn.png" alt="Foto de perfil" />
    </div>
  </div>
  <div class="card--container">
    <h3 class="main--title">Resumen general</h3>
    <div class="card--wrapper">
      <div class="payment--card">
        <div class="card--header">
          <div class="amount">
            <span class="title"> Usuarios </span>
            <span class="amount--value" id="numUsuarios"><?php echo $totalUsuarios; ?></span>
          </div>
        </div>
      </div>

      <div class="payment--card">
        <div class="card--header">
          <div class="amount">
            <span class="title"> Reservaciones</span>
            <span class="amount--value" id="numReservaciones"><?php echo $totalReservaciones; ?></span>
          </div>
        </div>
      </div>

      <div class="payment--card">
        <div class="card--header">
          <div class="amount">
            <span class="title"> Préstamos Activos</span>
            <span class="amount--value"><?php echo $totalPrestamos; ?></span>
          </div>
        </div>
      </div>
    </div>
  </div>

  <div class="tabular--wrapper">
    <h3 class="main--title">Reservaciones</h3>
    <div class="table--container">
      <table>
        <thead>
          <tr>
            <th>Fecha</th>
            <th>Usuario</th>
            <th>Matrícula</th>
            <th>Carrera</th>
            <th>Código</th>
            <th>Disponibles</th>
            <th>Acciones</th>
          </tr>
        </thead>
        <tbody id="tablaReservasBody">
          <!-- Las reservas se cargarán aquí -->
        </tbody>
      </table>
    </div>
  </div>
</div>

<script src="../public/js/bundle.js"></script>
<?php
incluirTemplate('footer');
?>

<script>
  document.addEventListener('DOMContentLoaded', function () {
    let refreshInterval; // Variable para almacenar el intervalo

    function cargarReservas() {
      fetch('obtener_reservas.php')
        .then(response => {
          if (!response.ok) {
            throw new Error('Network response was not ok ' + response.statusText);
          }
          return response.json();
        })
        .then(data => {
          if (Array.isArray(data)) {
            const tablaReservasBody = document.getElementById('tablaReservasBody');
            tablaReservasBody.innerHTML = '';
            if (data.length === 0) {
              const fila = document.createElement('tr');
              fila.innerHTML = `
              <td colspan="7">No hay reservaciones</td>
            `;
              tablaReservasBody.appendChild(fila);
            } else {
              data.forEach(reserva => {
                const fecha = new Date(reserva.fecha);
                const fechaFormateada = fecha.toLocaleDateString('es-ES', {
                  year: 'numeric',
                  month: '2-digit',
                  day: '2-digit'
                });

                // Se agrega 1 día a la fecha para mostrar el día correcto
                const fechaCorregida = new Date(fecha.getTime() + 24 * 60 * 60 * 1000);
                const fechaFormateadaCorregida = fechaCorregida.toLocaleDateString('es-ES', {
                  year: 'numeric',
                  month: '2-digit',
                  day: '2-digit'
                });

                const fila = document.createElement('tr');
                fila.innerHTML = `
                <td>${fechaFormateadaCorregida}</td>
                <td>${reserva.apellido} ${reserva.estudiante}</td>
                <td>${reserva.matricula}</td>
                <td>${reserva.carreraId}</td>
                <td>
                  <button style="background-color: ${reserva.color_libro}" class="reservacion--libro"></button>
                  ${reserva.codigo}
                </td>
                <td>${reserva.cantidad}</td>
                <td>
                  <div class="botones--accion--container">
                    <button title="Autorizar" type="submit" class="btnAceptado" id=${reserva.id} onclick="autorizarPrestamo(${reserva.id})">Entregado
                    </button>
                  </div>
                </td>
              `;
                tablaReservasBody.appendChild(fila);
              });
            }
          } else {
            console.error('Error al cargar las reservas:', data.error);
          }
        })
        .catch(error => console.error('Error al cargar las reservas:', error));
    }

    function setRefreshInterval(interval) {
      clearInterval(refreshInterval); // Detiene el intervalo anterior
      refreshInterval = setInterval(cargarReservas, interval); // Inicia un nuevo intervalo
    }

    // Seleccionando el buscador
    const searchInput = document.getElementById('buscar');

    searchInput.addEventListener('input', function () {
      if (searchInput.value === '') {
        setRefreshInterval(1000); // 1 segundo si el input está vacío
      } else {
        setRefreshInterval(5000); // 5 segundos si el usuario está buscando
      }
    });

    // Inicia la carga de reservas con intervalo de 1 segundo
    setRefreshInterval(1000);
    cargarReservas();
  });


  function filtrarReservas() {
    const input = document.getElementById('buscar');
    const filter = input.value.toUpperCase();
    const table = document.getElementById('tablaReservasBody');
    const tr = table.getElementsByTagName('tr');
    let visibleRows = 0;
    let noResultRow = document.getElementById('noResultRow'); // Buscar la fila de "No hay resultados"

    if (!noResultRow) { // Si no existe, se crea
      noResultRow = document.createElement('tr');
      noResultRow.id = 'noResultRow'; // Asignar un ID para poder buscarla luego
      noResultRow.innerHTML = `
        <td colspan="7" style="text-align: center;">No hay resultados</td>
    `;
      table.appendChild(noResultRow);
    }

    for (let i = 0; i < tr.length; i++) {
      const td = tr[i].getElementsByTagName('td')[4];
      if (td) {
        const txtValue = td.textContent || td.innerText;
        if (txtValue.toUpperCase().indexOf(filter) > -1) {
          tr[i].style.display = '';
          visibleRows++;
        } else {
          tr[i].style.display = 'none';
        }
      }
    }

    // Si no hay filas visibles, mostrar la fila de "No hay resultados"
    if (visibleRows === 0) {
      noResultRow.style.display = ''; // Mostrar la fila de "No hay resultados"
    } else {
      noResultRow.style.display = 'none'; // Ocultar la fila de "No hay resultados"
    }
  }

  setInterval(refreshReservations, 1000);

  function refreshReservations() {
    fetch('obtenerNumReservas.php')
      .then(response => response.json())
      .then(data => {
        document.getElementById('numReservaciones').textContent = data.total_reservaciones;
      })
      .catch(error => console.error('Error al refrescar reservaciones:', error));
  }

  setInterval(refreshUsuarios, 1000);

  function refreshUsuarios() {
    fetch('obtenerNumUsuarios.php')
      .then(response => response.json())
      .then(data => {
        document.getElementById('numUsuarios').textContent = data.total_usuarios;
      })
      .catch(error => console.error('Error al refrescar usuarios:', error));
  }

  function autorizarPrestamo(id) {
    fetch('autorizar_prestamo.php', {
      method: 'POST',
      headers: {
        'Content-Type': 'application/json'
      },
      body: JSON.stringify({
        id: id
      })
    })
      .then(response => {
        if (!response.ok) {
          throw new Error('Network response was not ok ' + response.statusText);
        }
        return response.json();
      })
      .then(data => {
        if (data.success) {
          Swal.fire({
            title: "¡Libro entregado!",
            icon: "success"
          }).then(() => {
            window.location = "panel-prestamos.php"; // Redirigir al administrador al panel de préstamos
          });
          cargarReservas();
        } else {
          alert('Error al autorizar el préstamo: ' + data.error);
        }
      })
      .catch(error => console.error('Error al autorizar el préstamo:', error));
  }
</script>