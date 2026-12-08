<?php
session_start();
require_once "conexion.php";

$origen = isset($_POST["origen"]) && $_POST["origen"] !== "" ? $_POST["origen"] : "index.php";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $login = trim($_POST["username"] ?? "");
    $password = $_POST["password"] ?? "";

    if ($login !== "" && $password !== "") {
        try {
            $conexion = conectarBD();
            $sql = "SELECT id, login, nombre, password, tipo FROM usuarios WHERE login = ? LIMIT 1";
            $stmt = $conexion->prepare($sql);
            $stmt->bind_param("s", $login);
            $stmt->execute();
            $resultado = $stmt->get_result();
            $usuario = $resultado->fetch_assoc();
            $resultado->free();
            $stmt->close();
            $conexion->close();

            if ($usuario && password_verify($password, $usuario["password"])) {
                $_SESSION["id"] = (int) $usuario["id"];
                $_SESSION["login"] = $usuario["login"];
                $_SESSION["nombre"] = $usuario["nombre"];
                $_SESSION["tipo"] = $usuario["tipo"];

                header("Location: " . $origen);
                exit;
            }
        } catch (mysqli_sql_exception $e) {
            error_log($e->getMessage());
        }
    }
}

$separador = (strpos($origen, "?") !== false) ? "&" : "?";
header("Location: " . $origen . $separador . "error_login=1");
exit;
?>