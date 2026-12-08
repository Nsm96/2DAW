<?php
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

function conectarBD(): mysqli {
    $host = "localhost";
    $usuario = "root";
    $password = "Admin2025";
    $baseDatos = "sesiones_usuarios";

    $conexion = new mysqli($host, $usuario, $password, $baseDatos);
    $conexion->set_charset("utf8mb4");
    return $conexion;
}
?>