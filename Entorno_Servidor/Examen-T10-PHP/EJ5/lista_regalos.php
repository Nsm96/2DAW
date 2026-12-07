<?php
session_start();

$regalos = $_SESSION['regalos'] ?? 'Lista vacía';


?>

<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Lista regalos</title>
</head>

<body>
    <p>Los regalos guardados son: <?= htmlspecialchars($regalos, ENT_QUOTES, 'UTF-8') ?></p>
</body>

</html>