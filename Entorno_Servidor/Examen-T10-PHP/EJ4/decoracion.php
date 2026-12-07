<?php
session_start();

$decoracion = ['luces', 'estrella', 'arbol'];
$decoracionRecibida = $_GET['decoracion'] ?? 'arbol';

if (in_array($decoracionRecibida, $decoracion, true)) {
    $_SESSION['decoracion'] = $decoracionRecibida;
}

?>

<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Decoracion</title>
</head>

<body>
    <p>La decoración es: <?= htmlspecialchars($decoracionRecibida) ?></p>
</body>

</html>