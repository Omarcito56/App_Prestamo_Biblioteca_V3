<?php
require '../includes/funciones.php';
require '../includes/config/csrf.php';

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

if ((int)$rolAdministrador !== 1) {
    header('Location: login.php');
    exit;
}

//* Importar la conexión 
require '../includes/config/database.php';
$db = conectarDB();

//* Determinar la página actual
$pagina = isset($_GET['pagina']) ? (int) $_GET['pagina'] : 1;

//* Calcular el offset para la consulta SQL
$offset = ($pagina - 1) * 20;

//* Obtener la sección seleccionada
$seccionId = $_GET['seccion'] ?? null;

//* Obtener el estado seleccionado
$statusId = $_GET['status'] ?? null;

//* Obtener el término de búsqueda
$busqueda = $_GET['buscar'] ?? '';

//* Escribir la consulta con JOIN
$query = "SELECT libros.*, secciones.nombre_seccion AS seccion_nombre, secciones.color AS seccion_color FROM libros JOIN secciones ON libros.seccionId = secciones.id ";

$conditions = [];

if ($seccionId) {
    $conditions[] = "libros.seccionId = " . intval($seccionId);
}

if ($statusId) {
    $statusId = mysqli_real_escape_string($db, $statusId);
    $conditions[] = "libros.status = '" . $statusId . "'";
}

if ($busqueda) {
    $busquedaEscaped = mysqli_real_escape_string($db, $busqueda);
    $conditions[] = "(libros.titulo LIKE '%$busquedaEscaped%' OR libros.codigo LIKE '%$busquedaEscaped%')";
}

if (count($conditions) > 0) {
    $query .= " WHERE " . implode(" AND ", $conditions);
}

$query .= " ORDER BY libros.codigo ASC LIMIT $offset, 20";

//* Consultar BD 
$resultadoQuery = mysqli_query($db, $query);

//* Consulta para contar el número total de libros
$countQuery = "SELECT COUNT(*) AS total_libros FROM libros";

$countConditions = [];
if ($seccionId) {
    $countConditions[] = "seccionId = " . intval($seccionId);
}
if ($statusId) {
    $countConditions[] = "status = '" . mysqli_real_escape_string($db, $statusId) . "'";
}
if ($busqueda) {
    $busquedaEscaped = mysqli_real_escape_string($db, $busqueda);
    $countConditions[] = "(titulo LIKE '%$busquedaEscaped%' OR codigo LIKE '%$busquedaEscaped%')";
}

if (count($countConditions) > 0) {
    $countQuery .= " WHERE " . implode(" AND ", $countConditions);
}

$resultadoCount = mysqli_query($db, $countQuery);
$totalLibros = mysqli_fetch_assoc($resultadoCount)['total_libros'];

//* Consulta para obtener la suma de títulos
$titulosQuery = "SELECT SUM(titulos) AS total_titulos FROM libros";

$sumConditions = [];
if ($seccionId) {
    $sumConditions[] = "seccionId = " . intval($seccionId);
}
if ($statusId) {
    $sumConditions[] = "status = '" . mysqli_real_escape_string($db, $statusId) . "'";
}
if ($busqueda) {
    $busquedaEscaped = mysqli_real_escape_string($db, $busqueda);
    $sumConditions[] = "(titulo LIKE '%$busquedaEscaped%' OR codigo LIKE '%$busquedaEscaped%')";
}

if (count($sumConditions) > 0) {
    $titulosQuery .= " WHERE " . implode(" AND ", $sumConditions);
}

$resultadoTitulos = mysqli_query($db, $titulosQuery);
$totalTitulos = mysqli_fetch_assoc($resultadoTitulos)['total_titulos'];

//* Consulta para obtener la suma de ejemplares
$ejemplaresQuery = "SELECT SUM(ejemplares) AS total_ejemplares FROM libros";

if (count($sumConditions) > 0) {
    $ejemplaresQuery .= " WHERE " . implode(" AND ", $sumConditions);
}

