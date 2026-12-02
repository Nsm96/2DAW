<?php
session_start();

$_POST['usuario'];
$_POST['clave'];

if ($_POST['usuario'] === 'elfo' && $_POST['clave'] === 'navidad2026') {
    session_regenerate_id(true);
    $_SESSION['usuario_id'] = '25';
    $_SESSION['rol'] = 'elfo';

    header('Location: taller.php');
    exit;
} else {

    header('Location: ../login.php?error=1');
}
