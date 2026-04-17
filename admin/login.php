<?php
//* Conexión a base de datos
require '../includes/config/database.php';
require '../includes/config/csrf.php';
$db = conectarDB();

//* Arreglo con errores 
$errores = [
  'matricula' => '',
  'password' => '',
];

$matricula = "";
$password = "";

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
    // Revisar si el administrador existe
    $query = "SELECT * FROM administradores WHERE matricula = ?";
    $stmt = $db->prepare($query);
    $stmt->bind_param('s', $matricula);
    $stmt->execute();
    $resultado = $stmt->get_result();

    if ($resultado->num_rows) {
      // Revisar si la contraseña es correcta
      $administrador = mysqli_fetch_assoc($resultado);

      // Verificar si el password es correcto
      $auth = password_verify($password, $administrador['password']);

      if ($auth) {
        // El usuario está autenticado
        if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
        session_regenerate_id(true);
        // LLenar el arreglo de la sesión
        $_SESSION['administrador'] = $administrador['matricula'];
        $_SESSION['nombre'] = $administrador['nombre'];
        $_SESSION['rol'] = $administrador['rol'];
        $_SESSION['id'] = $administrador['id'];
        $_SESSION['timestamp'] = time();
        $_SESSION['login'] = true;

        // Redirigir al usuario a otra página
        header("Location: panel-control.php");

        exit();
      } else {
        $errores['password'] = "Contraseña incorrecta";
      }
    } else {
      $errores['matricula'] = "El administrador no existe";
    }
  }
}


require '../includes/funciones.php';
incluirTemplate('header-forms');
?>
<link rel="stylesheet" href="../public/css/bundle.css">
<div class="container formulario-container">
  <form class="formulario-estudiante" method="POST">
    <?php echo generarTokenCSRF(); ?>
    <h1>¡Bienvenidos!</h1>
    <div class="formulario-grupo">
      <label for="matricula">Matrícula</label>
      <input type="text" id="matrícula" name="matricula" value="<?php echo htmlspecialchars($matricula); ?>" />
      <?php if ($errores['matricula']): ?>
        <div class="alerta error" style="width: 420px;"><?php echo $errores['matricula']; ?></div>
      <?php endif; ?>
    </div>
    <div class="formulario-grupo">
      <label for="contrasena">Contraseña</label>
      <input type="password" id="contrasena" name="password" />
      <?php if ($errores['password']): ?>
        <div class="alerta error" style="width: 420px;"><?php echo $errores['password']; ?></div>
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
  <div class="content">
    <p> &copy; <?php echo date('Y'); ?> | Universidad Tecnológica de Tamaulipas Norte</p>
  </div>
</footer>
<script src="../public/js/bundle.js"></script>
<?php
incluirTemplate('footer');
?>