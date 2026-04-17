<?php
require '../vendor/autoload.php';

use Picqer\Barcode\BarcodeGeneratorPNG;

$text = $_GET['text'] ?? '';
$download = isset($_GET['download']) && $_GET['download'] === 'true';

if (empty($text)) {
    header("HTTP/1.0 404 Not Found");
    exit;
}

$generator = new BarcodeGeneratorPNG();
$barcode = $generator->getBarcode($text, $generator::TYPE_CODE_128, 2, 50);

if ($download) {
    header('Content-Type: application/octet-stream');
    header('Content-Disposition: attachment; filename="barcode-' . $text . '.png"');
    header('Content-Length: ' . strlen($barcode));
} else {
    header('Content-Type: image/png');
}

echo $barcode;
exit;
