<?php
// Incluye config.php para asegurar que la sesión esté iniciada
require_once 'config.php';
 
// Verificar si el usuario no ha iniciado sesión
if(!isset($_SESSION["loggedin"]) || $_SESSION["loggedin"] !== true){
    // Si no está logueado, lo redirige al login
    header("location: login.php");
    exit;
}
?>
