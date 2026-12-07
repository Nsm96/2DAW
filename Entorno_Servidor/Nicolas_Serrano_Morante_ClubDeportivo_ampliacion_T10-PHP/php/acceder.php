<?php
require_once "./conexion.php";
require_once "./funciones.php";

if (isset($_GET["salir"])) {
    $_SESSION = [];
    if (ini_get("session.use_cookies")) {
        $params = session_get_cookie_params();
        setcookie(
            session_name(),
            "",
            time() - 42000,
            $params["path"],
            $params["domain"],
            $params["secure"],
            $params["httponly"]
        );
    }
    session_destroy();
    header("Location: ../index.php");
    exit;
}

if (estaAutenticado()) {
    header("Location: ../index.php");
    exit;
}

$mensajeError = "";
$usuarioEscrito = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $usuario = isset($_POST["usuario"]) ? trim($_POST["usuario"]) : "";
    $clave = isset($_POST["password"]) ? $_POST["password"] : "";
    $usuarioEscrito = $usuario;

    if ($usuario === "" || $clave === "") {
        $mensajeError = "Debes indicar tu nombre de usuario y contraseña.";
    } else {
        $conexion = conectarBD();
        try {
            $sql = "SELECT Id, Nombre, usuario, password FROM socio WHERE usuario = ?";
            $stmt = $conexion->prepare($sql);
            $stmt->bind_param("s", $usuario);
            $stmt->execute();
            $resultado = $stmt->get_result();
            $fila = $resultado->fetch_assoc();
            $resultado->free();
            $stmt->close();

            if ($fila && password_verify($clave, $fila["password"])) {
                session_regenerate_id(true);
                $_SESSION["id"] = (int) $fila["Id"];
                $_SESSION["nombre"] = $fila["Nombre"];
                $_SESSION["usuario"] = $fila["usuario"];

                $conexion->close();
                header("Location: ../index.php");
                exit;
            } else {
                $mensajeError = "Usuario o contraseña incorrectos.";
            }
        } catch (mysqli_sql_exception $e) {
            error_log($e->getMessage());
            $mensajeError = "Error al comprobar las credenciales.";
        }
        $conexion->close();
    }
}

imprimirCabecera("../", "Acceder - Club Deportivo");
?>

<?php if ($mensajeError !== ""): ?>
    <div class="bloque-inicio" style="border-left: 5px solid #c62828;">
        <strong><?php echo htmlspecialchars($mensajeError, ENT_QUOTES, 'UTF-8'); ?></strong>
    </div>
<?php endif; ?>

<section class="bloque-inicio" style="max-width: 500px; margin: 0 auto;">
    <h2>Iniciar Sesión</h2>
    <p style="margin-bottom: 1rem;">Introduce tus credenciales de socio o administrador para acceder a tu zona privada.</p>

    <form action="acceder.php" method="post">
        <label for="usuario">Nombre de usuario:</label>
        <input type="text" id="usuario" name="usuario" required value="<?php echo htmlspecialchars($usuarioEscrito, ENT_QUOTES, 'UTF-8'); ?>">

        <label for="password">Contraseña:</label>
        <input type="password" id="password" name="password" required>

        <button type="submit">Entrar</button>
    </form>
</section>

<?php
imprimirPie();
?>