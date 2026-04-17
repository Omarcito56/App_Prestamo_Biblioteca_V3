<?php
require 'includes/funciones.php';
$auth = usuarioAutenticado();

if (!$auth) {
    header('Location: iniciar-sesion.php');
    exit;
}

// Obtener el nombre del usuario de la sesión
$nombreUsuario = isset($_SESSION['nombre']) ? $_SESSION['nombre'] : 'Usuario';

// Convertir el nombre a minúsculas y luego aplicar ucfirst() a la primera letra
$nombreUsuario = ucwords(strtolower($nombreUsuario));

//* Importar la conexión 
require 'includes/config/database.php';
$db = conectarDB();

//* Determinar la página actual
$pagina = isset($_GET['pagina']) ? (int) $_GET['pagina'] : 1;
if ($pagina < 1) {
    $pagina = 1;
}

//* Calcular el offset para la consulta SQL
$offset = ($pagina - 1) * 20;

//* Obtener la sección seleccionada
$seccionId = $_GET['seccion'] ?? null;
$seccionId = intval($seccionId);

//* Obtener el término de búsqueda
$busqueda = $_GET['buscar'] ?? '';

//* Escribir la consulta con JOIN y el filtro de sección si aplica
$query = "SELECT libros.*, secciones.nombre_seccion AS seccion_nombre, secciones.color AS seccion_color 
          FROM libros 
          JOIN secciones ON libros.seccionId = secciones.id 
          WHERE libros.status = 'Activo'";

if ($seccionId) {
    $query .= " AND libros.seccionId = " . $seccionId;
}

if ($busqueda) {
    $busquedaEscaped = mysqli_real_escape_string($db, $busqueda);
    $query .= " AND (libros.titulo LIKE '%$busquedaEscaped%' OR libros.codigo LIKE '%$busquedaEscaped%')";
}

$query .= " ORDER BY secciones.id ASC, libros.codigo ASC LIMIT 20 OFFSET " . $offset;

//* Consultar BD 
$resultadoQuery = mysqli_query($db, $query);

//* Consulta para contar el número total de libros
$countQuery = "SELECT COUNT(*) AS total_libros FROM libros WHERE status = 'Activo'";

if ($seccionId) {
    $countQuery .= " AND seccionId = " . $seccionId;
}

if ($busqueda) {
    $busquedaEscaped = mysqli_real_escape_string($db, $busqueda);
    $countQuery .= " AND (titulo LIKE '%$busquedaEscaped%' OR codigo LIKE '%$busquedaEscaped%')";
}

$resultadoCount = mysqli_query($db, $countQuery);
$totalLibros = mysqli_fetch_assoc($resultadoCount)['total_libros'];

//* Calcular el número total de páginas
$totalPaginas = ceil($totalLibros / 20);

//? Consulta para obtener las secciones
$consultaSecciones = "SELECT * FROM secciones";
$resultadoSecciones = mysqli_query($db, $consultaSecciones);

//* Verificar si todos los libros están inactivos
$allInactive = true;

while ($libro = mysqli_fetch_assoc($resultadoQuery)) {
    if ($libro['status'] === 'Activo') {
        $allInactive = false;
        break;
    }
}

// Resetear el puntero del resultado de la consulta
mysqli_data_seek($resultadoQuery, 0);

incluirTemplate('header-user');
?>

<!-- Input de Búsqueda y Géneros -->
<div class="container busqueda" style="margin-bottom: 35px; margin-top: 20px;">
    <h1 style="margin-bottom: 25px; color: #333; font-weight: 700; font-size: 28px;">Hola, <?php echo $nombreUsuario; ?>
    </h1>

    <form method="GET" action=""
        style="display: flex; gap: 15px; width: 100%; flex-wrap: wrap; align-items: stretch; background: #ffffff; padding: 20px; border-radius: 12px; box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.05), 0 2px 4px -1px rgba(0, 0, 0, 0.03); border: 1px solid #f3f4f6;">
        <!-- Select Seccion -->
        <div style="flex: 1; min-width: 220px;">
            <select name="seccion" id="seccion_filtro" onchange="this.form.submit()"
                style="width: 100%; height: 48px; padding: 0 15px; border: 1px solid #d1d5db; border-radius: 8px; background-color: #f9fafb; font-size: 15px; color: #4b5563; outline: none; cursor: pointer; transition: all 0.3s ease; box-sizing: border-box;">
                <option value="">Todas las secciones</option>
                <?php while ($seccion = mysqli_fetch_assoc($resultadoSecciones)): ?>
                    <option value="<?php echo $seccion['id']; ?>" <?php if ($seccion['id'] == $seccionId)
                           echo 'selected'; ?>>
                        <?php echo $seccion['nombre_seccion']; ?>
                    </option>
                <?php endwhile ?>
            </select>
        </div>

        <!-- Input Busqueda -->
        <div style="flex: 2; display: flex; gap: 10px; min-width: 300px;">
            <div style="flex: 1; position: relative;">
                <input name="buscar" id="busqueda_input_moderno" type="text"
                    placeholder="Busca un libro por su título o código..."
                    value="<?php echo htmlspecialchars($busqueda); ?>"
                    style="width: 100%; height: 48px; padding: 0 15px 0 45px; border: 1px solid #d1d5db; border-radius: 8px; font-size: 15px; color: #4b5563; background-color: #f9fafb; outline: none; transition: all 0.3s ease; box-sizing: border-box;" />
                <i class="fas fa-search"
                    style="position: absolute; left: 16px; top: 50%; transform: translateY(-50%); color: #9ca3af; font-size: 16px;"></i>
            </div>

            <button type="submit"
                style="background-color: #09a787; color: white; border: none; border-radius: 8px; cursor: pointer; padding: 0 24px; font-size: 15px; font-weight: 600; display: flex; align-items: center; gap: 8px; transition: all 0.3s ease; box-shadow: 0 4px 6px -1px rgba(9, 167, 135, 0.2);">
                <span class="btn-text">Buscar</span>
            </button>

            <?php if ($busqueda): ?>
                <a href="index.php<?php echo $seccionId ? '?seccion=' . $seccionId : ''; ?>" title="Limpiar búsqueda"
                    style="text-decoration: none; background-color: #fff; color: #ef4444; border: 1px solid #fca5a5; border-radius: 8px; padding: 0 20px; display: inline-flex; align-items: center; font-size: 15px; font-weight: 500; transition: all 0.3s ease;">
                    <i class="fas fa-times" style="margin-right: 6px;"></i> Limpiar
                </a>
            <?php endif; ?>
        </div>
    </form>

    <style>
        #seccion_filtro:focus,
        #busqueda_input_moderno:focus {
            border-color: #09a787 !important;
            background-color: #ffffff !important;
            box-shadow: 0 0 0 4px rgba(9, 167, 135, 0.1) !important;
        }

        #seccion_filtro:hover,
        #busqueda_input_moderno:hover {
            border-color: #9ca3af;
        }

        form button[type="submit"]:hover {
            background-color: #078c71 !important;
            transform: translateY(-1px);
            box-shadow: 0 6px 8px -1px rgba(9, 167, 135, 0.3) !important;
        }

        form button[type="submit"]:active {
            transform: translateY(0);
        }

        form a:hover {
            background-color: #fef2f2 !important;
            border-color: #ef4444 !important;
        }

        @media (max-width: 600px) {
            .btn-text {
                display: none;
            }

            form button[type="submit"] {
                padding: 0 16px !important;
            }
        }
    </style>
