<?php
require_once "./conexion.php";
require_once "./funciones.php";

$conexion = conectarBD();
$mensaje = "";
$tipoMensaje = "";

if (esAdministrador() && $_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["accion"]) && $_POST["accion"] === "insertar") {
    $descripcion = trim($_POST["descripcion"]);
    $duracion = (int) $_POST["duracion"];
    $precio = (float) $_POST["precio"];

    try {
        $sqlInsert = "INSERT INTO servicio (`Descripción`, `Duración`, Precio) VALUES (?, ?, ?)";
        $stmt = $conexion->prepare($sqlInsert);
        $stmt->bind_param("sid", $descripcion, $duracion, $precio);
        $stmt->execute();
        $stmt->close();

        $mensaje = "Servicio registrado correctamente.";
        $tipoMensaje = "exito";
    } catch (mysqli_sql_exception $e) {
        error_log($e->getMessage());
        $mensaje = "Error al registrar el servicio.";
        $tipoMensaje = "error";
    }
}

if (esAdministrador() && $_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["accion"]) && $_POST["accion"] === "modificar") {
    $id = (int) $_POST["id"];
    $descripcion = trim($_POST["descripcion"]);
    $duracion = (int) $_POST["duracion"];
    $precio = (float) $_POST["precio"];

    try {
        $sqlUpdate = "UPDATE servicio SET `Descripción` = ?, `Duración` = ?, Precio = ? WHERE Id = ?";
        $stmt = $conexion->prepare($sqlUpdate);
        $stmt->bind_param("sidi", $descripcion, $duracion, $precio, $id);
        $stmt->execute();
        $stmt->close();

        $mensaje = "Servicio actualizado correctamente.";
        $tipoMensaje = "exito";
    } catch (mysqli_sql_exception $e) {
        error_log($e->getMessage());
        $mensaje = "Error al actualizar el servicio.";
        $tipoMensaje = "error";
    }
}

$servicioEditar = null;
if (esAdministrador() && isset($_GET["editar"])) {
    try {
        $idEditar = (int) $_GET["editar"];
        $stmtEditar = $conexion->prepare("SELECT Id, `Descripción`, `Duración`, Precio FROM servicio WHERE Id = ?");
        $stmtEditar->bind_param("i", $idEditar);
        $stmtEditar->execute();
        $resEditar = $stmtEditar->get_result();
        $servicioEditar = $resEditar->fetch_assoc();
        $resEditar->free();
        $stmtEditar->close();
    } catch (mysqli_sql_exception $e) {
        error_log($e->getMessage());
    }
}

$busqueda = isset($_GET["buscar"]) ? trim($_GET["buscar"]) : "";
$servicios = [];

try {
    if ($busqueda !== "") {
        $paramBusqueda = "%" . $busqueda . "%";
        $sqlListado = "SELECT Id, `Descripción`, `Duración`, Precio 
                       FROM servicio 
                       WHERE `Descripción` LIKE ? 
                       ORDER BY `Descripción` ASC";
        $stmtListado = $conexion->prepare($sqlListado);
        $stmtListado->bind_param("s", $paramBusqueda);
    } else {
        $sqlListado = "SELECT Id, `Descripción`, `Duración`, Precio 
                       FROM servicio 
                       ORDER BY `Descripción` ASC";
        $stmtListado = $conexion->prepare($sqlListado);
    }

    $stmtListado->execute();
    $resultadoServicios = $stmtListado->get_result();
    while ($fila = $resultadoServicios->fetch_assoc()) {
        $servicios[] = $fila;
    }
    $resultadoServicios->free();
    $stmtListado->close();
} catch (mysqli_sql_exception $e) {
    error_log($e->getMessage());
    $mensaje = "Error al cargar los servicios.";
    $tipoMensaje = "error";
}

imprimirCabecera("../", "Servicios - Club Deportivo");
?>

