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

// Obtener los datos de registro de usuarios y préstamos de la base de datos
require '../includes/config/database.php';
$db = conectarDB();

// Array con los nombres de todos los meses del año
$meses = array("Enero", "Febrero", "Marzo", "Abril", "Mayo", "Junio", "Julio", "Agosto", "Septiembre", "Octubre", "Noviembre", "Diciembre");

// Inicializar array auxiliar para contar los registros por mes
$registros_por_mes = array_fill(0, 12, 0);
$prestamos_por_mes = array_fill(0, 12, 0);

// Consulta SQL para obtener los datos de usuarios
$sqlUsuarios = "SELECT DATE_FORMAT(registrado, '%c') AS mes, COUNT(*) AS total_usuarios FROM usuarios GROUP BY DATE_FORMAT(registrado, '%m-%Y')";
$resultadoUsuarios = mysqli_query($db, $sqlUsuarios);

// Procesar los resultados de la consulta de usuarios
while ($fila = mysqli_fetch_assoc($resultadoUsuarios)) {
    $mes = intval($fila['mes']) - 1; // Convertir a entero y restar 1 para que sea índice de array
    $registros_por_mes[$mes] = $fila['total_usuarios'];
}

// Consulta SQL para obtener los datos de préstamos
$sqlPrestamos = "SELECT DATE_FORMAT(fecha_prestamo, '%c') AS mes, COUNT(*) AS total_prestamos FROM prestamos GROUP BY DATE_FORMAT(fecha_prestamo, '%m-%Y')";
$resultadoPrestamos = mysqli_query($db, $sqlPrestamos);

// Procesar los resultados de la consulta de préstamos
while ($fila = mysqli_fetch_assoc($resultadoPrestamos)) {
    $mes = intval($fila['mes']) - 1; // Convertir a entero y restar 1 para que sea índice de array
    $prestamos_por_mes[$mes] = $fila['total_prestamos'];
}

// Cerrar la conexión
mysqli_close($db);
?>

<?php
incluirTemplate('sidebar');
?>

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
            <h2>Panel de estadísticas</h2>
        </div>
        <div class="user--info">
            <img src="../public/img/logouttn.png" alt="Foto de perfil" />
        </div>
    </div>
    <div class="filters">
        <form id="filterForm">
            <label for="fechaInicio">Fecha inicio:</label>
            <input type="date" name="fechaInicio" id="fechaInicio" max="<?php echo date('Y-m-d') ?>">
            <label for="fechaFin">Fecha fin:</label>
            <input type="date" max="<?php echo date('Y-m-d') ?>" name="fechaFin" id="fechaFin" value="<?php echo date('Y-m-d'); ?>">
            <button type="submit">Consultar</button>
        </form>
        <!-- Botón de descarga de Excel -->
        <a id="btnExcel" href="#" style="display: none; background-color: #09a787; color: #fcfcfc; padding: 10px 20px; border: none; border-radius: 5px; cursor: pointer; font-size: 1em; transition: background-color .3s ease; margin-top: 20px; :hover{background-color: #07b574;}" class="button"><i class="fas fa-file-excel"></i> Exportar Excel</a>
    </div>
    <div style="display: flex; width: 580px; gap: 20px; align-items: center">
        <canvas id="miGrafico"></canvas>
        <canvas id="prestamos"></canvas>
    </div>
    <div style="display: flex; justify-content: space-between;">
        <div id="infoCarreras"></div>
        <div id="infoSecciones"></div>
    </div>
</div>

<script>
    document.getElementById('filterForm').addEventListener('submit', function(event) {
        event.preventDefault();
        var formData = new FormData(this);
        var request = new XMLHttpRequest();
        request.open('POST', 'procesar_filtro.php');
        request.onload = function() {
            if (request.status === 200) {
                var data = JSON.parse(request.responseText);
                actualizarGrafica(data.usuarios, data.prestamos, data.alumnosPorCarrera, data.prestamosPorSeccion);

                // Mostrar el botón de descarga de Excel y configurar el enlace con las fechas seleccionadas
                var fechaInicio = document.getElementById('fechaInicio').value;
                var fechaFin = document.getElementById('fechaFin').value;
                var downloadButton = document.getElementById('btnExcel');
                downloadButton.href = 'exportar_excel.php?fechaInicio=' + fechaInicio + '&fechaFin=' + fechaFin;
                downloadButton.style.display = 'inline-block';
            }
        };
        request.send(formData);
    });
