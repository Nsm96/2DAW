<?php
require_once "./conexion.php";
require_once "./funciones.php";

exigirSocio("../");

$conexion = conectarBD();
$idSocio = (int) $_SESSION["id"];
$mensaje = "";
$tipoMensaje = "";

if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["accion"]) && $_POST["accion"] === "actualizar_datos") {
    $telefono = trim($_POST["telefono"]);
    $passwordNueva = trim($_POST["password"]);
    $rutaFotoBD = $_POST["foto_actual"];

    if (isset($_FILES["foto"]) && $_FILES["foto"]["error"] === UPLOAD_ERR_OK) {
        $nombreOriginal = basename($_FILES["foto"]["name"]);
        $nombreArchivo = time() . "_" . preg_replace("/[^a-zA-Z0-9._-]/", "", $nombreOriginal);
        $rutaDestinoFisica = "../imagenes/socios/" . $nombreArchivo;
        $rutaFotoBD = "imagenes/socios/" . $nombreArchivo;

        if (!move_uploaded_file($_FILES["foto"]["tmp_name"], $rutaDestinoFisica)) {
            $mensaje = "Error al subir la nueva fotografía.";
            $tipoMensaje = "error";
        }
    }

    if ($tipoMensaje !== "error") {
        try {
            if ($passwordNueva !== "") {
                $passwordHash = password_hash($passwordNueva, PASSWORD_DEFAULT);
                $sqlUpdate = "UPDATE socio SET `Teléfono` = ?, Foto = ?, password = ? WHERE Id = ?";
                $stmt = $conexion->prepare($sqlUpdate);
                $stmt->bind_param("sssi", $telefono, $rutaFotoBD, $passwordHash, $idSocio);
            } else {
                $sqlUpdate = "UPDATE socio SET `Teléfono` = ?, Foto = ? WHERE Id = ?";
                $stmt = $conexion->prepare($sqlUpdate);
                $stmt->bind_param("ssi", $telefono, $rutaFotoBD, $idSocio);
            }

            $stmt->execute();
            $stmt->close();

            $mensaje = "Tus datos personales se han actualizado correctamente.";
            $tipoMensaje = "exito";
        } catch (mysqli_sql_exception $e) {
            error_log($e->getMessage());
            $mensaje = "Error al actualizar tus datos personales.";
            $tipoMensaje = "error";
        }
    }
}

$datosSocio = null;
try {
    $sqlSocio = "SELECT Id, dni, Nombre, Edad, usuario, `Teléfono`, Foto FROM socio WHERE Id = ?";
    $stmtSocio = $conexion->prepare($sqlSocio);
    $stmtSocio->bind_param("i", $idSocio);
    $stmtSocio->execute();
    $resSocio = $stmtSocio->get_result();
    $datosSocio = $resSocio->fetch_assoc();
    $resSocio->free();
    $stmtSocio->close();
} catch (mysqli_sql_exception $e) {
    error_log($e->getMessage());
    $mensaje = "Error al cargar tus datos personales.";
    $tipoMensaje = "error";
}

imprimirCabecera("../", "Mis Datos Personales - Club Deportivo");
?>

<?php if ($mensaje !== ""): ?>
    <div class="bloque-inicio" style="border-left: 5px solid <?php echo ($tipoMensaje === 'exito') ? '#2e7d32' : '#c62828'; ?>;">
        <strong><?php echo htmlspecialchars($mensaje, ENT_QUOTES, 'UTF-8'); ?></strong>
    </div>
<?php endif; ?>

<?php if ($datosSocio): ?>
    <section class="bloque-inicio">
        <h2>Mi Ficha de Socio</h2>
        <div style="display: flex; gap: 1.5rem; align-items: center; flex-wrap: wrap;">
            <div>
                <img src="../<?php echo htmlspecialchars($datosSocio['Foto'] ?? '', ENT_QUOTES, 'UTF-8'); ?>" alt="Foto de perfil" style="width: 120px; height: 120px; object-fit: cover; border-radius: 50%; border: 2px solid #1e3a5f;">
            </div>
            <div>
                <p><strong>Número de Socio:</strong> <?php echo (int) $datosSocio['Id']; ?></p>
                <p><strong>DNI:</strong> <?php echo htmlspecialchars($datosSocio['dni'] ?? 'No indicado', ENT_QUOTES, 'UTF-8'); ?></p>
                <p><strong>Nombre completo:</strong> <?php echo htmlspecialchars($datosSocio['Nombre'], ENT_QUOTES, 'UTF-8'); ?></p>
                <p><strong>Edad:</strong> <?php echo (int) $datosSocio['Edad']; ?> años</p>
                <p><strong>Nombre de usuario:</strong> <?php echo htmlspecialchars($datosSocio['usuario'], ENT_QUOTES, 'UTF-8'); ?></p>
                <p><strong>Teléfono actual:</strong> <?php echo htmlspecialchars($datosSocio['Teléfono'] ?? 'No indicado', ENT_QUOTES, 'UTF-8'); ?></p>
            </div>
        </div>
    </section>

    <section class="bloque-inicio">
        <h2>Modificar Mis Datos</h2>
        <p style="margin-bottom: 1rem; color: #555;">Por seguridad, el DNI, tu nombre y tu usuario no pueden modificarse. Puedes actualizar tu teléfono, fotografía o contraseña.</p>

        <form action="mis_datos.php" method="post" enctype="multipart/form-data">
            <input type="hidden" name="accion" value="actualizar_datos">
            <input type="hidden" name="foto_actual" value="<?php echo htmlspecialchars($datosSocio['Foto'] ?? '', ENT_QUOTES, 'UTF-8'); ?>">

            <label for="dni_fijo">DNI (no editable):</label>
            <input type="text" id="dni_fijo" value="<?php echo htmlspecialchars($datosSocio['dni'] ?? '', ENT_QUOTES, 'UTF-8'); ?>" disabled>

            <label for="nombre_fijo">Nombre completo (no editable):</label>
            <input type="text" id="nombre_fijo" value="<?php echo htmlspecialchars($datosSocio['Nombre'], ENT_QUOTES, 'UTF-8'); ?>" disabled>

            <label for="usuario_fijo">Usuario (no editable):</label>
            <input type="text" id="usuario_fijo" value="<?php echo htmlspecialchars($datosSocio['usuario'], ENT_QUOTES, 'UTF-8'); ?>" disabled>

            <label for="telefono">Teléfono:</label>
            <input type="text" id="telefono" name="telefono" required value="<?php echo htmlspecialchars($datosSocio['Teléfono'] ?? '', ENT_QUOTES, 'UTF-8'); ?>">

            <label for="password">Nueva contraseña (dejar en blanco para mantener la actual):</label>
            <input type="password" id="password" name="password" placeholder="Escribe solo si deseas cambiar tu contraseña">

            <label for="foto">Nueva foto de perfil (dejar vacío para mantener la actual):</label>
            <input type="file" id="foto" name="foto" accept="image/*">

            <button type="submit">Guardar Cambios</button>
        </form>
    </section>
<?php endif; ?>

<?php
$conexion->close();
imprimirPie();
?>