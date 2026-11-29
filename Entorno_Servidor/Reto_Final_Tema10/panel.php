<?php
session_start();

if (!isset($_SESSION['usuario'])){
    header('Location: login.php');
    exit;
}

$maximaInactividad = 10 * 60;

if (isset($_SESSION['ultimo_acceso']) && (time() - $_SESSION['ultimo_acceso'] > $maximaInactividad)){
    $_SESSION = [];
    session_destroy();
    header('Location: login.php?expirada=1');
    exit;
}
$_SESSION['ultimo_acceso'] = time();


if (!isset($_SESSION['visitas'])){
    $_SESSION['visitas'] = 0;
} 
$_SESSION['visitas']++;


$usuario = htmlspecialchars($_SESSION['usuario'], ENT_QUOTES, 'UTF-8');
$rol = htmlspecialchars($_SESSION['rol'], ENT_QUOTES, 'UTF-8');
?>
<html>
    <p> Hola <?=$usuario?>, tu rol es <?= $rol ?>. Tienes <?= $_SESSION['visitas']?> visita/s</p>
    <a href="logout.php">Cerrar sesión</a>
    
</html>