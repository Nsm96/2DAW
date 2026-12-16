<?php

declare(strict_types=1);

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

function conectar(): mysqli
{
    $host = 'localhost';
    $usuario = 'root';
    $password = '';
    $baseDatos = 'academia';

    $conexion = new mysqli($host, $usuario, $password, $baseDatos);
    $conexion->set_charset('utf8mb4');

    return $conexion;
}
