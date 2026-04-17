<?php
//* Conexión a base de datos
require 'includes/config/database.php';
require 'includes/config/csrf.php';
$db = conectarDB();

//* Arreglo con errores 
$errores = [
  'matricula' => '',
  'password' => '',
];

$matricula = "";
$password = "";
$mostrarOlvide = false; // Solo para controlar el mensaje de recuperación

//? Autenticar el usuario
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  if (!verificarTokenCSRF()) {
    $errores['matricula'] = "Token de seguridad inválido. Recarga la página.";
  }

  $matricula = mysqli_real_escape_string($db, $_POST['matricula']);
  $password = mysqli_real_escape_string($db, $_POST['password']);

  if (!$matricula) {
    $errores['matricula'] = "La matrícula es obligatoria";
  }

  if (!$password) {
    $errores['password'] = "La contraseña es obligatoria";
  }

  if (!array_filter($errores)) {
    // Revisar si el usuario existe
    $query = "SELECT * FROM usuarios WHERE matricula = ? AND estatus = 1";
    $stmt = $db->prepare($query);
    $stmt->bind_param('s', $matricula);
    $stmt->execute();
    $resultado = $stmt->get_result();

    if ($resultado->num_rows) {
      // Obtener los datos del usuario
      $usuario = mysqli_fetch_assoc($resultado);

      // Verificar si el password es correcto
      $auth = password_verify($password, $usuario['password']);

      if ($auth) {
        // El usuario está autenticado
        if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
        session_regenerate_id(true);
        // Llenar el arreglo de la sesión (TUS DATOS ORIGINALES)
        $_SESSION['id'] = $usuario['id'];
        $_SESSION['usuario'] = $usuario['matricula'];
        $_SESSION['nombre'] = $usuario['nombre'];
        $_SESSION['apellido'] = $usuario['apellido'];
        $_SESSION['email'] = $usuario['email'];
        $_SESSION['carreraId'] = $usuario['carreraId'];
        $_SESSION['especialidadId'] = $usuario['especialidadId'];
        $_SESSION['login'] = true;

        // Redirigir al usuario a otra página
        header("Location: index.php");
        exit();
      } else {
        $errores['password'] = "Contraseña incorrecta";
        $mostrarOlvide = true; // Activa el texto de "¿olvidaste tu contraseña?"
      }
    } else {
      $errores['matricula'] = "El usuario no existe";
    }
  }
}

require 'includes/funciones.php';
incluirTemplate('header-forms-user');
?>
<div class="container formulario-container">
  <form class="formulario-estudiante" method="POST">
    <?php echo generarTokenCSRF(); ?>
    <h1>¡Bienvenidos!</h1>
    <div class="formulario-grupo">
      <label for="matricula">Matrícula</label>
      <input type="text" id="matricula" name="matricula" value="<?php echo htmlspecialchars($matricula); ?>" />
      <?php if ($errores['matricula']): ?>
        <div class="alerta error" style="width: 310px;"><?php echo $errores['matricula']; ?></div>
      <?php endif; ?>
    </div>
    <div class="formulario-grupo">
      <label for="contrasena">Contraseña</label>
      <input type="password" id="contrasena" name="password" />
      <?php if ($errores['password']): ?>
        <div class="alerta error" style="width: 310px;"><?php echo $errores['password']; ?></div>

        <?php if ($mostrarOlvide): ?>
          <p style="margin-top: 5px; font-size: 14px;">
            <a href="olvide-password.php?matricula=<?php echo urlencode($matricula); ?>"
              style="color: #007bff; text-decoration: underline;">
              ¿Olvidaste tu contraseña?
            </a>
          </p>
        <?php endif; ?>

      <?php endif; ?>
      <button type="button" class="toggle-password" onclick="mostrarPassword('contrasena')">
        Mostrar
      </button>
    </div>
    <div class="formulario-grupo">
      <button type="submit" class="btn-submit">Iniciar sesión</button>
    </div>
  </form>
</div>

<footer style="margin-top: 92px;">
  <div class="content-slim">
    <p> &copy; <?php echo date('Y'); ?> | Universidad Tecnológica de Tamaulipas Norte</p>
  </div>
</footer>

<?php
//* Cerrar la conexión  
mysqli_close($db);

incluirTemplate('footer');
?>