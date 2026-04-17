<?php
require __DIR__ . '/../../vendor/autoload.php';


use Dotenv\Dotenv;

$dotenv = Dotenv::createImmutable(__DIR__ . '/../../');

$dotenv->load();

function conectarDB(): mysqli
{
    $host = $_ENV['HOST'] ?? '127.0.0.1';
    $usuario = $_ENV['USUARIO'] ?? 'root';
    $password = $_ENV['PASSWORD'] ?? '';
    $database = $_ENV['DATABASE'] ?? 'bibliotecaprestamos';

    $db = mysqli_connect($host, $usuario, $password, $database);

    if (!$db) {
        echo "Error base de datos no conectada";
        exit;
    }

    return $db;
}
