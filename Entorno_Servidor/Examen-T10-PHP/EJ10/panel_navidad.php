<?php
session_start();

$visitas = null;

if (isset($_SESSION['usuario_id'])) {
    $visitas = ($_SESSION['visitas'] ?? 0) + 1;
}

$regalosGuardados = $_SESSION['decoracion'];

?>

<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Panel navidad</title>
</head>

<body>
    <p>Has visitado esta página <?= htmlspecialchars($visitas, ENT_QUOTES, 'UTF-8') ?> veces.</p>
    <a href="./EJ8/logout.php">Cerrar sesión</a>
</body>

</html>