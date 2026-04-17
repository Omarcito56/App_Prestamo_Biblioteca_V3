<?php
require '../includes/config/database.php';
require '../vendor/autoload.php';

use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use PhpOffice\PhpSpreadsheet\Style\Color;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Chart\Chart;
use PhpOffice\PhpSpreadsheet\Chart\Legend;
use PhpOffice\PhpSpreadsheet\Chart\Title;
use PhpOffice\PhpSpreadsheet\Chart\PlotArea;
use PhpOffice\PhpSpreadsheet\Chart\Layout;
use PhpOffice\PhpSpreadsheet\Chart\DataSeries;
use PhpOffice\PhpSpreadsheet\Chart\DataSeriesValues;

// Conectar a la base de datos
$db = conectarDB();

// Capturar los datos enviados por el formulario
$fechaInicio = $_GET['fechaInicio'] ?? null;
$fechaFin = $_GET['fechaFin'] ?? null;

// Construir la consulta SQL para obtener los datos de usuarios
$sqlUsuarios = "SELECT DATE_FORMAT(registrado, '%c') AS mes, COUNT(*) AS total_usuarios 
                FROM usuarios 
                WHERE registrado BETWEEN '$fechaInicio' AND '$fechaFin' 
                GROUP BY DATE_FORMAT(registrado, '%Y-%m')";
$resultadoUsuarios = mysqli_query($db, $sqlUsuarios);
$registros_por_mes = array_fill(0, 12, 0);
while ($fila = mysqli_fetch_assoc($resultadoUsuarios)) {
    $mes = intval($fila['mes']) - 1;
    $registros_por_mes[$mes] = $fila['total_usuarios'];
}

// Construir la consulta SQL para préstamos
$sqlPrestamos = "SELECT DATE_FORMAT(fecha_prestamo, '%c') AS mes, COUNT(*) AS total_prestamos 
                 FROM prestamos 
                 WHERE fecha_prestamo BETWEEN '$fechaInicio' AND '$fechaFin' 
                 GROUP BY DATE_FORMAT(fecha_prestamo, '%Y-%m')";
$resultadoPrestamos = mysqli_query($db, $sqlPrestamos);
$prestamos_por_mes = array_fill(0, 12, 0);
while ($fila = mysqli_fetch_assoc($resultadoPrestamos)) {
    $mes = intval($fila['mes']) - 1;
    $prestamos_por_mes[$mes] = $fila['total_prestamos'];
}

// Construir la consulta SQL para obtener el número y nombre de carreras
$sqlCarreras = "SELECT carreraId, COUNT(usuarios.id) AS total_registrados 
                FROM usuarios 
                WHERE registrado BETWEEN '$fechaInicio' AND '$fechaFin' 
                GROUP BY carreraId";
$resultadoCarreras = mysqli_query($db, $sqlCarreras);
$carreras = [];
while ($fila = mysqli_fetch_assoc($resultadoCarreras)) {
    $carreras[] = $fila;
}

// Construir la consulta SQL para obtener la cantidad de préstamos por sección
$sqlPrestamosSecciones = "SELECT secciones.nombre_seccion AS seccion, COUNT(*) AS total 
                 FROM prestamos 
                 JOIN libros ON prestamos.Libros_id = libros.id
                 JOIN secciones ON libros.seccionId = secciones.id 
                 WHERE prestamos.fecha_prestamo BETWEEN '$fechaInicio' AND '$fechaFin' 
                 GROUP BY secciones.nombre_seccion";
$resultadoPrestamosSecciones = mysqli_query($db, $sqlPrestamosSecciones);
$prestamos_secciones = [];
while ($fila = mysqli_fetch_assoc($resultadoPrestamosSecciones)) {
    $prestamos_secciones[] = $fila;
}

// Crear una nueva hoja de cálculo
$spreadsheet = new Spreadsheet();
$sheet = $spreadsheet->getActiveSheet();
$sheet->setTitle('Estadísticas');

// Array con los nombres de los meses
$meses = ["Enero", "Febrero", "Marzo", "Abril", "Mayo", "Junio", "Julio", "Agosto", "Septiembre", "Octubre", "Noviembre", "Diciembre"];

// Escribir los encabezados
$sheet->setCellValue('A1', 'Mes');
$sheet->setCellValue('B1', 'Usuarios');
$sheet->setCellValue('C1', 'Préstamos');

// Escribir los datos de los meses
for ($i = 0; $i < 12; $i++) {
    $sheet->setCellValue('A' . ($i + 2), $meses[$i]);
    $sheet->setCellValue('B' . ($i + 2), $registros_por_mes[$i]);
    $sheet->setCellValue('C' . ($i + 2), $prestamos_por_mes[$i]);
}

// Escribir los encabezados para las carreras y préstamos por sección
$startRow = 15;
$sheet->setCellValue('A' . $startRow, 'Carrera');
$sheet->setCellValue('B' . $startRow, 'Total de usuarios registrados');
$sheet->setCellValue('C' . $startRow, 'Sección');
$sheet->setCellValue('D' . $startRow, 'Préstamos');

