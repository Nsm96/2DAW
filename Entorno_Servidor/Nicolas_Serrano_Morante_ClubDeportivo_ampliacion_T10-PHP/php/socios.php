<?php
require_once "./conexion.php";
require_once "./funciones.php";

exigirAdministrador("../");

$conexion = conectarBD();
$mensaje = "";
$tipoMensaje = "";

if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["accion"]) && $_POST["accion"] === "insertar") {
    $dni = trim($_POST["dni"]);
    $nombre = trim($_POST["nombre"]);
    $edad = (int) $_POST["edad"];
    $usuario = trim($_POST["usuario"]);
    $passwordPlana = $_POST["password"];
    $telefono = trim($_POST["telefono"]);

    $rutaFotoBD = "";
    if (isset($_FILES["foto"]) && $_FILES["foto"]["error"] === UPLOAD_ERR_OK) {
        $nombreOriginal = basename($_FILES["foto"]["name"]);
        $nombreArchivo = time() . "_" . preg_replace("/[^a-zA-Z0-9._-]/", "", $nombreOriginal);
        $rutaDestinoFisica = "../imagenes/socios/" . $nombreArchivo;
        $rutaFotoBD = "imagenes/socios/" . $nombreArchivo;

        if (!move_uploaded_file($_FILES["foto"]["tmp_name"], $rutaDestinoFisica)) {
            $mensaje = "Error al guardar la imagen en el servidor.";
            $tipoMensaje = "error";
        }
    }

    if ($tipoMensaje !== "error" && $rutaFotoBD !== "") {
        try {
            $passwordHash = password_hash($passwordPlana, PASSWORD_DEFAULT);
            $sqlInsert = "INSERT INTO socio (dni, Nombre, Edad, usuario, password, `Teléfono`, Foto) VALUES (?, ?, ?, ?, ?, ?, ?)";
            $stmt = $conexion->prepare($sqlInsert);
            $stmt->bind_param("ssissss", $dni, $nombre, $edad, $usuario, $passwordHash, $telefono, $rutaFotoBD);
            $stmt->execute();
            $stmt->close();

            $mensaje = "Socio registrado correctamente.";
            $tipoMensaje = "exito";
        } catch (mysqli_sql_exception $e) {
            if ($e->getCode() === 1062) {
                $mensaje = "El DNI o el nombre de usuario ya existen.";
            } else {
                error_log($e->getMessage());
                $mensaje = "Error al insertar el socio.";
            }
            $tipoMensaje = "error";
        }
    }
}

if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["accion"]) && $_POST["accion"] === "modificar") {
    $id = (int) $_POST["id"];
    $dni = trim($_POST["dni"]);
    $nombre = trim($_POST["nombre"]);
    $edad = (int) $_POST["edad"];
    $usuario = trim($_POST["usuario"]);
    $passwordNueva = trim($_POST["password"]);
    $telefono = trim($_POST["telefono"]);
    $rutaFotoBD = $_POST["foto_actual"];

    if ($id > 0) {
        if (isset($_FILES["foto"]) && $_FILES["foto"]["error"] === UPLOAD_ERR_OK) {
            $nombreOriginal = basename($_FILES["foto"]["name"]);
            $nombreArchivo = time() . "_" . preg_replace("/[^a-zA-Z0-9._-]/", "", $nombreOriginal);
            $rutaDestinoFisica = "../imagenes/socios/" . $nombreArchivo;
            $rutaFotoBD = "imagenes/socios/" . $nombreArchivo;

            move_uploaded_file($_FILES["foto"]["tmp_name"], $rutaDestinoFisica);
        }

        try {
            if ($passwordNueva !== "") {
                $passwordHash = password_hash($passwordNueva, PASSWORD_DEFAULT);
                $sqlUpdate = "UPDATE socio 
                              SET dni = ?, Nombre = ?, Edad = ?, usuario = ?, password = ?, `Teléfono` = ?, Foto = ? 
                              WHERE Id = ? AND Id > 0";
                $stmt = $conexion->prepare($sqlUpdate);
                $stmt->bind_param("ssissssi", $dni, $nombre, $edad, $usuario, $passwordHash, $telefono, $rutaFotoBD, $id);
            } else {
                $sqlUpdate = "UPDATE socio 
                              SET dni = ?, Nombre = ?, Edad = ?, usuario = ?, `Teléfono` = ?, Foto = ? 
                              WHERE Id = ? AND Id > 0";
                $stmt = $conexion->prepare($sqlUpdate);
                $stmt->bind_param("ssisssi", $dni, $nombre, $edad, $usuario, $telefono, $rutaFotoBD, $id);
            }
            $stmt->execute();
            $stmt->close();

            $mensaje = "Datos del socio actualizados correctamente.";
            $tipoMensaje = "exito";
        } catch (mysqli_sql_exception $e) {
            if ($e->getCode() === 1062) {
                $mensaje = "El DNI o el nombre de usuario ya pertenecen a otro socio.";
            } else {
                error_log($e->getMessage());
                $mensaje = "Error al actualizar el socio.";
            }
            $tipoMensaje = "error";
        }
    }
}

