<?php
session_start();

$usuarioValido = "nico";
$passwordValida = "1234";
$rolValido = "alumno";

$mensaje = "";

if (isset($_GET['expirada']) && $_GET['expirada'] === '1') {
    $mensaje = "Tu sesión ha expirado por inactividad";
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $usuario = $_POST['usuario'] ?? '';
    $password = $_POST['password'] ?? '';


    if ($usuario === $usuarioValido && $password === $passwordValida) {
        session_regenerate_id(true);
        $_SESSION['usuario'] = $usuarioValido;
        $_SESSION['rol'] = $rolValido;
        $_SESSION['ultimo_acceso'] = time();

        header('Location: panel.php');
        exit;
    } else {
        $mensaje = "Usuario o contraseña incorrectos";
    }
}



?>

<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Formulario Login</title>
</head>

<body>

<?php if (!empty($mensaje)): ?>
    <p><?=htmlspecialchars($mensaje, ENT_QUOTES, 'UTF-8')?><p>
<?php endif; ?>

    <form method="POST">
        <input type="text" name="usuario" required>
        <input type="password" name="password" required>
        <button type="submit">Entrar</button>
    </form>

</body>

</html>