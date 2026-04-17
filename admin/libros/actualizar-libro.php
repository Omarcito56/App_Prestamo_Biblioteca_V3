<?php
require '../../includes/funciones.php';

$auth = adminAutenticado();

if (!$auth) {
    header('Location: ../login.php');
    exit;
}

//* Validando que el id sea un número
$id = $_GET['id'];
$id = filter_var($id, FILTER_VALIDATE_INT);

if (!$id) {
    header('Location: ../panel-libros.php');
}

//* Base de datos
require '../../includes/config/database.php';
$db = conectarDB();

//? Consulta para obtener los datos de los libros
$consultaLibros = "SELECT * FROM libros WHERE id = {$id}";
$resultadoLibros = mysqli_query($db, $consultaLibros);
$libro = mysqli_fetch_assoc($resultadoLibros);

//? Consulta para obtener las secciones
$consultaSecciones = "SELECT * FROM secciones";
$resultadoSecciones = mysqli_query($db, $consultaSecciones);

//? Consulta para obtener los idiomas
$consultaIdiomas = "SELECT * FROM idiomas";
$resultadoIdiomas = mysqli_query($db, $consultaIdiomas);

//* Arreglo con mensajes de errores
$errores = [
    'titulo' => '',
    'autor' => '',
    'idioma' => '',
    'codigo' => '',
    'editorial' => '',
    'cantidad' => '',
    'seccion' => '',
    'imagen' => '',
    "isbn" => '',
    "edicion" => '',
    "adquisicion" => '',
    "reserva" => '',
    "status" => '',
    "ejemplares" => '',
    "nuevos_ejemplares" => '',
];

//* Iniciando los valores de acuerdo a la información de la base de datos 
$titulo = $libro['titulo'];
$autor = $libro['autor'];
$idioma = $libro['idiomaId'];
$codigo = $libro['codigo'];
$editorial = $libro['editorial'];
$cantidad = $libro['cantidad'];
$status = $libro['status'];
$seccionId = $libro['seccionId'];
$isbn = $libro['isbn'];
$edicion = $libro['edicion'];
$tomo = $libro['tomo'];
$volumen = $libro['volumen'];
$adquisicion = $libro['adquisicion'];
$reserva = $libro['reserva'];
$titulos = $libro['titulos'];
$ejemplares = $libro['ejemplares'];
$imagenLibro = $libro['imagen'];

