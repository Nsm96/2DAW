<?php
// visitas.php

session_start();

if (isset($_GET['reset']) &&  $_GET['reset'] === '1') {
    $_SESSION = [];
    if (ini_get("session.use_cookies")) {
        $params = session_get_cookie_params();
        setcookie(
            session_name(),
            '',
            time() - 42000,
            $params['path'],
            $params['domain'],
            $params['secure'],
            $params['httponly']
        );
    }

    session_destroy();
    header('Location: visitas.php');
    exit;
}

if (!isset($_SESSION['visitas'])) {
    $_SESSION['visitas'] = 1;
} else {
    $_SESSION['visitas']++;
}
?>
<html>
<p>Hola, tienes en total <?= $_SESSION['visitas'] ?> visitas.</p>

<a href="visitas.php?reset=1">Reiniciar contador</a>

</html>