<?php 
session_start();

if (!isset($_SESSION['usuario_id'])){
    header('Location: login.php');
    exit;
};

?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>privada</title>
</head>
<body>
    <p>Zona privada</p>
</body>
</html>