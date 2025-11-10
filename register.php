<?php
require_once 'config.php';

$username = $password = $confirm_password = "";
$username_err = $password_err = $confirm_password_err = "";
$registro_exitoso = false;
$mensaje_alerta = ""; 

// 1. Verificar si ya existen usuarios para bloquear el registro
$sql_check = "SELECT id FROM usuarios LIMIT 1";
$result_check = mysqli_query($link, $sql_check);

if ($result_check === false) {
    $mensaje_alerta = "ERROR CRÍTICO: No se puede acceder a la tabla de usuarios. Error MySQL: " . mysqli_error($link);
} elseif (mysqli_num_rows($result_check) > 0) {
    header("location: login.php");
    exit;
}

if ($_SERVER["REQUEST_METHOD"] == "POST") {

    if (empty(trim($_POST["username"]))) {
        $username_err = "Por favor ingrese un nombre de usuario.";
    } else {
        $username = trim($_POST["username"]);
    }

    if (empty(trim($_POST["password"]))) {
        $password_err = "Por favor ingrese una contraseña.";     
    } elseif (strlen(trim($_POST["password"])) < 6) {
        $password_err = "La contraseña debe tener al menos 6 caracteres.";
    } else {
        $password = trim($_POST["password"]);
    }
    
    if (empty(trim($_POST["confirm_password"]))) {
        $confirm_password_err = "Por favor confirme la contraseña.";     
    } else {
        $confirm_password = trim($_POST["confirm_password"]);
        if (empty($password_err) && ($password != $confirm_password)) {
            $confirm_password_err = "Las contraseñas no coinciden.";
        }
    }

    if (empty($username_err) && empty($password_err) && empty($confirm_password_err)) {
        
        // CORRECCIÓN: Se usa 'password_hash'
        $sql = "INSERT INTO usuarios (username, password_hash) VALUES (?, ?)";
         
        if ($stmt = mysqli_prepare($link, $sql)) {
            mysqli_stmt_bind_param($stmt, "ss", $param_username, $param_password);
            
            $param_username = $username;
            $param_password = password_hash($password, PASSWORD_DEFAULT);

            if (mysqli_stmt_execute($stmt)) {
                $registro_exitoso = true;
            } else {
                $mensaje_alerta = "ERROR CRÍTICO AL INSERTAR USUARIO. Error MySQL: " . mysqli_error($link);
            }

            mysqli_stmt_close($stmt);
        }
    }
}
?>
 
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Registro de Administrador</title>
    <link href="https://cdn.jsdelivr.net/npm/bootswatch@5.3.3/dist/darkly/bootstrap.min.css" rel="stylesheet">
    <?php if ($registro_exitoso): ?>
    <script>
        alert('Administrador registrado exitosamente. Ahora inicie sesión.');
        window.location.href='login.php';
    </script>
    <?php endif; ?>
</head>
<body>
    <div class="container mt-5">
        <div class="row justify-content-center">
            <div class="col-md-6">
                
                <?php if (!empty($mensaje_alerta)): ?>
                <div class="alert alert-danger" role="alert">
                    <?= $mensaje_alerta ?>
                </div>
                <?php endif; ?>

                <div class="card bg-secondary shadow-lg rounded-3">
                    <div class="card-header text-white">
                        <h4 class="mb-0 text-center">Registro de **Primer Administrador**</h4>
                    </div>
                    <div class="card-body">
                        <p class="text-danger">**¡IMPORTANTE!** Este registro solo debe usarse una vez.</p>
                        
                        <form action="<?php echo htmlspecialchars($_SERVER["PHP_SELF"]); ?>" method="post">
                            <div class="mb-3">
                                <label class="form-label">Nombre de Usuario</label>
                                <input type="text" name="username" class="form-control <?php echo (!empty($username_err)) ? 'is-invalid' : ''; ?>" value="<?php echo $username; ?>">
                                <div class="invalid-feedback"><?php echo $username_err; ?></div>
                            </div>    
                            <div class="mb-3">
                                <label class="form-label">Contraseña</label>
                                <input type="password" name="password" class="form-control <?php echo (!empty($password_err)) ? 'is-invalid' : ''; ?>" value="<?php echo $password; ?>">
                                <div class="invalid-feedback"><?php echo $password_err; ?></div>
                            </div>
                            <div class="mb-3">
                                <label class="form-label">Confirmar Contraseña</label>
                                <input type="password" name="confirm_password" class="form-control <?php echo (!empty($confirm_password_err)) ? 'is-invalid' : ''; ?>">
                                <div class="invalid-feedback"><?php echo $confirm_password_err; ?></div>
                            </div>
                            <div class="d-grid gap-2">
                                <button type="submit" class="btn btn-primary">Registrar Administrador</button>
                            </div>
                        </form>
                    </div>
                    <div class="card-footer text-center">
                         <a href="login.php">¿Ya tienes una cuenta? Inicia sesión aquí.</a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</body>
</html>
