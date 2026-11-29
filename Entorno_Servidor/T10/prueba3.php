<?php
// procesar_login.php
session_start();

$usuarioValido = 'admin';
$passwordValida = '1234';
$rol = 'admin';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $usuario = $_POST['user'] ?? '';
    $password = $_POST['pass'] ?? '';

    if ($usuario === $usuarioValido && $password === $passwordValida){
        session_regenerate_id(true);
        $_SESSION['usuario'] = $usuarioValido;
        $_SESSION['rol'] = $rol;
        $_SESSION['ultimo_acceso'] = time();
        header('Location: perfil.php');
        exit;
    } else{
        $error = "Credenciales incorrectas";
    }
}

?>