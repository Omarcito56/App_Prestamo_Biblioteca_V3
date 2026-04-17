<?php
require 'includes/funciones.php';
$auth = usuarioAutenticado();

if (!$auth) {
    header('Location: iniciar-sesion.php');
    exit();
}

require 'includes/config/database.php';
$db = conectarDB();

$errores = [];
$usuarioId = $_SESSION['id'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $password_actual = mysqli_real_escape_string($db, $_POST['password_actual']);
    $password_nuevo = mysqli_real_escape_string($db, $_POST['password_nuevo']);
    $password_confirmar = mysqli_real_escape_string($db, $_POST['password_confirmar']);

    if (empty($password_actual)) {
        $errores[] = "La contraseña actual es obligatoria";
    }
    if (strlen($password_nuevo) < 6) {
        $errores[] = "La nueva contraseña debe tener al menos 6 caracteres";
    }
    if ($password_nuevo !== $password_confirmar) {
        $errores[] = "Las contraseñas nuevas no coinciden";
    }

    if (empty($errores)) {
        // Validar la contraseña actual de la DB
        $query = "SELECT password FROM usuarios WHERE id = $usuarioId LIMIT 1";
        $resultado = mysqli_query($db, $query);

        if ($resultado && $resultado->num_rows) {
            $usuario = mysqli_fetch_assoc($resultado);
            $authPassword = password_verify($password_actual, $usuario['password']);

            if (!$authPassword) {
                $errores[] = "La contraseña actual es incorrecta";
            } else {
                // Actualizar la contraseña
                $passwordHash = password_hash($password_nuevo, PASSWORD_BCRYPT);
                $query_update = "UPDATE usuarios SET password = '$passwordHash' WHERE id = $usuarioId";
                if (mysqli_query($db, $query_update)) {
                    // Redirigimos a perfil.php con mensaje de éxito
                    mysqli_close($db);
                    header('Location: perfil.php?mensaje=password_actualizado');
                    exit();
                } else {
                    $errores[] = "Error al guardar en la base de datos.";
                }
            }
        } else {
            $errores[] = "No se encontró el usuario.";
        }
    }
}

incluirTemplate('header-user');
?>

<div class="container perfil-banner" style="max-width: 600px; margin: 40px auto; padding: 20px;">
    <h1 style="text-align: center; margin-bottom: 20px;">Actualizar Contraseña</h1>

    <form method="POST" class="formulario-estudiante"
        style="width: 100%; display: flex; flex-direction: column; align-items: center;">

        <?php foreach ($errores as $error): ?>
            <div class="alerta error" style="width: 100%; max-width: 400px; margin-bottom: 10px;">
                <?php echo $error; ?>
            </div>
        <?php endforeach; ?>

        <div class="formulario-grupo" style="width: 100%; max-width: 400px;">
            <label for="password_actual">Contraseña actual</label>
            <input type="password" id="password_actual" name="password_actual" required
                style="width: 100%; padding: 10px;" />
            <button type="button" class="toggle-password" onclick="mostrarPassword('password_actual')"
                style="margin-top:5px; font-size:12px; cursor:pointer; background:none; border:none; color:#007bff;">Mostrar</button>
        </div>

        <div class="formulario-grupo" style="width: 100%; max-width: 400px; margin-top: 15px;">
            <label for="password_nuevo">Nueva contraseña</label>
            <input type="password" id="password_nuevo" name="password_nuevo" required
                style="width: 100%; padding: 10px;" />
            <button type="button" class="toggle-password" onclick="mostrarPassword('password_nuevo')"
                style="margin-top:5px; font-size:12px; cursor:pointer; background:none; border:none; color:#007bff;">Mostrar</button>
        </div>

        <div class="formulario-grupo" style="width: 100%; max-width: 400px; margin-top: 15px;">
            <label for="password_confirmar">Confirmar nueva contraseña</label>
            <input type="password" id="password_confirmar" name="password_confirmar" required
                style="width: 100%; padding: 10px;" />
            <button type="button" class="toggle-password" onclick="mostrarPassword('password_confirmar')"
                style="margin-top:5px; font-size:12px; cursor:pointer; background:none; border:none; color:#007bff;">Mostrar</button>
        </div>

        <div class="formulario-grupo" style="width: 100%; max-width: 400px; margin-top: 25px;">
            <button type="submit" class="btn-submit" style="width: 100%; padding: 10px; font-size: 16px;">Guardar
                cambios</button>
        </div>

        <div style="margin-top: 15px;">
            <a href="perfil.php" style="color: #666; text-decoration: none;">Cancelar y volver al perfil</a>
        </div>
    </form>
</div>

<footer>
    <div class="content-slim" style="margin-top: 40px;">
        <p> &copy;
            <?php echo date('Y'); ?> | Universidad Tecnológica de Tamaulipas Norte
        </p>
    </div>
</footer>

<?php
mysqli_close($db);
incluirTemplate('footer');
?>