//* Ejecutar el código después de que el usuario envie el formulario
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $titulo = mysqli_real_escape_string($db, $_POST["titulo"]);
    $autor = mysqli_real_escape_string($db, $_POST["autor"]);
    $idioma = mysqli_real_escape_string($db, $_POST["idioma"]);
    $codigo = mysqli_real_escape_string($db, $_POST["codigo"]);
    $editorial = mysqli_real_escape_string($db, $_POST["editorial"]);
    // Obtenemos la cantidad original, la iremos modificando según la lógica
    $cantidad = $libro['cantidad']; 
    $status = mysqli_real_escape_string($db, $_POST["status"]);
    $seccionId = mysqli_real_escape_string($db, $_POST["seccion"]);
    $isbn = mysqli_real_escape_string($db, $_POST["isbn"]);
    $edicion = mysqli_real_escape_string($db, $_POST["edicion"]);
    $tomo = mysqli_real_escape_string($db, $_POST["tomo"]);
    $volumen = mysqli_real_escape_string($db, $_POST["volumen"]);
    $adquisicion = mysqli_real_escape_string($db, $_POST["adquisicion"]);
    $reserva = mysqli_real_escape_string($db, $_POST["reserva"]);
    $titulos = mysqli_real_escape_string($db, $_POST["titulos"]);
    $ejemplares = mysqli_real_escape_string($db, $_POST["ejemplares"]);
    $nuevos_ejemplares = mysqli_real_escape_string($db, $_POST["nuevos_ejemplares"] ?? "0");

    //* Asignar files hacia una variable
    $imagen = $_FILES['imagen'];

    if (!$titulo) {
        $errores['titulo'] = "El título del libro es obligatorio";
    } else if (strlen($titulo) > 200) {
        $errores['titulo'] = "El título excedió los 200 caracteres";
    }

    if (!$autor) {
        $errores['autor'] = "El nombre del autor es obligatorio";
    } else if (strlen($autor) > 200) {
        $errores['autor'] = "El autor excedió los 200 caracteres";
    }

    if (!$idioma) {
        $errores['idioma'] = "Elige un idioma";
    }

    if (!$codigo) {
        $errores['codigo'] = "El código es obligatorio";
    } else if (strlen($codigo) > 20) {
        $errores['codigo'] = "El código excedió los 20 caracteres";
    } else {
        // Validar si el código ya existe en la base de datos en la misma sección, excluyendo el libro actual
        $queryCodigo = "SELECT id FROM libros WHERE codigo = '$codigo' AND seccionId = '$seccionId' AND id != {$id} LIMIT 1";
        $resultadoCodigo = mysqli_query($db, $queryCodigo);

        if ($resultadoCodigo) {
            if (mysqli_num_rows($resultadoCodigo) > 0) {
                $errores['codigo'] = "El código ya existe en la sección seleccionada";
            }
        } else {
            // Mostrar error en caso de falla en la consulta
            $errores['codigo'] = "Error en la consulta: " . mysqli_error($db);
        }
    }

    if (!$editorial) {
        $errores['editorial'] = "El campo editorial es obligatorio";
    } else if (strlen($editorial) > 200) {
        $errores['editorial'] = "La editorial excedió los 200 caracteres";
    }

    // Eliminamos la validación del POST de cantidad ya que ahora es automático
    if ($ejemplares === '' || !filter_var($ejemplares, FILTER_VALIDATE_INT) || $ejemplares <= 0 || $ejemplares > 10000) {
        $errores['ejemplares'] = "Los ejemplares deben ser un número válido entre 1 y 10,000";
    } else if ($ejemplares > $libro['ejemplares']) {
        $errores['ejemplares'] = "Solo puedes RESTAR ejemplares manualmente. Para agregar más, usa el campo de arriba.";
    } else {
        // Calcular la baja por pérdida/daño
        $libros_perdidos = $libro['ejemplares'] - $ejemplares;
        $cantidad = $cantidad - $libros_perdidos;
        
        if ($cantidad < 0) {
            $errores['ejemplares'] = "No puedes dar de baja estos ejemplares porque actualmente se encuentran prestados a alumnos. Espera a que los devuelvan.";
        }
    }

    if ($nuevos_ejemplares !== "" && $nuevos_ejemplares != "0") {
        if (!filter_var($nuevos_ejemplares, FILTER_VALIDATE_INT) || $nuevos_ejemplares < 0) {
            $errores['nuevos_ejemplares'] = "Los nuevos ejemplares a agregar deben ser un número válido mayor a cero";
        }
    }

    if ($titulos !== "" && (!filter_var($titulos, FILTER_VALIDATE_INT) || $titulos < 0)) {
        $titulos = 0; 
    } else if ($titulos > 10000) {
        $titulos = 10000;
    }

    if (!$seccionId) {
        $errores['seccion'] = "Elige una sección";
    }

    if (!$isbn) {
        $errores['isbn'] = "El ISBN es obligatorio";
    } else {
        $isbn_clean = trim($isbn);
        if (!preg_match('/^[0-9\-]+$/', $isbn_clean)) {
            $errores['isbn'] = "El ISBN solo puede contener números y guiones";
        } else {
            $num_digits = preg_match_all('/\d/', $isbn_clean);
            $num_hyphens = preg_match_all('/-/', $isbn_clean);
            
            if ($num_digits !== 13 || $num_hyphens !== 4) {
                $errores['isbn'] = "El ISBN debe contener exactamente 13 números y 4 guiones";
            }
        }
    }

    if (!$edicion) {
        $errores['edicion'] = "El campo edición es obligatorio";
    } else if (strlen($edicion) > 255) {
        $errores['edicion'] = "La edición excedió los 255 caracteres";
    }

    if (strlen($tomo) > 255) $tomo = substr($tomo, 0, 255);
    if (strlen($volumen) > 255) $volumen = substr($volumen, 0, 255);

    $opciones_adquisicion = ['Recurso propio', 'Donado'];
    if (!$adquisicion || !in_array($adquisicion, $opciones_adquisicion)) {
        $errores['adquisicion'] = "Elige un tipo de adquisición válido";
    }

    $opciones_reserva = ['Aplica', 'No aplica'];
    if (!$reserva || !in_array($reserva, $opciones_reserva)) {
        $errores['reserva'] = "Elige un tipo de reserva válido";
    }

    $opciones_status = ['Activo', 'Inactivo'];
    if (!$status || !in_array($status, $opciones_status)) {
        $errores['status'] = "Seleccione un status válido";
    }

    if ($imagen['name'] && !$imagen['error']) {
        $mime_type = mime_content_type($imagen['tmp_name']);
        $allowed_mimes = ['image/jpeg', 'image/png', 'image/jpg'];
        if (!in_array($mime_type, $allowed_mimes)) {
            $errores['imagen'] = "El archivo no es una imagen válida (solo JPG/PNG)";
        }
    }

    //? Validar por tamaño (máximo 1MB)
    $medida = 1000 * 1000;

    if ($imagen['size'] > $medida) {
        $errores['imagen'] = "La imagen es muy pesada (máximo 1MB)";
    }


    //* Revisar que el arreglo de errores esté vacio 
    if (!array_filter($errores)) {

        // Si se agregaron libros nuevos, sumar al inventario
        if ($nuevos_ejemplares !== "" && $nuevos_ejemplares > 0) {
            $cantidad += $nuevos_ejemplares;
            $ejemplares += $nuevos_ejemplares;
        }

        //  Crear una carpeta
        $carpetaImagenes = "../../imagenes/";

        if (!is_dir($carpetaImagenes)) {
            mkdir($carpetaImagenes);
        }

        $nombreImagen = '';

        //* Subida de archivos

        if ($imagen['name']) {
            // Eliminar la imagen previa
            unlink($carpetaImagenes . $libro['imagen']);

            // Generar un nombre único
            $nombreImagen = md5(uniqid(rand(), true)) . ".jpg";

            // Subir la imagen
            move_uploaded_file($imagen['tmp_name'], $carpetaImagenes . $nombreImagen);

            // TRUCO WINDOWS IIS: Copiar y reemplazar el archivo para heredar permisos automáticamente
            $rutaTempIIS = $carpetaImagenes . 'temp_' . $nombreImagen;
            $rutaFinalIIS = $carpetaImagenes . $nombreImagen;
            if (file_exists($rutaFinalIIS)) {
                copy($rutaFinalIIS, $rutaTempIIS);
                unlink($rutaFinalIIS);
                rename($rutaTempIIS, $rutaFinalIIS);
            }
        } else {
            $nombreImagen = $libro['imagen'];
        }

        //* Actualizar la base de datos
        $query = "UPDATE libros SET 
            titulo = UPPER('$titulo'), 
            autor = UPPER('$autor'), 
            imagen = '{$nombreImagen}',  
            codigo = UPPER('$codigo'), 
            editorial = UPPER('$editorial'), 
            cantidad = {$cantidad}, 
            status = '{$status}', 
            seccionId = {$seccionId}, 
            idiomaId = {$idioma}, 
            isbn = UPPER('$isbn'), 
            edicion = '{$edicion}', 
            titulos = '{$titulos}', 
            ejemplares = '{$ejemplares}', 
            tomo = '{$tomo}', 
            volumen = '{$volumen}', 
            adquisicion = '{$adquisicion}', 
            reserva = '{$reserva}', 
            actualizado = NOW() 
            WHERE id = {$id}";

        $resultado = mysqli_query($db, $query);

        if ($resultado) {
            // Redireccionar al usuario
            header("Location:../panel-libros.php?resultado=2");
        }
    }
}

