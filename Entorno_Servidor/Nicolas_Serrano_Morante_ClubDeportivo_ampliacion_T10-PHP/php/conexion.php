<?php
function conectarBD() {
    mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

    $host = "localhost";
    $usuario = "root";
    $password = "Admin2025";
    $baseDatos = "club_deportivo_t10";

    try {
        $conexion = new mysqli($host, $usuario, $password, $baseDatos);
        $conexion->set_charset("utf8mb4");
        return $conexion;
    } catch (mysqli_sql_exception $e) {
        error_log($e->getMessage());
        die("Error de conexión con la base de datos.");
    }
}
?>