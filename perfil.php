<?php

require 'includes/funciones.php';
$auth = usuarioAutenticado();

if (!$auth) {
  header('Location: iniciar-sesion.php');
  exit();
}

// Obtener el nombre del usuario de la sesión
$matricula = isset($_SESSION['usuario']) ? $_SESSION['usuario'] : 'Sin matrícula';
$nombre = isset($_SESSION['nombre']) ? $_SESSION['nombre'] : 'Usuario';
$apellido = isset($_SESSION['apellido']) ? $_SESSION['apellido'] : 'Usuario';
$email = isset($_SESSION['email']) ? $_SESSION['email'] : '';
$carreraId = isset($_SESSION['carreraId']) ? $_SESSION['carreraId'] : '';
$especialidadId = isset($_SESSION['especialidadId']) ? $_SESSION['especialidadId'] : '';
$usuarioId = isset($_SESSION['id']) ? $_SESSION['id'] : 'Sin ID';

//* Conexión a base de datos
require 'includes/config/database.php';
$db = conectarDB();

incluirTemplate('header-user');

?>
<div class="container perfil-banner">
  <?php if (isset($_GET['mensaje']) && $_GET['mensaje'] === 'password_actualizado'): ?>
    <div class="alerta exito"
      style="width: 100%; background-color: #d4edda; color: #155724; border: 1px solid #c3e6cb; padding: 10px; border-radius: 5px; margin-bottom: 20px; text-align: center;">
      La contraseña se actualizó con éxito.
    </div>
  <?php endif; ?>
  <div class="perfil-item">
    <h1 class="perfil-name">Usuario:</h1>
    <span class="perfil-datos"><?php echo $nombre . " " . $apellido; ?></span>
  </div>
  <div class="perfil-item">
    <p class="perfil-info"><strong>Matrícula:</strong></p>
    <span class="perfil-datos"><?php echo $matricula; ?></span>
  </div>
  <div class="perfil-item">
    <p class="perfil-info"><strong>Correo electrónico:</strong></p>
    <span class="perfil-datos" id="email"><?php echo $email; ?></span>
  </div>
  <div class="perfil-item">
    <p class="perfil-info"><strong>Carrera:</strong></p>
    <span class="perfil-datos" name="carreraId"><?php echo $carreraId; ?></span>
  </div>
  <div class="perfil-item">
    <p class="perfil-info"><strong>Especialidad:</strong></p>
    <span class="perfil-datos" name="especialidadId"><?php echo htmlspecialchars($especialidadId); ?></span>
  </div>
  <div class="perfil-item" style="display: flex; flex-direction: column; gap: 10px;">
    <p class="perfil-info"><strong>Contraseña:</strong> <span
        style="font-size: 14px; color: #666; display:block; margin-top:5px;">••••••••••</span>
    </p>
    <a href="actualizar-password.php" class="btn-submit"
      style="width: 200px; text-decoration: none; text-align: center; font-size: 14px; padding: 10px;">Actualizar
      contraseña</a>
  </div>
</div>

<!-- Botones para volver a la pantalla principal -->
<div class="container perfil-botones">
  <a href="index.php" class="btn-Password"><i class="fas fa-arrow-left"></i> Volver</a>
</div>

<footer>
  <div class="content-slim" style="margin-top: 40px;">
    <p> &copy; <?php echo date('Y'); ?> | Universidad Tecnológica de Tamaulipas Norte</p>
  </div>
  </div>
</footer>

<?php
incluirTemplate('footer');
?>

<?php
// Cerrar la conexión
mysqli_close($db);
?>