$resultadoEjemplares = mysqli_query($db, $ejemplaresQuery);
$totalEjemplares = mysqli_fetch_assoc($resultadoEjemplares)['total_ejemplares'];

//* Calcular el número total de páginas
$totalPaginas = ceil($totalLibros / 20);

//? Consulta para obtener las secciones
$consultaSecciones = "SELECT * FROM secciones";
$resultadoSecciones = mysqli_query($db, $consultaSecciones);

//? Consulta para obtener los estados
$consultaEstados = "SELECT DISTINCT status FROM libros";
$resultadoEstados = mysqli_query($db, $consultaEstados);

// Muestra un mensaje condicional
$resultado = $_GET["resultado"] ?? null;

if ($_SERVER['REQUEST_METHOD'] === "POST") {
    $id = $_POST['id'];
    $id = filter_var($id, FILTER_VALIDATE_INT);

    if ($id) {

        if (!verificarTokenCSRF()) {
            header('Location: panel-libros.php');
            exit;
        }

        // Elimina el archivo
        $stmtImg = $db->prepare("SELECT imagen FROM libros WHERE id = ?");
        $stmtImg->bind_param('i', $id);
        $stmtImg->execute();
        $resultado = $stmtImg->get_result();

        $libro = mysqli_fetch_assoc($resultado);

        unlink('../imagenes/' . $libro['imagen']);

        // Elimina el libro
        $stmtDel = $db->prepare("DELETE FROM libros WHERE id = ?");
        $stmtDel->bind_param('i', $id);
        $resultado = $stmtDel->execute();

        if ($resultado) {
            header('Location: panel-libros.php?resultado=3');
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
            <span>Bienvenido, <?php echo ($nombreAdministrador); ?></span>
            <h2>Panel de libros</h2>
        </div>
        <div class="user--info">
            <div class="search--box">
                <i class="fas fa-search"></i>
                <div class="search_container">
                <form id="search-form" method="GET" action="">
                    <!-- Mantener filtros actuales si existen -->
                    <?php if ($seccionId): ?>
                        <input type="hidden" name="seccion" value="<?php echo $seccionId; ?>">
                    <?php endif; ?>
                    <?php if ($statusId): ?>
                        <input type="hidden" name="status" value="<?php echo $statusId; ?>">
                    <?php endif; ?>
                    <input type="text" name="buscar" id="buscar" placeholder="Buscar por Título o Código..." value="<?php echo htmlspecialchars($busqueda); ?>" />
                    <button type="submit" class="btnAceptado" style="padding: 10px 15px; margin-left: 5px;">
                        <i class="fas fa-search"></i>
                    </button>
                    <?php if ($busqueda): ?>
                        <a href="panel-libros.php<?php echo ($seccionId || $statusId) ? '?' . http_build_query(array_filter(['seccion' => $seccionId, 'status' => $statusId])) : ''; ?>" class="btnCancelar" style="padding: 10px 15px; margin-left: 5px; text-decoration: none; display: inline-block;">
                            Limpiar
                        </a>
                    <?php endif; ?>
                </form>
            </div>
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
                        <span class="title"> Total de libros </span>
                        <span class="amount--value"><?php echo $totalLibros ?></span>
                    </div>
                </div>
            </div>
            <div class="payment--card">
                <div class="card--header">
                    <div class="amount">
                        <span class="title"> Total de títulos </span>
                        <span class="amount--value"><?php echo $totalTitulos ?></span>
                    </div>
                </div>
            </div>
            <div class="payment--card">
                <div class="card--header">
                    <div class="amount">
                        <span class="title"> Total de ejemplares </span>
                        <span class="amount--value"><?php echo $totalEjemplares ?> </span>
                    </div>
                </div>
            </div>
            <div class="payment--card" style="width: 410px;">
                <div class="card--header">
                    <div class="amount">
                        <span class="title"> Secciones </span>
                        <form method="GET" action="">
                            <select name="seccion" id="selectSeccion" onchange="this.form.submit()">
                                <option value="">Todas las secciones</option>
                                <?php while ($seccion = mysqli_fetch_assoc($resultadoSecciones)): ?>
                                    <option value="<?php echo $seccion['id']; ?>" <?php if ($seccion['id'] == $seccionId)
                                           echo 'selected'; ?>>
                                        <?php echo $seccion['nombre_seccion']; ?>
                                    </option>
                                <?php endwhile ?>
                            </select>
                        </form>
                    </div>
                </div>
            </div>
            <div class="payment--card" style="width: 200px;">
                <div class="card--header">
                    <div class="amount">
                        <span class="title"> Estatus </span>
                        <form method="GET" action="">
                            <select name="status" id="selectSeccion" style="width: 170px;"
                                onchange="this.form.submit()">
                                <option value="">Todos los estados</option>
                                <?php while ($estado = mysqli_fetch_assoc($resultadoEstados)): ?>
                                    <option value="<?php echo $estado['status']; ?>" <?php if ($estado['status'] == $statusId)
                                           echo 'selected'; ?>>
                                        <?php echo $estado['status']; ?>
                                    </option>
                                <?php endwhile ?>
                            </select>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>



    <div class="tabular--wrapper">
        <h3 class="main--title">Libros</h3>
        <div class="tabular--botones">
            <a href="./libros/crear-libro.php">
                <button title="Añadir libro" class="btnAgregar">
                    <i class="fas fa-plus"></i> Registrar libro
                </button>
            </a>
            <?php
            $queryParams = [];
            if ($seccionId) $queryParams['seccion'] = $seccionId;
            if ($statusId) $queryParams['status'] = $statusId;
            if ($busqueda) $queryParams['buscar'] = $busqueda;
            $queryString = !empty($queryParams) ? '?' . http_build_query($queryParams) : '';
            ?>
            <a title="Exportar PDF" id="btnPDF" href="Reporte de libros.php<?php echo $queryString; ?>" target="_blank"><i
                    class="fas fa-file-pdf"></i> Exportar PDF</a>
            <a title="Exportar Excel" href="Inventario bibliografico.php<?php echo $queryString; ?>" id="btnExcel" target="_blank"><i
                    class="fas fa-file-excel"></i> Exportar Excel</a>
            <button title="inventariar" id="inventariar" class="btnAgregar" style="background:#515151;"><i
                    class="fas fa-boxes"></i> Inventariar</button>
            <button title="habilitar" id="habilitar" class="btnAgregar" style="background:#515151;"><i
                    class="fas fa-clipboard-check"></i> Habilitar</button>
        </div>
        <?php if (intval($resultado) === 1): ?>
            <p class="alerta exito fade-out">Libro agregado correctamente</p>
        <?php elseif (intval($resultado) === 2): ?>
            <p class="alerta exito fade-out">Libro actualizado correctamente</p>
        <?php elseif (intval($resultado) === 3): ?>
            <p class="alerta exito fade-out">Libro eliminado correctamente</p>
        <?php endif; ?>
        <div class="table--container" style="overflow-x: auto;">
            <table id="results">
                <thead>
                    <tr>
                        <th>#</th>
                        <th style="max-width: 250px;">Titulo</th>
                        <th>Sección</th>
                        <th>Código</th>
                        <th>Disponibles</th>
                        <th>Títulos</th>
                        <th>Ejemplares</th>
                        <th>Imagen</th>
                        <th>Reserva</th>
                        <th>Estatus</th>
                        <th>Acciones</th>
                    </tr>
                </thead>
                <tbody id="resultados">
                    <!-- Mostrar los resultados -->
                    <?php if (mysqli_num_rows($resultadoQuery) > 0): ?>
                        <?php $numeroFila = 1; ?>
                        <?php while ($libro = mysqli_fetch_assoc($resultadoQuery)): ?>
                            <tr>
                                <td style="font-size:14px;"><?php echo $numeroFila++; ?></td>
                                <td style="font-size:14px; max-width: 250px; word-wrap: break-word;">
                                    <?php echo $libro['titulo']; ?></td>
                                <td style="font-size:14px;"><?php echo $libro['seccion_nombre']; ?></td>
                                <td style="font-size:14px;">
                                    <button style="background-color: <?php echo $libro['seccion_color'] ?>"
                                        class="reservacion--libro"></button>
                                    <?php echo $libro['codigo']; ?>
                                    <a href="barcode.php?text=<?php echo $libro['id']; ?>" target="_blank"
                                        title="Ver código de barras">
                                        <i class="fas fa-barcode"></i>
                                    </a>
                                    <a href="barcode.php?text=<?php echo $libro['id']; ?>&download=true"
                                        title="Descargar código de barras">
                                        <i class="fas fa-download"></i>
                                    </a>
                                </td>
                                <td style="font-size:14px;" class="libro--cantidad"><?php echo $libro['cantidad']; ?></td>
                                <td style="font-size:14px;" class="libro--cantidad ">
                                    <?php if ($libro['titulos'] === "0") {
                                        echo '';
                                    } else {
                                        echo $libro['titulos'];
                                    } ?>
                                </td>
                                <td style="font-size:14px;" class="libro--cantidad ">
                                    <?php if ($libro['ejemplares'] === "0") {
                                        echo '';
                                    } else {
                                        echo $libro['ejemplares'];
                                    } ?>
                                </td>
                                <td>
                                    <img src="../imagenes/<?php echo $libro['imagen']; ?>"
                                        alt="Portada de <?php echo $libro['titulo']; ?>"
                                        title="Portada de <?php echo $libro['titulo']; ?>" />
                                </td>
                                <td style="font-size:14px;" class="libro--cantidad"><?php echo $libro['reserva']; ?></td>
                                <td style="font-size:14px;" class="libro--cantidad"><?php echo $libro['status']; ?></td>
                                <td>
                                    <div class="botones--accion--container">
                                        <a href="./libros/actualizar-libro.php?id=<?php echo $libro['id']; ?>">
                                            <button title="Editar" style="font-size:14px;" class="btnAceptado">Editar</button>
                                        </a>
                                        <form id="eliminar-form-<?php echo $libro['id']; ?>" method="POST">
                                            <?php echo generarTokenCSRF(); ?>
                                            <input type="hidden" name="id" value="<?php echo $libro['id']; ?>">
                                            <button type="button" style="font-size:14px;" title="Eliminar" class="btnCancelar"
                                                onclick="confirmarEliminacion(<?php echo $libro['id']; ?>, '<?php echo addslashes($libro['titulo']); ?>')">Eliminar</button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="9">No hay resultados</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- Paginación -->
    <div class="paginacion_contenedor">
        <?php if ($pagina > 1): ?>
            <a href="?pagina=<?php echo $pagina - 1; ?><?php if ($seccionId)
                     echo "&seccion=" . $seccionId; ?><?php if ($statusId)
                             echo "&status=" . $statusId; ?><?php if ($busqueda)
                                     echo "&buscar=" . urlencode($busqueda); ?>">&laquo;
                Anterior</a>
        <?php endif; ?>

        <?php
        // Número máximo de enlaces de página que se mostrarán
        $maxLinks = 5;

        // Se calcula el rango de páginas a mostrar
        $start = max(1, $pagina - floor($maxLinks / 2));
        $end = min($totalPaginas, $start + $maxLinks - 1);

        if ($start > 1) {
            echo '<a href="?pagina=1' . ($seccionId ? "&seccion=" . $seccionId : "") . ($statusId ? "&status=" . $statusId : "") . ($busqueda ? "&buscar=" . urlencode($busqueda) : "") . '">1</a>';
            if ($start > 2) {
                echo '<span>...</span>';
            }
        }

        for ($i = $start; $i <= $end; $i++): ?>
            <a href="?pagina=<?php echo $i; ?><?php if ($seccionId)
                   echo "&seccion=" . $seccionId; ?><?php if ($statusId)
                           echo "&status=" . $statusId; ?><?php if ($busqueda)
                                   echo "&buscar=" . urlencode($busqueda); ?>" class="<?php if ($i == $pagina)
                                   echo 'active'; ?>"><?php echo $i; ?></a>
        <?php endfor; ?>

        <?php
        if ($end < $totalPaginas) {
            if ($end < $totalPaginas - 1) {
                echo '<span>...</span>';
            }
            echo '<a href="?pagina=' . $totalPaginas . ($seccionId ? "&seccion=" . $seccionId : "") . ($statusId ? "&status=" . $statusId : "") . ($busqueda ? "&buscar=" . urlencode($busqueda) : "") . '">' . $totalPaginas . '</a>';
        }
        ?>

        <?php if ($pagina < $totalPaginas): ?>
            <a href="?pagina=<?php echo $pagina + 1; ?><?php if ($seccionId)
                     echo "&seccion=" . $seccionId; ?><?php if ($statusId)
                             echo "&status=" . $statusId; ?><?php if ($busqueda)
                                     echo "&buscar=" . urlencode($busqueda); ?>">Siguiente
                &raquo;</a>
        <?php endif; ?>
    </div>

    <script>
        // Eliminado IndexedDB y sincronización redundante para mejorar rendimiento
    </script>



    <script>
        document.getElementById('inventariar').addEventListener('click', function () {
            Swal.fire({
                title: "¿Estás seguro?",
                text: "Esto cambiará todos los libros activos a inactivos.",
                icon: "warning",
                showCancelButton: true,
                confirmButtonColor: "#3085d6",
                cancelButtonColor: "#d33",
                confirmButtonText: "Sí, cambiar"
            }).then((result) => {
                if (result.isConfirmed) {
                    fetch('actualizar_estado_libros.php', {
                        method: 'POST',
                        headers: {
                            'X-CSRF-Token': '<?php echo obtenerTokenCSRF(); ?>'
                        },
                    })
                        .then(response => response.json())
                        .then(data => {
                            if (data.success) {
                                Swal.fire(
                                    '¡Actualizado!',
                                    'El estado de los libros ha sido actualizado.',
                                    'success'
                                ).then(() => {
                                    location.reload(); // Recargar la página para ver los cambios
                                });
                            } else {
                                Swal.fire(
                                    'Error!',
                                    'Hubo un problema al actualizar el estado de los libros.',
                                    'error'
                                );
                            }
                        })
                        .catch(error => {
                            console.error('Error:', error);
                            Swal.fire(
                                'Error!',
                                'Hubo un problema al actualizar el estado de los libros.',
                                'error'
                            );
                        });
                }
            });
        });

        document.getElementById('habilitar').addEventListener('click', function () {
            Swal.fire({
                title: "¿Estás seguro?",
                text: "Esto cambiará todos los libros inactivos a activos.",
                icon: "warning",
                showCancelButton: true,
                confirmButtonColor: "#3085d6",
                cancelButtonColor: "#d33",
                confirmButtonText: "Sí, cambiar"
            }).then((result) => {
                if (result.isConfirmed) {
                    fetch('reactivar_libros.php', {
                        method: 'POST',
                        headers: {
                            'X-CSRF-Token': '<?php echo obtenerTokenCSRF(); ?>'
                        },
                    })
                        .then(response => response.json())
                        .then(data => {
                            if (data.success) {
                                Swal.fire(
                                    '¡Actualizado!',
                                    'El estado de los libros ha sido actualizado.',
                                    'success'
                                ).then(() => {
                                    location.reload(); // Recargar la página para ver los cambios
                                });
                            } else {
                                Swal.fire(
                                    'Error!',
                                    'Hubo un problema al actualizar el estado de los libros.',
                                    'error'
                                );
                            }
                        })
                        .catch(error => {
                            console.error('Error:', error);
                            Swal.fire(
                                'Error!',
                                'Hubo un problema al actualizar el estado de los libros.',
                                'error'
                            );
                        });
                }
            });
        });
    </script>

    <script>
        function confirmarEliminacion(id, titulo) {
            Swal.fire({
                title: `¿Estás seguro de eliminar el libro "${titulo}"?`,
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
    //? Cerrar la conexión de la base de datos
    mysqli_close($db);

    incluirTemplate('footer');
    ?>