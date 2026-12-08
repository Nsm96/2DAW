<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once "conexion.php";

$conexion = conectarBD();
$mensaje = "";
$tipoMensaje = "";

// Registrar nuevo usuario: solo para usuarios no iniciados
if (!isset($_SESSION["id"]) && $_SERVER["REQUEST_METHOD"] === "POST" && ($_POST["accion"] ?? "") === "registrar") {
    $login = trim($_POST["login"] ?? "");
    $nombre = trim($_POST["nombre"] ?? "");
    $passwordPlana = $_POST["password"] ?? "";
    $tipo = $_POST["tipo"] ?? "normal";

    if ($tipo !== "normal" && $tipo !== "socio") {
        $tipo = "normal";
    }

    if ($login !== "" && $nombre !== "" && $passwordPlana !== "") {
        try {
            $passwordHash = password_hash($passwordPlana, PASSWORD_DEFAULT);
            $sqlInsert = "INSERT INTO usuarios (login, nombre, password, tipo) VALUES (?, ?, ?, ?)";
            $stmt = $conexion->prepare($sqlInsert);
            $stmt->bind_param("ssss", $login, $nombre, $passwordHash, $tipo);
            $stmt->execute();
            $stmt->close();

            $mensaje = "Usuario registrado correctamente. Ya puedes iniciar sesión desde el formulario superior.";
            $tipoMensaje = "exito";
        } catch (mysqli_sql_exception $e) {
            if ($e->getCode() === 1062) {
                $mensaje = "Ese login de usuario ya está en uso. Elige otro.";
            } else {
                error_log($e->getMessage());
                $mensaje = "Error al registrar el usuario.";
            }
            $tipoMensaje = "error";
        }
    } else {
        $mensaje = "Todos los campos son obligatorios.";
        $tipoMensaje = "error";
    }
}

// Para usuarios normales y socios: moedificar los datos propios
if (isset($_SESSION["id"]) && ($_SESSION["tipo"] === "normal" || $_SESSION["tipo"] === "socio") && $_SERVER["REQUEST_METHOD"] === "POST" && ($_POST["accion"] ?? "") === "modificar") {
    $idUsuario = (int) $_SESSION["id"];
    $login = trim($_POST["login"] ?? "");
    $nombre = trim($_POST["nombre"] ?? "");
    $passwordNueva = $_POST["password"] ?? "";

    if ($login !== "" && $nombre !== "") {
        try {
            if ($passwordNueva !== "") {
                $passwordHash = password_hash($passwordNueva, PASSWORD_DEFAULT);
                $sqlUpdate = "UPDATE usuarios SET login = ?, nombre = ?, password = ? WHERE id = ?";
                $stmt = $conexion->prepare($sqlUpdate);
                $stmt->bind_param("sssi", $login, $nombre, $passwordHash, $idUsuario);
            } else {
                $sqlUpdate = "UPDATE usuarios SET login = ?, nombre = ? WHERE id = ?";
                $stmt = $conexion->prepare($sqlUpdate);
                $stmt->bind_param("ssi", $login, $nombre, $idUsuario);
            }

            $stmt->execute();
            $stmt->close();

            $_SESSION["login"] = $login;
            $_SESSION["nombre"] = $nombre;

            $mensaje = "Tus datos se han actualizado correctamente.";
            $tipoMensaje = "exito";
        } catch (mysqli_sql_exception $e) {
            if ($e->getCode() === 1062) {
                $mensaje = "Ese login de usuario ya pertenece a otra cuenta.";
            } else {
                error_log($e->getMessage());
                $mensaje = "Error al actualizar tus datos.";
            }
            $tipoMensaje = "error";
        }
    } else {
        $mensaje = "El login y el nombre completo son obligatorios.";
        $tipoMensaje = "error";
    }
}

// Solo para el admin: borrar usuario
if (isset($_SESSION["id"]) && $_SESSION["tipo"] === "admin" && $_SERVER["REQUEST_METHOD"] === "POST" && ($_POST["accion"] ?? "") === "borrar") {
    $idBorrar = (int) ($_POST["id_borrar"] ?? 0);

    if ($idBorrar > 0 && $idBorrar !== (int) $_SESSION["id"]) {
        try {
            $sqlDelete = "DELETE FROM usuarios WHERE id = ? AND tipo <> 'admin'";
            $stmt = $conexion->prepare($sqlDelete);
            $stmt->bind_param("i", $idBorrar);
            $stmt->execute();
            $stmt->close();

            $mensaje = "Usuario eliminado correctamente.";
            $tipoMensaje = "exito";
        } catch (mysqli_sql_exception $e) {
            error_log($e->getMessage());
            $mensaje = "Error al eliminar el usuario.";
            $tipoMensaje = "error";
        }
    }
}

// Cargar los datos del perfil que este activo
$datosUsuarioActual = null;
$listaUsuarios = [];

