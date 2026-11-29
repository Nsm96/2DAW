<?php
// prueba en solitario.

session_start();

$tiempoMaximo = 5 * 60;

if (!isset($_SESSION['usuario']) || (time() - $_SESSION['ultimo_acceso']) > $tiempoMaximo) {
    $_SESSION = [];
    session_destroy();
    header('Location: login.php');
    exit;
} else {
    $_SESSION['ultimo_acceso'] = time();
}

$nombreSeguro = htmlspecialchars($_SESSION['usuario'], ENT_QUOTES, 'UTF-8');
?>

<html>
<p>Hola <?= htmlspecialchars($nombreSeguro) ?></p>

</html>