incluirTemplate('sidebar-formularios');
?>

<!-- Contenido Principal -->
<div class="container main--content">
    <div class="tabular--wrapper">
        <div class="tabular--botones">
            <a href="../panel-libros.php">
                <button title="Volver" class="btnAgregar">
                    <i class="fas fa-arrow-left"></i> Volver
                </button>
            </a>
        </div>
        <div class="table--container">
            <form class="book-form" method="POST" enctype="multipart/form-data">
                <h1>Actualizar libro</h1>

                <div class="form-grid">
                    <div class="form-group">
                        <label for="titulo">Título</label>
                        <input type="text" id="titulo" name="titulo" value="<?php echo htmlspecialchars($titulo ?? ''); ?>" style="text-transform:capitalize;" maxlength="200">
                        <?php if ($errores['titulo']): ?>
                            <div class="alerta error"><?php echo $errores['titulo']; ?></div>
                        <?php endif; ?>
                    </div>
                    <div class="form-group">
                        <label for="autor">Autor</label>
                        <input type="text" id="autor" name="autor" value="<?php echo htmlspecialchars($autor ?? ''); ?>" style="text-transform:capitalize;" maxlength="200">
                        <?php if ($errores['autor']): ?>
                            <div class="alerta error"><?php echo $errores['autor']; ?></div>
                        <?php endif; ?>
                    </div>
                    <div class="form-group">
                        <label for="imagen">Imagen</label>
                        <input type="file" id="imagen" name="imagen" accept="image/jpg,jpeg,">
                        <img src="../../imagenes/<?php echo $imagenLibro; ?>" alt="" class="imagen-small">
                        <?php if ($errores['imagen']): ?>
                            <div class="alerta error"><?php echo $errores['imagen']; ?></div>
                        <?php endif; ?>
                    </div>
                    <div class="form-group">
                        <label for="idioma">Idioma</label>
                        <select id="idioma" name="idioma">
                            <option value="" disabled selected>Seleccione un idioma</option>
                            <?php while ($idiomas = mysqli_fetch_assoc($resultadoIdiomas)): ?>
                                <option <?php echo $idioma === $idiomas['id'] ? 'selected' : ''; ?> value="<?php echo $idiomas['id']; ?>"><?php echo $idiomas['idioma']; ?></option>
                            <?php endwhile ?>
                        </select>
                        <?php if ($errores['idioma']): ?>
                            <div class="alerta error"><?php echo $errores['idioma']; ?></div>
                        <?php endif; ?>
                    </div>
                    <div class="form-group">
                        <label for="codigo">Código</label>
                        <input type="text" id="codigo" name="codigo" value="<?php echo htmlspecialchars($codigo ?? ''); ?>" style="text-transform:uppercase;" maxlength="20">
                        <?php if ($errores['codigo']): ?>
                            <div class="alerta error"><?php echo $errores['codigo']; ?></div>
                        <?php endif; ?>
                    </div>
                    <div class="form-group">
                        <label for="editorial">Editorial</label>
                        <input type="text" id="editorial" name="editorial" value="<?php echo htmlspecialchars($editorial ?? ''); ?>" maxlength="200">
                        <?php if ($errores['editorial']): ?>
                            <div class="alerta error"><?php echo $errores['editorial']; ?></div>
                        <?php endif; ?>
                    </div>
                    <div class="form-group">
                        <label for="isbn">ISBN</label>
                        <input type="text" id="isbn" name="isbn" value="<?php echo htmlspecialchars($isbn ?? ''); ?>" maxlength="17" pattern="[0-9\-]+" title="Debe contener exactamente 13 números y 4 guiones" oninput="this.value = this.value.replace(/[^0-9\-]/g, '')" placeholder="Ej: 978-3-16-148410-0">
                        <?php if ($errores['isbn']): ?>
                            <div class="alerta error"><?php echo $errores['isbn']; ?></div>
                        <?php endif; ?>
                    </div>
                    <div class="form-group">
                        <label for="edicion">Edición</label>
                        <input type="text" id="edicion" name="edicion" value="<?php echo htmlspecialchars($edicion !== '' ? $edicion : 'N/A'); ?>" maxlength="255">
                        <?php if ($errores['edicion']): ?>
                            <div class="alerta error"><?php echo $errores['edicion']; ?></div>
                        <?php endif; ?>
                    </div>
                    <div class="form-group">
                        <label for="tomo">Tomo</label>
                        <input type="text" id="tomo" name="tomo" value="<?php echo htmlspecialchars($tomo !== '' ? $tomo : 'N/A'); ?>" maxlength="255">
                    </div>
                    <div class="form-group">
                        <label for="volumen">Volumen</label>
                        <input type="text" id="volumen" name="volumen" value="<?php echo htmlspecialchars($volumen !== '' ? $volumen : 'N/A'); ?>" maxlength="255">
                    </div>
                    <div class="form-group" style="grid-column: 1 / -1; background-color: #f0f8ff; padding: 15px; border-radius: 8px; border: 1px dashed #31708f;">
                        <label for="nuevos_ejemplares" style="color: #31708f; font-weight: bold;">[+] Agregar nuevos ejemplares (Stock Entrante)</label>
                        <p style="font-size: 11px; margin-bottom: 8px; color: #31708f; margin-top: 5px;">Si llegaron nuevos libros idénticos, escribe la cantidad extra aquí. Se sumarán de forma automática a los campos de abajo al guardar.</p>
                        <input type="number" min="0" max="1000" id="nuevos_ejemplares" name="nuevos_ejemplares" value="<?php echo htmlspecialchars($nuevos_ejemplares ?? ''); ?>" placeholder="Ej: 5 (Dejar vacío si no agregaste stock)">
                        <?php if (isset($errores['nuevos_ejemplares']) && $errores['nuevos_ejemplares']): ?>
                            <div class="alerta error"><?php echo htmlspecialchars($errores['nuevos_ejemplares']); ?></div>
                        <?php endif; ?>
                    </div>

                    <div class="form-group">
                        <label for="cantidad">Disponibles</label>
                        <p style="font-size: 10px; color: #777;">*Calculado automáticamente por el programa</p>
                        <input readonly type="number" id="cantidad" name="cantidad" value="<?php echo htmlspecialchars($cantidad !== '' ? $cantidad : '1'); ?>" style="background-color: #eee;">
                        <?php if ($errores['cantidad']): ?>
                            <div class="alerta error"><?php echo $errores['cantidad']; ?></div>
                        <?php endif; ?>
                    </div>
                    <div class="form-group">
                        <label for="titulos">Títulos</label>
                        <input readonly type="number" min="0" max="10000" id="titulos" name="titulos" value="<?php echo htmlspecialchars($titulos !== '' ? $titulos : '1'); ?>" style="background-color: #eee;">
                    </div>
                    <div class="form-group">
                        <label for="ejemplares">Ejemplares Totales (Ajuste Manual)</label>
                        <p style="font-size: 10px; color: #777;">*Editar solo por pérdidas/daños</p>
                        <input type="number" min="1" max="<?php echo htmlspecialchars($libro['ejemplares']); ?>" id="ejemplares" name="ejemplares" value="<?php echo htmlspecialchars($ejemplares ?? ''); ?>">
                        <?php if ($errores['ejemplares']): ?>
                            <div class="alerta error"><?php echo $errores['ejemplares']; ?></div>
                        <?php endif; ?>
                    </div>
                    <div class="form-group">
                        <label for="adquisicion">Tipo de adquisición</label>
                        <select name="adquisicion" id="adquisicion">
                            <option selected value="">--Seleccionar--</option>
                            <option <?php echo "Recurso propio" === $adquisicion ? 'selected' : ''; ?> value="Recurso propio">Recurso propio</option>
                            <option <?php echo "Donado" === $adquisicion ? 'selected' : ''; ?> value="Donado">Donado</option>
                        </select>
                        <?php if ($errores['adquisicion']): ?>
                            <div class="alerta error"><?php echo htmlspecialchars($errores['adquisicion']); ?></div>
                        <?php endif; ?>
                    </div>
                    <div class="form-group">
                        <label for="reserva">Tipo de reserva</label>
                        <select name="reserva" id="reserva">
                            <option selected value="">--Seleccionar--</option>
                            <option <?php echo "Aplica" === $reserva ? 'selected' : ''; ?> value="Aplica">Aplica</option>
                            <option <?php echo "No aplica" === $reserva ? 'selected' : ''; ?> value="No aplica">No aplica</option>
                        </select>
                        <?php if ($errores['reserva']): ?>
                            <div class="alerta error"><?php echo htmlspecialchars($errores['reserva']); ?></div>
                        <?php endif; ?>
                    </div>
                    <div class="form-group">
                        <label for="status">Estatus</label>
                        <select name="status" id="status">
                            <option selected value="">--Seleccionar--</option>
                            <option value="Activo" <?php echo $status === "Activo" ? "selected" : ""; ?>>Activo</option>
                            <option value="Inactivo" <?php echo $status === "Inactivo" ? "selected" : ""; ?>>Inactivo</option>
                        </select>
                        <?php if ($errores['status']): ?>
                            <div class="alerta error"><?php echo htmlspecialchars($errores['status']); ?></div>
                        <?php endif; ?>
                    </div>
                    <div class="form-group">
                        <label for="seccion">Sección</label>
                        <select id="seccion" name="seccion">
                            <option value="" disabled selected>Seleccione una sección</option>
                            <?php while ($seccion = mysqli_fetch_assoc($resultadoSecciones)): ?>
                                <option <?php echo $seccionId === $seccion['id'] ? 'selected' : ''; ?> value="<?php echo $seccion['id']; ?>"><?php echo $seccion['nombre_seccion']; ?></option>
                            <?php endwhile ?>
                        </select>
                        <?php if ($errores['seccion']): ?>
                            <div class="alerta error"><?php echo $errores['seccion']; ?></div>
                        <?php endif; ?>
                    </div>
                </div>
                <button type="submit" class="btnAceptado"><i class="fas fa-save" style="margin-right: 5px;"></i>Guardar cambios</button>
            </form>
        </div>
    </div>
</div>

<?php
incluirTemplate('footer');
?>