$socioEditar = null;
if (isset($_GET["editar"])) {
    $idEditar = (int) $_GET["editar"];
    if ($idEditar > 0) {
        try {
            $stmtEditar = $conexion->prepare("SELECT Id, dni, Nombre, Edad, usuario, `Teléfono`, Foto FROM socio WHERE Id = ? AND Id > 0");
            $stmtEditar->bind_param("i", $idEditar);
            $stmtEditar->execute();
            $resEditar = $stmtEditar->get_result();
            $socioEditar = $resEditar->fetch_assoc();
            $resEditar->free();
            $stmtEditar->close();
        } catch (mysqli_sql_exception $e) {
            error_log($e->getMessage());
        }
    }
}

$busqueda = isset($_GET["buscar"]) ? trim($_GET["buscar"]) : "";
$socios = [];

try {
    if ($busqueda !== "") {
        $paramBusqueda = "%" . $busqueda . "%";
        $sqlListado = "SELECT Id, dni, Nombre, Edad, usuario, `Teléfono`, Foto 
                       FROM socio 
                       WHERE Id > 0 AND (Nombre LIKE ? OR `Teléfono` LIKE ? OR dni LIKE ?) 
                       ORDER BY Id DESC";
        $stmtListado = $conexion->prepare($sqlListado);
        $stmtListado->bind_param("sss", $paramBusqueda, $paramBusqueda, $paramBusqueda);
    } else {
        $sqlListado = "SELECT Id, dni, Nombre, Edad, usuario, `Teléfono`, Foto 
                       FROM socio 
                       WHERE Id > 0 
                       ORDER BY Id DESC";
        $stmtListado = $conexion->prepare($sqlListado);
    }

    $stmtListado->execute();
    $resultadoSocios = $stmtListado->get_result();
    while ($fila = $resultadoSocios->fetch_assoc()) {
        $socios[] = $fila;
    }
    $resultadoSocios->free();
    $stmtListado->close();
} catch (mysqli_sql_exception $e) {
    error_log($e->getMessage());
    $mensaje = "Error al cargar el listado de socios.";
    $tipoMensaje = "error";
}

imprimirCabecera("../", "Gestión de Socios - Club Deportivo");
?>

<?php if ($mensaje !== ""): ?>
    <div class="bloque-inicio" style="border-left: 5px solid <?php echo ($tipoMensaje === 'exito') ? '#2e7d32' : '#c62828'; ?>;">
        <strong><?php echo htmlspecialchars($mensaje, ENT_QUOTES, 'UTF-8'); ?></strong>
    </div>
<?php endif; ?>