<?php if ($mensaje !== ""): ?>
    <div class="bloque-inicio" style="border-left: 5px solid <?php echo ($tipoMensaje === 'exito') ? '#2e7d32' : '#c62828'; ?>;">
        <strong><?php echo htmlspecialchars($mensaje, ENT_QUOTES, 'UTF-8'); ?></strong>
    </div>
<?php endif; ?>

<?php if (esAdministrador()): ?>
    <section class="bloque-inicio">
        <h2><?php echo $servicioEditar ? "Modificar Servicio (ID: " . (int)$servicioEditar['Id'] . ")" : "Registrar Nuevo Servicio"; ?></h2>

        <form action="servicios.php" method="post">
            <input type="hidden" name="accion" value="<?php echo $servicioEditar ? 'modificar' : 'insertar'; ?>">
            <?php if ($servicioEditar): ?>
                <input type="hidden" name="id" value="<?php echo (int)$servicioEditar['Id']; ?>">
            <?php endif; ?>

            <label for="descripcion">Nombre / Descripción del servicio:</label>
            <input type="text" id="descripcion" name="descripcion" required value="<?php echo $servicioEditar ? htmlspecialchars($servicioEditar['Descripción'], ENT_QUOTES, 'UTF-8') : ''; ?>">

            <label for="duracion">Duración (en minutos):</label>
            <input type="number" id="duracion" name="duracion" min="1" required value="<?php echo $servicioEditar ? (int)$servicioEditar['Duración'] : ''; ?>">

            <label for="precio">Precio (€):</label>
            <input type="number" id="precio" name="precio" step="0.01" min="0" required value="<?php echo $servicioEditar ? htmlspecialchars($servicioEditar['Precio'], ENT_QUOTES, 'UTF-8') : ''; ?>">

            <button type="submit"><?php echo $servicioEditar ? "Guardar Cambios" : "Añadir Servicio"; ?></button>
            <?php if ($servicioEditar): ?>
                <a href="servicios.php" class="btn" style="background-color: #6c757d;">Cancelar edición</a>
            <?php endif; ?>
        </form>
    </section>
<?php endif; ?>

<section class="bloque-inicio">
    <h2>Buscar Servicio</h2>
    <form action="servicios.php" method="get">
        <label for="buscar">Buscar por nombre del servicio:</label>
        <input type="text" id="buscar" name="buscar" placeholder="Ej: Fisioterapia, Pádel, Entrenamiento..." value="<?php echo htmlspecialchars($busqueda, ENT_QUOTES, 'UTF-8'); ?>">
        <button type="submit">Buscar</button>
        <?php if ($busqueda !== ""): ?>
            <a href="servicios.php" class="btn" style="background-color: #6c757d;">Ver todos</a>
        <?php endif; ?>
    </form>
</section>

<section class="bloque-inicio">
    <h2>Listado de Servicios (<?php echo count($servicios); ?>)</h2>

    <?php if (count($servicios) > 0): ?>
        <table>
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Descripción</th>
                    <th>Duración</th>
                    <th>Precio</th>
                    <?php if (esAdministrador()): ?>
                        <th>Acciones</th>
                    <?php endif; ?>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($servicios as $servicio): ?>
                    <tr>
                        <td><?php echo (int)$servicio['Id']; ?></td>
                        <td><?php echo htmlspecialchars($servicio['Descripción'], ENT_QUOTES, 'UTF-8'); ?></td>
                        <td><?php echo (int)$servicio['Duración']; ?> min</td>
                        <td><?php echo number_format((float)$servicio['Precio'], 2, ',', '.'); ?> €</td>
                        <?php if (esAdministrador()): ?>
                            <td>
                                <a href="servicios.php?editar=<?php echo (int)$servicio['Id']; ?>" class="btn">Modificar</a>
                            </td>
                        <?php endif; ?>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    <?php else: ?>
        <p>No se encontraron servicios con los criterios indicados.</p>
    <?php endif; ?>
</section>

<?php
$conexion->close();
imprimirPie();
?>