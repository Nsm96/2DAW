<?php
/*
Crea guardar_regalo.php para recibir un regalo por POST y añadirlo al array $_SESSION["regalos"].
Después redirige a lista_regalos.php, que mostrará todos los regalos guardados o el mensaje "Lista
vacía".
*/

session_start();

$_POST['regalo'] = $_SESSION['regalos'];

header('Location: lista_regalos.php');
exit;