<section class="bloque-inicio">
    <h2><?php echo $socioEditar ? "Modificar Socio (ID: " . (int)$socioEditar['Id'] . ")" : "Registrar Nuevo Socio"; ?></h2>

    <form action="socios.php" method="post" enctype="multipart/form-data">
        <input type="hidden" name="accion" value="<?php echo $socioEditar ? 'modificar' : 'insertar'; ?>">
        <?php if ($socioEditar): ?>
            <input type="hidden" name="id" value="<?php echo (int)$socioEditar['Id']; ?>">
            <input type="hidden" name="foto_actual" value="<?php echo htmlspecialchars($socioEditar['Foto'], ENT_QUOTES, 'UTF-8'); ?>">
        <?php endif; ?>

        <label for="dni">DNI:</label>
        <input type="text" id="dni" name="dni" required value="<?php echo $socioEditar ? htmlspecialchars($socioEditar['dni'] ?? '', ENT_QUOTES, 'UTF-8') : ''; ?>">

        <label for="nombre">Nombre completo:</label>
        <input type="text" id="nombre" name="nombre" required value="<?php echo $socioEditar ? htmlspecialchars($socioEditar['Nombre'], ENT_QUOTES, 'UTF-8') : ''; ?>">

        <label for="edad">Edad:</label>
        <input type="number" id="edad" name="edad" min="1" max="120" required value="<?php echo $socioEditar ? (int)$socioEditar['Edad'] : ''; ?>">

        <label for="usuario">Usuario:</label>
        <input type="text" id="usuario" name="usuario" required value="<?php echo $socioEditar ? htmlspecialchars($socioEditar['usuario'], ENT_QUOTES, 'UTF-8') : ''; ?>">

        <label for="password">Contraseña <?php echo $socioEditar ? "(dejar en blanco para mantener la actual)" : ""; ?>:</label>
        <input type="password" id="password" name="password" <?php echo $socioEditar ? '' : 'required'; ?>>

        <label for="telefono">Teléfono:</label>
        <input type="text" id="telefono" name="telefono" required value="<?php echo $socioEditar ? htmlspecialchars($socioEditar['Teléfono'] ?? '', ENT_QUOTES, 'UTF-8') : ''; ?>">

        <label for="foto">Foto del socio <?php echo $socioEditar ? "(dejar vacío para mantener la actual)" : ""; ?>:</label>
        <input type="file" id="foto" name="foto" accept="image/*" <?php echo $socioEditar ? '' : 'required'; ?>>

        <button type="submit"><?php echo $socioEditar ? "Guardar Cambios" : "Añadir Socio"; ?></button>
        <?php if ($socioEditar): ?>
            <a href="socios.php" class="btn" style="background-color: #6c757d;">Cancelar edición</a>
        <?php endif; ?>
    </form>
</section>

<section class="bloque-inicio">
    <h2>Buscar Socio</h2>
    <form action="socios.php" method="get">
        <label for="buscar">Buscar por nombre, DNI o teléfono:</label>
        <input type="text" id="buscar" name="buscar" placeholder="Ej: Laura, 11111111A o 611222333" value="<?php echo htmlspecialchars($busqueda, ENT_QUOTES, 'UTF-8'); ?>">
        <button type="submit">Buscar</button>
        <?php if ($busqueda !== ""): ?>
            <a href="socios.php" class="btn" style="background-color: #6c757d;">Ver todos</a>
        <?php endif; ?>
    </form>
</section>

<section class="bloque-inicio">
    <h2>Listado de Socios (<?php echo count($socios); ?>)</h2>

    <?php if (count($socios) > 0): ?>
        <table>
            <thead>
                <tr>
                    <th>Foto</th>
                    <th>ID</th>
                    <th>DNI</th>
                    <th>Nombre</th>
                    <th>Edad</th>
                    <th>Usuario</th>
                    <th>Teléfono</th>
                    <th>Acciones</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($socios as $socio): ?>
                    <tr>
                        <td>
                            <img src="../<?php echo htmlspecialchars($socio['Foto'], ENT_QUOTES, 'UTF-8'); ?>" alt="Foto socio" class="miniatura-socio">
                        </td>
                        <td><?php echo (int)$socio['Id']; ?></td>
                        <td><?php echo htmlspecialchars($socio['dni'] ?? '', ENT_QUOTES, 'UTF-8'); ?></td>
                        <td><?php echo htmlspecialchars($socio['Nombre'], ENT_QUOTES, 'UTF-8'); ?></td>
                        <td><?php echo (int)$socio['Edad']; ?></td>
                        <td><?php echo htmlspecialchars($socio['usuario'], ENT_QUOTES, 'UTF-8'); ?></td>
                        <td><?php echo htmlspecialchars($socio['Teléfono'] ?? '', ENT_QUOTES, 'UTF-8'); ?></td>
                        <td>
                            <a href="socios.php?editar=<?php echo (int)$socio['Id']; ?>" class="btn">Modificar</a>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    <?php else: ?>
        <p>No se encontraron socios con los criterios indicados.</p>
    <?php endif; ?>
</section>

<?php
$conexion->close();
imprimirPie();
?>