</script>


<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
    var ctx = document.getElementById('miGrafico').getContext('2d');
    var ctxPrestamos = document.getElementById('prestamos').getContext('2d');
    var miGrafico;
    var prestamos;

    // Función para cargar los datos iniciales de la gráfica
    function cargarDatos() {
        miGrafico = new Chart(ctx, {
            type: 'bar',
            data: {
                labels: <?php echo json_encode($meses); ?>,
                datasets: [{
                    label: 'USUARIOS REGISTRADOS',
                    data: <?php echo json_encode($registros_por_mes); ?>,
                    backgroundColor: 'rgba(54, 162, 235, 0.2)',
                    borderColor: 'rgba(54, 162, 235, 1)',
                    borderWidth: 1,
                }],
            },
            options: {
                scales: {
                    yAxes: [{
                        ticks: {
                            beginAtZero: true
                        }
                    }]
                }
            }
        });

        prestamos = new Chart(ctxPrestamos, {
            type: 'bar',
            data: {
                labels: <?php echo json_encode($meses); ?>,
                datasets: [{
                    label: 'PRÉSTAMOS',
                    data: <?php echo json_encode($prestamos_por_mes); ?>,
                    backgroundColor: 'rgba(255, 99, 132, 0.2)',
                    borderColor: 'rgba(255, 99, 132, 1)',
                    borderWidth: 1,
                }],
            },
            options: {
                scales: {
                    yAxes: [{
                        ticks: {
                            beginAtZero: true
                        }
                    }]
                }
            }
        });
    }

    document.getElementById('filterForm').addEventListener('submit', function(event) {
        event.preventDefault();
        var formData = new FormData(this);
        var request = new XMLHttpRequest();
        request.open('POST', 'procesar_filtro.php');
        request.onload = function() {
            if (request.status === 200) {
                var data = JSON.parse(request.responseText);
                actualizarGrafica(data.usuarios, data.prestamos, data.alumnosPorCarrera, data.prestamosPorSeccion);
            }
        };
        request.send(formData);
    });

    function actualizarGrafica(datosUsuarios, datosPrestamos, alumnosPorCarrera, prestamosPorSeccion) {
        miGrafico.data.datasets[0].data = datosUsuarios;
        miGrafico.update();
        prestamos.data.datasets[0].data = datosPrestamos;
        prestamos.update();

        // Actualizar información adicional en las gráficas o en la página según sea necesario
        // Ejemplo: Mostrar alumnos por carrera
        var infoCarreras = `
          <h3 style="color:#09a787; margin-bottom: 10px">Información de la gráfica de carreras</h3>
          ${alumnosPorCarrera.map(item => `Usuarios de <b>${item.carreraId}</b>: ${item.total}`).join('<br>')}
        `;
        document.getElementById('infoCarreras').innerHTML = infoCarreras;

        // Ejemplo: Mostrar préstamos por sección si hay coincidencias
        var infoSecciones = prestamosPorSeccion.length > 0 ?
            `
            <h3 style="color:#09a787;  margin-bottom: 10px">Información de la gráfica de préstamos</h3>
            ${prestamosPorSeccion.map(item => `Préstamos de la sección <b>${item.seccion}</b>: ${item.total}`).join('<br>')}
          ` :
            'No hay préstamos por sección en el rango de fechas seleccionado.';
        document.getElementById('infoSecciones').innerHTML = infoSecciones;
    }

    // Cargar los datos iniciales al cargar la página
    cargarDatos();
</script>

<?php
incluirTemplate('footer');
?>