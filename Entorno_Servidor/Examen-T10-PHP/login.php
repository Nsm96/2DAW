<?php



?>

<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login-Test</title>
</head>

<body>

    <form method="POST" action="procesar_login.php">
        <label for="usuario">Usuario: </label>
        <input type="text" name="usuario" required>
        <label for="clave">Contraseña</label>
        <input type="password" name="clave" required>
        <button type="submit">Enviar</button>
    </form>
</body>

</html>