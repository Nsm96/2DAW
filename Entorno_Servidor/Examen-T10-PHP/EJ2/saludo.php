<?php
session_start();

$nombre = $_SESSION['visitante'] ?? 'invitado';

?>

<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Saludo</title>
</head>

<body>
    <p>Feliz navidad, <?= htmlspecialchars($nombre, ENT_QUOTES, 'UTF-8') ?></p>
</body>

</html>