</div>

<?php if ($allInactive): ?>
    <div class="container mensaje-container">
        <p class="mensaje">El catálogo de libros está deshabilitado por inventario</p>
    </div>
<?php elseif (mysqli_num_rows($resultadoQuery) === 0): ?>
    <div class="container mensaje-container">
        <p class="mensaje">No se encontraron resultados</p>
    </div>
<?php else: ?>
    <!-- Libros -->
    <div class="container">
        <div class="libros_contenedor" id="libros_contenedor">
            <?php while ($libro = mysqli_fetch_assoc($resultadoQuery)): ?>
                <a href="detalle-libro.php?id=<?php echo $libro['id']; ?>" title="<?php echo $libro['titulo']; ?>">
                    <div class="libro-item">
                        <div class="libro-img">
                            <img src="imagenes/<?php echo $libro['imagen']; ?>" alt="<?php echo $libro['titulo']; ?>" />
                        </div>
                        <div class="libro-info">
                            <p>#<?php echo $libro['codigo']; ?></p>
                            <h3><?php echo $libro['titulo']; ?></h3>
                            <p><?php echo $libro['autor']; ?></p>
                        </div>
                    </div>
                </a>
            <?php endwhile; ?>
        </div>
    </div>
<?php endif; ?>

<!-- Paginación -->
<div class="paginacion_contenedor">
    <?php if ($pagina > 1): ?>
        <a
            href="?pagina=<?php echo $pagina - 1; ?><?php if ($seccionId)
                     echo "&seccion=" . $seccionId; ?><?php if ($busqueda)
                             echo "&buscar=" . urlencode($busqueda); ?>">&laquo;</a>
    <?php endif; ?>

    <?php
    // Número máximo de enlaces de página que se mostrarán
    $maxLinks = 3;

    // Calcula el rango de páginas a mostrar
    $start = max(1, $pagina - floor($maxLinks / 2));
    $end = min($totalPaginas, $start + $maxLinks - 1);

    if ($start > 1) {
        echo '<a href="?pagina=1' . ($seccionId ? "&seccion=" . $seccionId : "") . ($busqueda ? "&buscar=" . urlencode($busqueda) : "") . '">1</a>';
        if ($start > 2) {
            echo '<span>...</span>';
        }
    }

    for ($i = $start; $i <= $end; $i++): ?>
        <a href="?pagina=<?php echo $i; ?><?php if ($seccionId)
               echo "&seccion=" . $seccionId; ?><?php if ($busqueda)
                       echo "&buscar=" . urlencode($busqueda); ?>"
            class="<?php if ($i == $pagina)
                echo 'active'; ?>"><?php echo $i; ?></a>
    <?php endfor; ?>

    <?php
    if ($end < $totalPaginas) {
        if ($end < $totalPaginas - 1) {
            echo '<span>...</span>';
        }
        echo '<a href="?pagina=' . $totalPaginas . ($seccionId ? "&seccion=" . $seccionId : "") . ($busqueda ? "&buscar=" . urlencode($busqueda) : "") . '">' . $totalPaginas . '</a>';
    }
    ?>

    <?php if ($pagina < $totalPaginas): ?>
        <a
            href="?pagina=<?php echo $pagina + 1; ?><?php if ($seccionId)
                     echo "&seccion=" . $seccionId; ?><?php if ($busqueda)
                             echo "&buscar=" . urlencode($busqueda); ?>">&raquo;</a>
    <?php endif; ?>
</div>


<footer>
    <div class="content-slim">
        <p> &copy; <?php echo date('Y'); ?> | Universidad Tecnológica de Tamaulipas Norte</p>
    </div>
</footer>

<script src="public/js/index.js"></script>
<?php
//* Cerrar la conexión de base de datos
mysqli_close($db);

incluirTemplate('footer');
?>