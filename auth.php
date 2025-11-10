<?php
// auth.php
session_start();
require_once 'config.php'; 

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    
    // Inicializar error de sesión
    $_SESSION['login_error'] = "Usuario o contraseña incorrectos.";
    
    // Obtener y sanear las entradas
    $username = mysqli_real_escape_string($link, $_POST['username']);
    $password = $_POST['password'];

    // Consultar la base de datos
    $sql = "SELECT password_hash FROM usuarios WHERE username = ?";
    
    // Preparar y ejecutar la sentencia
    if ($stmt = mysqli_prepare($link, $sql)) {
        mysqli_stmt_bind_param($stmt, "s", $username);
        
        if (mysqli_stmt_execute($stmt)) {
            mysqli_stmt_store_result($stmt);

            if (mysqli_stmt_num_rows($stmt) == 1) {
                mysqli_stmt_bind_result($stmt, $hashed_password);
                mysqli_stmt_fetch($stmt);

                // Verificar la contraseña 
                if (password_verify($password, $hashed_password)) {
                    
                    // ¡Login Exitoso!
                    $_SESSION['loggedin'] = true; // Usar 'loggedin' para consistencia
                    $_SESSION['username'] = $username;
                    unset($_SESSION['login_error']); // Limpiar el error
                    
                    mysqli_stmt_close($stmt);
                    mysqli_close($link);
                    
                    // Redirección exitosa
                    header("location: index.php");
                    exit;
                }
            }
        }
        // Cerrar el statement si el código llega aquí y está definido
        if (isset($stmt)) {
            mysqli_stmt_close($stmt); 
        }
    }
    
    // Falla el login: cerrar conexión y redirigir con el mensaje de error
    mysqli_close($link);
    header("location: login.php");
    exit;
}
// NO INCLUIR LA ETIQUETA DE CIERRE ?>