// Escribir los datos de las carreras
foreach ($carreras as $index => $carrera) {
    $sheet->setCellValue('A' . ($startRow + $index + 1), $carrera['carreraId']);
    $sheet->setCellValue('B' . ($startRow + $index + 1), $carrera['total_registrados']);
}

// Escribir los datos de los préstamos por sección
foreach ($prestamos_secciones as $index => $seccion) {
    $sheet->setCellValue('C' . ($startRow + $index + 1), $seccion['seccion']);
    $sheet->setCellValue('D' . ($startRow + $index + 1), $seccion['total']);
}

// Aplicar bordes y colores a los encabezados
$headerStyle = [
    'font' => [
        'bold' => true,
        'color' => ['argb' => 'FFFFFFFF'],
    ],
    'fill' => [
        'fillType' => Fill::FILL_SOLID,
        'startColor' => ['argb' => 'FF09A787'],
    ],
    'borders' => [
        'allBorders' => [
            'borderStyle' => Border::BORDER_THIN,
        ],
    ],
];

$sheet->getStyle('A1:C1')->applyFromArray($headerStyle);
$sheet->getStyle('A' . $startRow . ':D' . $startRow)->applyFromArray($headerStyle);

// Aplicar bordes a todos los datos
$dataStyle = [
    'borders' => [
        'allBorders' => [
            'borderStyle' => Border::BORDER_THIN,
        ],
    ],
];
$sheet->getStyle('A2:C13')->applyFromArray($dataStyle);
$sheet->getStyle('A' . ($startRow + 1) . ':B' . ($startRow + count($carreras)))->applyFromArray($dataStyle);
$sheet->getStyle('C' . ($startRow + 1) . ':D' . ($startRow + count($prestamos_secciones)))->applyFromArray($dataStyle);

// Ajustar automáticamente el ancho de las columnas
foreach (range('A', 'D') as $col) {
    $sheet->getColumnDimension($col)->setAutoSize(true);
}

// Generar gráficos

// Verificar que la consulta de préstamos por sección tenga resultados
if (count($prestamos_secciones) > 0) {
    $dataSeriesLabels = [new DataSeriesValues('String', 'Estadísticas!$D$' . $startRow, null, 1)];
    $xAxisTickValues = [new DataSeriesValues('String', 'Estadísticas!$D$' . ($startRow + 1) . ':$D$' . ($startRow + count($prestamos_secciones)), null, count($prestamos_secciones))];
    $dataSeriesValues = [new DataSeriesValues('Number', 'Estadísticas!$D$' . ($startRow + 1) . ':$D$' . ($startRow + count($prestamos_secciones)), null, count($prestamos_secciones))];

    $series = new DataSeries(
        DataSeries::TYPE_BARCHART,
        DataSeries::GROUPING_CLUSTERED,
        range(0, count($dataSeriesValues) - 1),
        $dataSeriesLabels,
        $xAxisTickValues,
        $dataSeriesValues
    );

    $layout = new Layout();
    $plotArea = new PlotArea($layout, [$series]);
    $legend = new Legend(Legend::POSITION_RIGHT, null, false);
    $title = new Title('Préstamos por sección');
    $chart = new Chart('Préstamos por sección', $title, $legend, $plotArea);

    $chart->setTopLeftPosition('G2');
    $chart->setBottomRightPosition('O20');
    $sheet->addChart($chart);
}

// Verificar que la consulta de usuarios por carrera tenga resultados
if (count($carreras) > 0) {
    $dataSeriesLabels = [new DataSeriesValues('String', 'Estadísticas!$B$' . $startRow, null, 1)];
    $xAxisTickValues = [new DataSeriesValues('String', 'Estadísticas!$A$' . ($startRow + 1) . ':$A$' . ($startRow + count($carreras)), null, count($carreras))];
    $dataSeriesValues = [new DataSeriesValues('Number', 'Estadísticas!$B$' . ($startRow + 1) . ':$B$' . ($startRow + count($carreras)), null, count($carreras))];

    $series = new DataSeries(
        DataSeries::TYPE_BARCHART,
        DataSeries::GROUPING_CLUSTERED,
        range(0, count($dataSeriesValues) - 1),
        $dataSeriesLabels,
        $xAxisTickValues,
        $dataSeriesValues
    );

    $layout = new Layout();
    $plotArea = new PlotArea($layout, [$series]);
    $legend = new Legend(Legend::POSITION_RIGHT, null, false);
    $title = new Title('Usuarios');
    $chart = new Chart('Usuarios', $title, $legend, $plotArea);

    $chart->setTopLeftPosition('G21');
    $chart->setBottomRightPosition('O39');
    $sheet->addChart($chart);
}

// Exportar el archivo Excel
$writer = new Xlsx($spreadsheet);
$writer->setIncludeCharts(true);
$filename = 'estadisticas_prestamos_' . date('Ymd') . '.xlsx';
header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
header('Content-Disposition: attachment;filename="' . $filename . '"');
header('Cache-Control: max-age=0');
$writer->save('php://output');
exit;
