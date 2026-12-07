<?php
require_once "./conexion.php";
require_once "./funciones.php";

$conexion = conectarBD();
$mensaje = "";
$tipoMensaje = "";

if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["accion"]) && $_POST["accion"] === "insertar") {
    $nombre = trim($_POST["nombre"]);
    $edad = (int) $_POST["edad"];
    $usuario = trim($_POST["usuario"]);
    $password = trim($_POST["password"]);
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
            $sqlInsert = "INSERT INTO socio (Nombre, Edad, usuario, password, `Teléfono`, Foto) VALUES (?, ?, ?, ?, ?, ?)";
            $stmt = $conexion->prepare($sqlInsert);
            $stmt->bind_param("sissss", $nombre, $edad, $usuario, $password, $telefono, $rutaFotoBD);
            $stmt->execute();
            $stmt->close();

            $mensaje = "Socio registrado correctamente.";
            $tipoMensaje = "exito";
        } catch (mysqli_sql_exception $e) {
            if ($e->getCode() === 1062) {
                $mensaje = "Ese nombre de usuario ya existe. Elige otro.";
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
    $nombre = trim($_POST["nombre"]);
    $edad = (int) $_POST["edad"];
    $usuario = trim($_POST["usuario"]);
    $password = trim($_POST["password"]);
    $telefono = trim($_POST["telefono"]);
    $rutaFotoBD = $_POST["foto_actual"];

    if (isset($_FILES["foto"]) && $_FILES["foto"]["error"] === UPLOAD_ERR_OK) {
        $nombreOriginal = basename($_FILES["foto"]["name"]);
        $nombreArchivo = time() . "_" . preg_replace("/[^a-zA-Z0-9._-]/", "", $nombreOriginal);
        $rutaDestinoFisica = "../imagenes/socios/" . $nombreArchivo;
        $rutaFotoBD = "imagenes/socios/" . $nombreArchivo;

        move_uploaded_file($_FILES["foto"]["tmp_name"], $rutaDestinoFisica);
    }

    try {
        $sqlUpdate = "UPDATE socio 
                      SET Nombre = ?, Edad = ?, usuario = ?, password = ?, `Teléfono` = ?, Foto = ? 
                      WHERE Id = ?";
        $stmt = $conexion->prepare($sqlUpdate);
        $stmt->bind_param("sissssi", $nombre, $edad, $usuario, $password, $telefono, $rutaFotoBD, $id);
        $stmt->execute();
        $stmt->close();

        $mensaje = "Datos del socio actualizados correctamente.";
        $tipoMensaje = "exito";
    } catch (mysqli_sql_exception $e) {
        if ($e->getCode() === 1062) {
            $mensaje = "Ese nombre de usuario ya pertenece a otro socio.";
        } else {
            error_log($e->getMessage());
            $mensaje = "Error al actualizar el socio.";
        }
        $tipoMensaje = "error";
    }
}

$socioEditar = null;
if (isset($_GET["editar"])) {
    try {
        $idEditar = (int) $_GET["editar"];
        $stmtEditar = $conexion->prepare("SELECT Id, Nombre, Edad, usuario, password, `Teléfono`, Foto FROM socio WHERE Id = ?");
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

$busqueda = isset($_GET["buscar"]) ? trim($_GET["buscar"]) : "";
$socios = [];

try {
    if ($busqueda !== "") {
        $paramBusqueda = "%" . $busqueda . "%";
        $sqlListado = "SELECT Id, Nombre, Edad, usuario, password, `Teléfono`, Foto 
                       FROM socio 
                       WHERE Nombre LIKE ? OR `Teléfono` LIKE ? 
                       ORDER BY Id DESC";
        $stmtListado = $conexion->prepare($sqlListado);
        $stmtListado->bind_param("ss", $paramBusqueda, $paramBusqueda);
    } else {
        $sqlListado = "SELECT Id, Nombre, Edad, usuario, password, `Teléfono`, Foto 
                       FROM socio 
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

        <label for="nombre">Nombre completo:</label>
        <input type="text" id="nombre" name="nombre" required value="<?php echo $socioEditar ? htmlspecialchars($socioEditar['Nombre'], ENT_QUOTES, 'UTF-8') : ''; ?>">

        <label for="edad">Edad:</label>
        <input type="number" id="edad" name="edad" min="1" max="120" required value="<?php echo $socioEditar ? (int)$socioEditar['Edad'] : ''; ?>">

        <label for="usuario">Usuario:</label>
        <input type="text" id="usuario" name="usuario" required value="<?php echo $socioEditar ? htmlspecialchars($socioEditar['usuario'], ENT_QUOTES, 'UTF-8') : ''; ?>">

        <label for="password">Contraseña:</label>
        <input type="text" id="password" name="password" required value="<?php echo $socioEditar ? htmlspecialchars($socioEditar['password'], ENT_QUOTES, 'UTF-8') : ''; ?>">

        <label for="telefono">Teléfono:</label>
        <input type="text" id="telefono" name="telefono" required value="<?php echo $socioEditar ? htmlspecialchars($socioEditar['Teléfono'], ENT_QUOTES, 'UTF-8') : ''; ?>">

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
        <label for="buscar">Buscar por nombre o teléfono:</label>
        <input type="text" id="buscar" name="buscar" placeholder="Ej: Ana García o 600123456" value="<?php echo htmlspecialchars($busqueda, ENT_QUOTES, 'UTF-8'); ?>">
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
                    <th>Nombre</th>
                    <th>Edad</th>
                    <th>Usuario</th>
                    <th>Password</th>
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
                        <td><?php echo htmlspecialchars($socio['Nombre'], ENT_QUOTES, 'UTF-8'); ?></td>
                        <td><?php echo (int)$socio['Edad']; ?></td>
                        <td><?php echo htmlspecialchars($socio['usuario'], ENT_QUOTES, 'UTF-8'); ?></td>
                        <td><?php echo htmlspecialchars($socio['password'], ENT_QUOTES, 'UTF-8'); ?></td>
                        <td><?php echo htmlspecialchars($socio['Teléfono'], ENT_QUOTES, 'UTF-8'); ?></td>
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