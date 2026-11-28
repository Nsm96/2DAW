<?php

function conectarBD()
{
    $host = "localhost";
    $usuario = "root";
    $password = "";
    $baseDatos = "club_deportivo";

    $conexion = new mysqli($host, $usuario, $password, $baseDatos);

    if ($conexion->connect_error) {
        die("Error de conexión con la base de datos: " . $conexion->connect_error);
    }


    $conexion->set_charset("utf8mb4");

    return $conexion;
}
