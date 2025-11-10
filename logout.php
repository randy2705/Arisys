<?php
// Iniciar la sesión
session_start();
 
// Vaciar todas las variables de sesión
$_SESSION = array();
 
// Destruir la sesión
session_destroy();
 
// Redirigir al usuario a la página de inicio de sesión (login.php)
header("location: login.php");
exit;
?>
