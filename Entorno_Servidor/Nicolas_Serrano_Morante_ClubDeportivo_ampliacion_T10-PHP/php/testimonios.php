<?php
require_once "./conexion.php";
require_once "./funciones.php";

$conexion = conectarBD();
$mensaje = "";
$tipoMensaje = "";

if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["accion"]) && $_POST["accion"] === "insertar") {
    $autor = (int) $_POST["autor"];
    $contenido = trim($_POST["contenido"]);
    $fecha = $_POST["fecha"];

    if ($autor > 0 && $contenido !== "" && $fecha !== "") {
        try {
            $sqlInsert = "INSERT INTO testimonio (Autor, Contenido, fecha) VALUES (?, ?, ?)";
            $stmt = $conexion->prepare($sqlInsert);
            $stmt->bind_param("iss", $autor, $contenido, $fecha);
            $stmt->execute();
            $stmt->close();

            $mensaje = "Testimonio registrado correctamente.";
            $tipoMensaje = "exito";
        } catch (mysqli_sql_exception $e) {
            error_log($e->getMessage());
            $mensaje = "Error al registrar el testimonio.";
            $tipoMensaje = "error";
        }
    } else {
        $mensaje = "Todos los campos son obligatorios.";
        $tipoMensaje = "error";
    }
}

$socios = [];
$testimonios = [];

try {
    $stmtSocios = $conexion->prepare("SELECT Id, Nombre FROM socio ORDER BY Nombre ASC");
    $stmtSocios->execute();
    $resultadoSocios = $stmtSocios->get_result();
    while ($fila = $resultadoSocios->fetch_assoc()) {
        $socios[] = $fila;
    }
    $resultadoSocios->free();
    $stmtSocios->close();

    $sqlTestimonios = "SELECT t.Id, t.Autor, s.Nombre AS NombreSocio, t.Contenido, t.fecha 
                       FROM testimonio t 
                       INNER JOIN socio s ON t.Autor = s.Id 
                       ORDER BY t.fecha DESC, t.Id DESC";
    $stmtTestimonios = $conexion->prepare($sqlTestimonios);
    $stmtTestimonios->execute();
    $resultadoTestimonios = $stmtTestimonios->get_result();
    while ($fila = $resultadoTestimonios->fetch_assoc()) {
        $testimonios[] = $fila;
    }
    $resultadoTestimonios->free();
    $stmtTestimonios->close();
} catch (mysqli_sql_exception $e) {
    error_log($e->getMessage());
    $mensaje = "Error al cargar los testimonios.";
    $tipoMensaje = "error";
}

imprimirCabecera("../", "Testimonios - Club Deportivo");
?>

<?php if ($mensaje !== ""): ?>
    <div class="bloque-inicio" style="border-left: 5px solid <?php echo ($tipoMensaje === 'exito') ? '#2e7d32' : '#c62828'; ?>;">
        <strong><?php echo htmlspecialchars($mensaje, ENT_QUOTES, 'UTF-8'); ?></strong>
    </div>
<?php endif; ?>

<section class="bloque-inicio">
    <h2>Añadir Nuevo Testimonio</h2>

    <?php if (count($socios) > 0): ?>
        <form action="testimonios.php" method="post">
            <input type="hidden" name="accion" value="insertar">

            <label for="autor">Socio autor del testimonio:</label>
            <select id="autor" name="autor" required>
                <option value="">-- Selecciona un socio --</option>
                <?php foreach ($socios as $socio): ?>
                    <option value="<?php echo (int)$socio['Id']; ?>">
                        <?php echo htmlspecialchars($socio['Nombre'], ENT_QUOTES, 'UTF-8') . " (ID: " . (int)$socio['Id'] . ")"; ?>
                    </option>
                <?php endforeach; ?>
            </select>

            <label for="fecha">Fecha del testimonio:</label>
            <input type="date" id="fecha" name="fecha" required value="<?php echo date('Y-m-d'); ?>">

            <label for="contenido">Contenido del testimonio:</label>
            <textarea id="contenido" name="contenido" rows="4" required placeholder="Escribe aquí la opinión o experiencia del socio..."></textarea>

            <button type="submit">Publicar Testimonio</button>
        </form>
    <?php else: ?>
        <p>Debes registrar al menos un socio antes de poder añadir testimonios.</p>
    <?php endif; ?>
</section>

<section class="bloque-inicio">
    <h2>Listado de Testimonios (<?php echo count($testimonios); ?>)</h2>

    <?php if (count($testimonios) > 0): ?>
        <table>
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Autor (Socio)</th>
                    <th>Fecha</th>
                    <th>Contenido</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($testimonios as $testimonio): ?>
                    <tr>
                        <td><?php echo (int)$testimonio['Id']; ?></td>
                        <td><?php echo htmlspecialchars($testimonio['NombreSocio'], ENT_QUOTES, 'UTF-8') . " (ID: " . (int)$testimonio['Autor'] . ")"; ?></td>
                        <td><?php echo date("d/m/Y", strtotime($testimonio['fecha'])); ?></td>
                        <td><?php echo nl2br(htmlspecialchars($testimonio['Contenido'], ENT_QUOTES, 'UTF-8')); ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    <?php else: ?>
        <p>Todavía no hay testimonios registrados.</p>
    <?php endif; ?>
</section>

<?php
$conexion->close();
imprimirPie();
?>