if (isset($_SESSION["id"])) {
    if ($_SESSION["tipo"] === "admin") {
        $res = $conexion->query("SELECT id, login, nombre, tipo FROM usuarios ORDER BY id ASC");
        while ($fila = $res->fetch_assoc()) {
            $listaUsuarios[] = $fila;
        }
        $res->free();
    } else {
        $idActual = (int) $_SESSION["id"];
        $stmt = $conexion->prepare("SELECT id, login, nombre, tipo FROM usuarios WHERE id = ?");
        $stmt->bind_param("i", $idActual);
        $stmt->execute();
        $res = $stmt->get_result();
        $datosUsuarioActual = $res->fetch_assoc();
        $res->free();
        $stmt->close();
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Usuarios</title>
    <link rel="stylesheet" href="estilos.css">
    <style>
        .alerta { padding: 0.8rem; margin-bottom: 1rem; border-radius: 4px; font-weight: bold; }
        .alerta-exito { background-color: #e8f5e9; color: #2e7d32; border: 1px solid #a5d6a7; }
        .alerta-error { background-color: #ffebee; color: #c62828; border: 1px solid #ef9a9a; }
        .form-usuarios { max-width: 450px; display: flex; flex-direction: column; gap: 0.6rem; }
        .form-usuarios input, .form-usuarios select { padding: 0.45rem; border: 1px solid #ccc; border-radius: 4px; }
        .form-usuarios button { padding: 0.6rem; background: #4CAF50; color: white; border: none; border-radius: 4px; cursor: pointer; font-weight: bold; }
        .tabla-usuarios { width: 100%; border-collapse: collapse; margin-top: 1rem; background: white; }
        .tabla-usuarios th, .tabla-usuarios td { border: 1px solid #ddd; padding: 0.65rem; text-align: left; }
        .tabla-usuarios th { background: #333; color: white; }
        .btn-borrar { background: #c62828; color: white; border: none; padding: 0.4rem 0.75rem; border-radius: 4px; cursor: pointer; }
    </style>
</head>
<body>
    <?php require_once "header.php"; ?>

    <main>
        <?php if ($mensaje !== ""): ?>
            <div class="alerta <?php echo ($tipoMensaje === 'exito') ? 'alerta-exito' : 'alerta-error'; ?>">
                <?php echo htmlspecialchars($mensaje, ENT_QUOTES, 'UTF-8'); ?>
            </div>
        <?php endif; ?>

        <?php if (!isset($_SESSION["id"])): ?>
            <h2>Registro de Nuevo Usuario</h2>
            <p>Crea tu cuenta para acceder a las secciones privadas de la web.</p>

            <form class="form-usuarios" action="usuarios.php" method="POST">
                <input type="hidden" name="accion" value="registrar">

                <label for="login">Login de usuario:</label>
                <input type="text" id="login" name="login" required>

                <label for="nombre">Nombre completo:</label>
                <input type="text" id="nombre" name="nombre" required>

                <label for="password">Contraseña:</label>
                <input type="password" id="password" name="password" required>

                <label for="tipo">Tipo de usuario:</label>
                <select id="tipo" name="tipo" required>
                    <option value="normal">Normal</option>
                    <option value="socio">Socio</option>
                </select>

                <button type="submit">Registrarse</button>
            </form>

        <?php elseif ($_SESSION["tipo"] === "normal" || $_SESSION["tipo"] === "socio"): ?>
            <h2>Mis Datos de Usuario</h2>
            <p>Puedes modificar tus datos personales. Por seguridad, la contraseña no se muestra y el tipo de usuario no puede cambiarse.</p>

            <?php if ($datosUsuarioActual): ?>
                <form class="form-usuarios" action="usuarios.php" method="POST">
                    <input type="hidden" name="accion" value="modificar">

                    <label for="login">Login de usuario:</label>
                    <input type="text" id="login" name="login" required value="<?php echo htmlspecialchars($datosUsuarioActual['login'], ENT_QUOTES, 'UTF-8'); ?>">

                    <label for="nombre">Nombre completo:</label>
                    <input type="text" id="nombre" name="nombre" required value="<?php echo htmlspecialchars($datosUsuarioActual['nombre'], ENT_QUOTES, 'UTF-8'); ?>">

                    <label for="password">Nueva contraseña (dejar en blanco para mantener la actual):</label>
                    <input type="password" id="password" name="password" placeholder="••••••••">

                    <label for="tipo_fijo">Tipo de usuario:</label>
                    <input type="text" id="tipo_fijo" value="<?php echo htmlspecialchars(ucfirst($datosUsuarioActual['tipo']), ENT_QUOTES, 'UTF-8'); ?>" disabled>

                    <button type="submit">Guardar Cambios</button>
                </form>
            <?php endif; ?>

        <?php elseif ($_SESSION["tipo"] === "admin"): ?>
            <h2>Administración de Usuarios</h2>
            <p>Listado completo de usuarios registrados en el sistema.</p>

            <table class="tabla-usuarios">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Login</th>
                        <th>Nombre completo</th>
                        <th>Tipo</th>
                        <th>Acciones</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($listaUsuarios as $u): ?>
                        <tr>
                            <td><?php echo (int) $u["id"]; ?></td>
                            <td><?php echo htmlspecialchars($u["login"], ENT_QUOTES, 'UTF-8'); ?></td>
                            <td><?php echo htmlspecialchars($u["nombre"], ENT_QUOTES, 'UTF-8'); ?></td>
                            <td><?php echo htmlspecialchars($u["tipo"], ENT_QUOTES, 'UTF-8'); ?></td>
                            <td>
                                <?php if ($u["tipo"] !== "admin"): ?>
                                    <form action="usuarios.php" method="POST" style="margin: 0;">
                                        <input type="hidden" name="accion" value="borrar">
                                        <input type="hidden" name="id_borrar" value="<?php echo (int) $u["id"]; ?>">
                                        <button type="submit" class="btn-borrar" onclick="return confirm('¿Seguro que deseas eliminar este usuario?');">Borrar</button>
                                    </form>
                                <?php else: ?>
                                    <span style="color: #777; font-size: 0.9rem;">Administrador principal</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php endif; ?>
    </main>

    <footer>
        <?php require_once "footer.php"; ?>
    </footer>
</body>
</html>
<?php
$conexion->close();
?>