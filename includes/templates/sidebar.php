<?php
// Suponiendo que tienes el rol del usuario almacenado en una variable de sesión
$rol = $_SESSION['rol'];
?>

<!DOCTYPE html>
<html lang="en">

<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Panel de Administrador</title>
  <!-- Poppins -->
  <link rel="preconnect" href="https://fonts.googleapis.com" />
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
  <link
    href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&display=swap"
    rel="stylesheet" />
  <link rel="stylesheet" href="../public/css/bundle.css" />
  <link rel="icon" href="../logouttn.ico" type="image/x-icon">
  <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
</head>

<body>
  <div class="contenedor">
    <!-- Barra lateral -->
    <div class="sidebar">
      <!-- <div class="logo"></div> -->
      <ul class="menu">
        <li>
          <a href="../admin/panel-control.php">
            <i class="fas fa-swatchbook"></i>
            <span>Reservaciones</span>
          </a>
        </li>
        <?php if ($rol == 1): ?>
          <li>
            <a href="../admin/panel-libros.php">
              <i class="fas fa-book"></i>
              <span>Libros</span>
            </a>
          </li>
        <?php endif; ?>
        <li>
          <a href="panel-prestamos.php">
            <i class="fas fa-calendar-alt"></i>
            <span>Préstamos</span>
          </a>
        </li>
        <li>
          <a href="panel-prestamos-presenciales.php">
            <i class="fas fa-calendar-alt"></i>
            <span>Préstamos externos</span>
          </a>
        </li>
        <li>
          <a href="../admin/panel-usuarios.php">
            <i class="fas fa-user-graduate"></i>
            <span>Usuarios</span>
          </a>
        </li>
        <li>
          <a href="../admin/panel-usuarios-externos.php">
            <i class="fas fa-user"></i>
            <span>Usuarios externos</span>
          </a>
        </li>
        <?php if ($rol == 1): ?>
          <li>
            <a href="../admin/panel-administradores.php">
              <i class="fas fa-user-tie"></i>
              <span>Administradores</span>
            </a>
          </li>
        <?php endif; ?>
        <?php if ($rol == 1): ?>
          <li>
            <a href="../admin/panel-secciones.php">
              <i class="fab fa-elementor"></i>
              <span>Secciones</span>
            </a>
          </li>
        <?php endif; ?>
        <?php if ($rol == 1): ?>
          <li>
            <a href="../admin/estadisticas.php">
              <i class="fas fa-chart-area"></i>
              <span>Estadísticas</span>
            </a>
          </li>
        <?php endif; ?>
        <li class="logout">
          <a href="./cerrar-sesion.php">
            <i class="fas fa-sign-out-alt"></i>
            <span>Cerrar Sesión</span>
          </a>
        </li>
      </ul>
    </div>