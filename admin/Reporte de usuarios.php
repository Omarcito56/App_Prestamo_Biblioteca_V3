<?php
require '../includes/funciones.php';

$auth = adminAutenticado();

if (!$auth) {
    header('Location: login.php');
    exit;
}

require '../fpdf/fpdf.php';
require '../includes/config/database.php';

$db = conectarDB();

// Configurar la conexión a la base de datos para usar UTF-8
mysqli_set_charset($db, 'utf8');

// Consulta para obtener los datos
$query = "
SELECT 
    id, 
    nombre, 
    apellido, 
    matricula, 
    carreraId, 
    especialidadId, 
    email 
FROM 
    usuarios 
WHERE usuarios.estatus = 1
ORDER BY 
    apellido ASC
";
$resultadoQuery = mysqli_query($db, $query);

class PDF extends FPDF
{
    function Header()
    {
        // Logo
        $this->Image('logouttn.png', 14, 6, 35);
        $this->Image('logoceit.jpg', 390, 4, 35);
        $this->SetFont('Arial', 'B', 19);
        $this->Cell(0, 10, 'USUARIOS INTERNOS', 0, 1, 'C');
        $this->Ln(10);
    }

    function Footer()
    {
        $this->SetY(-15);
        $this->SetFont('Arial', 'I', 8);
        $this->Cell(0, 10, utf8_decode('Página ') . $this->PageNo() . '/{nb}', 0, 0, 'C');
    }
}

// 'L' para orientación horizontal, 'mm' para milímetros, array(216, 356) para tamaño oficio
$pdf = new PDF('L', 'mm', array(216, 440));
$pdf->AliasNbPages();
$pdf->AddPage();
$pdf->SetFont('Arial', 'B', 10);

// Establecer la zona horaria correcta
date_default_timezone_set('America/Mexico_City');

// Generar la fecha actual
$fecha_actual = date('d/m/Y');

// Agregar la celda con la fecha
$pdf->Cell(0, 10, utf8_decode('REPORTE GENERADO EL DÍA: ') . $fecha_actual, 0, 1, 'C');

// Encabezado de la tabla
$header = array('No.', 'Nombre', utf8_decode('Matrícula'), 'Carrera', 'Especialidad', utf8_decode('Correo electrónico'));
$widths = array(10, 120, 30, 100, 100, 60);

// Generar el encabezado de la tabla
for ($i = 0; $i < count($header); $i++) {
    $pdf->Cell($widths[$i], 10, $header[$i], 1, 0, 'C');
}
$pdf->Ln();

$pdf->SetFont('Arial', '', 10);

// Inicializar contador de filas
$numeroFila = 1;

while ($usuario = mysqli_fetch_assoc($resultadoQuery)) {
    // Añadir celda con el número de fila
    $pdf->Cell($widths[0], 10, $numeroFila, 1, 0, 'C');
    $pdf->Cell($widths[1], 10, utf8_decode($usuario['apellido']) . " " . utf8_decode($usuario['nombre']), 1);
    $pdf->Cell($widths[2], 10, $usuario['matricula'], 1, 0, 'C');
    $pdf->Cell($widths[3], 10, utf8_decode($usuario['carreraId']), 1, 0);
    $pdf->Cell($widths[4], 10, utf8_decode($usuario['especialidadId']), 1, 0);
    $pdf->Cell($widths[5], 10, utf8_decode($usuario['email']), 1, 0, 'C');
    $pdf->Ln();

    // Incrementar el contador de filas
    $numeroFila++;
}

$pdf->Output();
