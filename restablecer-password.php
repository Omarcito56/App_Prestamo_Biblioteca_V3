<?php
require 'includes/config/database.php';
$db = conectarDB();

$token = $_GET['token'] ?? '';
$errores = [];
$exito = false;
$tokenValido = false;
$usuarioId = null;

if ($token) {
    $tokenEscapado = mysqli_real_escape_string($db, $token);
    // Buscar usuario por token
    $query = "SELECT id FROM usuarios WHERE token = '$tokenEscapado' AND estatus = 1 LIMIT 1";
    $resultado = mysqli_query($db, $query);
    if ($resultado->num_rows) {
        $tokenValido = true;
        $usuario = mysqli_fetch_assoc($resultado);
        $usuarioId = $usuario['id'];
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $tokenValido) {
    $password = mysqli_real_escape_string($db, $_POST['password']);

    if (strlen($password) < 6) {
        $errores[] = "La contraseña debe tener al menos 6 caracteres";
    }

    if (empty($errores)) {
        // Encriptar y actualizar
        $passwordHash = password_hash($password, PASSWORD_BCRYPT);
        $query_update = "UPDATE usuarios SET password = '$passwordHash', token = NULL WHERE id = $usuarioId";
        if (mysqli_query($db, $query_update)) {
            $exito = true;
        } else {
            $errores[] = "Hubo un error al actualizar la contraseña";
        }
    }
}

require 'includes/funciones.php';
incluirTemplate('header-forms-user');
?>
<div class="container formulario-container">
    <form class="formulario-estudiante" method="POST">
        <h1>Restablecer Contraseña</h1>

        <?php if (!$token): ?>
            <div class="alerta error" style="width: 310px;">Enlace inválido.</div>
            <p style="margin-top: 15px; text-align:center;">
                <a href="iniciar-sesion.php" style="color: #007bff; text-decoration: underline;">Ir a iniciar sesión</a>
            </p>
        <?php elseif (!$tokenValido && !$exito): ?>
            <div class="alerta error" style="width: 310px;">Token inválido o expirado.</div>
            <p style="margin-top: 15px; text-align:center;">
                <a href="olvide-password.php" style="color: #007bff; text-decoration: underline;">Solicitar de nuevo</a>
            </p>
        <?php elseif ($exito): ?>
            <div class="alerta exito"
                style="width: 310px; background-color: #d4edda; color: #155724; border: 1px solid #c3e6cb; padding: 10px; border-radius: 5px; margin-bottom: 15px;">
                Contraseña actualizada correctamente.
            </div>
            <p style="margin-top: 15px; text-align:center;">
                <a href="iniciar-sesion.php" style="color: #007bff; text-decoration: underline;">Iniciar sesión</a>
            </p>
        <?php else: ?>
            <div class="formulario-grupo">
                <label for="contrasena">Nueva contraseña</label>
                <input type="password" id="contrasena" name="password" required />
                <?php foreach ($errores as $error): ?>
                    <div class="alerta error" style="width: 310px;">
                        <?php echo $error; ?>
                    </div>
                <?php endforeach; ?>
                <button type="button" class="toggle-password" onclick="mostrarPassword('contrasena')">
                    Mostrar
                </button>
            </div>
            <div class="formulario-grupo">
                <button type="submit" class="btn-submit">Guardar contraseña</button>
            </div>
        <?php endif; ?>
    </form>
</div>
<footer style="margin-top: 92px;">
    <div class="content-slim">
        <p> &copy;
            <?php echo date('Y'); ?> | Universidad Tecnológica de Tamaulipas Norte
        </p>
    </div>
</footer>
<?php
mysqli_close($db);
incluirTemplate('footer');
?>