<?php
require_once "./conexion.php";
require_once "./funciones.php";

exigirAdministrador("../");

$conexion = conectarBD();
$mensaje = "";
$tipoMensaje = "";
$hoy = date("Y-m-d");
$horaActual = date("H:i");

if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["accion"]) && $_POST["accion"] === "insertar") {
    $idSocio = (int) $_POST["socio"];
    $idServicio = (int) $_POST["servicio"];
    $fecha = $_POST["fecha"];
    $hora = $_POST["hora"];

    if ($idSocio <= 0 || $idServicio <= 0 || $fecha === "" || $hora === "") {
        $mensaje = "Todos los campos son obligatorios.";
        $tipoMensaje = "error";
    } elseif ($fecha < $hoy || ($fecha === $hoy && $hora < $horaActual)) {
        $mensaje = "No se pueden crear citas en una fecha u hora ya pasada.";
        $tipoMensaje = "error";
    } else {
        try {
            $sqlInsert = "INSERT INTO citas (socio, servicio, Fecha, Hora) VALUES (?, ?, ?, ?)";
            $stmt = $conexion->prepare($sqlInsert);
            $stmt->bind_param("iiss", $idSocio, $idServicio, $fecha, $hora);
            $stmt->execute();
            $stmt->close();

            $mensaje = "Cita registrada correctamente.";
            $tipoMensaje = "exito";
        } catch (mysqli_sql_exception $e) {
            if ($e->getCode() === 1062) {
                $mensaje = "Ese socio ya tiene una cita asignada en esa misma fecha y hora.";
            } else {
                $mensaje = "Error al registrar la cita: " . $e->getMessage();
            }
            $tipoMensaje = "error";
        }
    }
}

if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["accion"]) && $_POST["accion"] === "borrar") {
    $idSocioBorrar = (int) $_POST["socio"];
    $fechaBorrar = $_POST["fecha"];
    $horaBorrar = $_POST["hora"];

    if ($fechaBorrar <= $hoy) {
        $mensaje = "Solo se pueden cancelar citas con antelación (hasta el día anterior). No se pueden borrar citas de hoy ni pasadas.";
        $tipoMensaje = "error";
    } else {
        $sqlDelete = "DELETE FROM citas WHERE socio = ? AND Fecha = ? AND Hora = ? AND Fecha > CURDATE()";
        $stmt = $conexion->prepare($sqlDelete);
        $stmt->bind_param("iss", $idSocioBorrar, $fechaBorrar, $horaBorrar);
        $stmt->execute();

        if ($stmt->affected_rows > 0) {
            $mensaje = "Cita cancelada y eliminada correctamente.";
            $tipoMensaje = "exito";
        } else {
            $mensaje = "No se pudo cancelar la cita.";
            $tipoMensaje = "error";
        }
        $stmt->close();
    }
}

$mes = isset($_GET["mes"]) ? (int) $_GET["mes"] : (int) date("n");
$anio = isset($_GET["anio"]) ? (int) $_GET["anio"] : (int) date("Y");

if ($mes < 1) {
    $mes = 12;
    $anio--;
} elseif ($mes > 12) {
    $mes = 1;
    $anio++;
}

$mesAnterior = $mes - 1;
$anioAnterior = $anio;
if ($mesAnterior < 1) {
    $mesAnterior = 12;
    $anioAnterior--;
}

$mesSiguiente = $mes + 1;
$anioSiguiente = $anio;
if ($mesSiguiente > 12) {
    $mesSiguiente = 1;
    $anioSiguiente++;
}

$nombresMeses = [
    1 => "Enero",
    2 => "Febrero",
    3 => "Marzo",
    4 => "Abril",
    5 => "Mayo",
    6 => "Junio",
    7 => "Julio",
    8 => "Agosto",
    9 => "Septiembre",
    10 => "Octubre",
    11 => "Noviembre",
    12 => "Diciembre"
];

$primerDiaTimestamp = mktime(0, 0, 0, $mes, 1, $anio);
$totalDiasMes = (int) date("t", $primerDiaTimestamp);
$diaSemanaInicio = (int) date("N", $primerDiaTimestamp);

$fechaInicioMes = sprintf("%04d-%02d-01", $anio, $mes);
$fechaFinMes = sprintf("%04d-%02d-%02d", $anio, $mes, $totalDiasMes);

$sqlMes = "SELECT c.socio, c.servicio, c.Fecha, c.Hora, s.Nombre AS NombreSocio, s.`Teléfono` AS TelefonoSocio, srv.`Descripción` AS NombreServicio
           FROM citas c
           INNER JOIN socio s ON c.socio = s.Id
           INNER JOIN servicio srv ON c.servicio = srv.Id
           WHERE c.Fecha BETWEEN ? AND ?
           ORDER BY c.Fecha ASC, c.Hora ASC";
$stmtMes = $conexion->prepare($sqlMes);
$stmtMes->bind_param("ss", $fechaInicioMes, $fechaFinMes);
$stmtMes->execute();
$resMes = $stmtMes->get_result();

$citasPorDia = [];
while ($fila = $resMes->fetch_assoc()) {
    $citasPorDia[$fila["Fecha"]][] = $fila;
}
$resMes->free();
$stmtMes->close();

$diaSeleccionado = isset($_GET["dia"]) ? $_GET["dia"] : "";
$citasDiaSeleccionado = [];
if ($diaSeleccionado !== "") {
    $sqlDia = "SELECT c.socio, c.servicio, c.Fecha, c.Hora, s.Nombre AS NombreSocio, s.`Teléfono` AS TelefonoSocio, srv.`Descripción` AS NombreServicio
               FROM citas c
               INNER JOIN socio s ON c.socio = s.Id
               INNER JOIN servicio srv ON c.servicio = srv.Id
               WHERE c.Fecha = ?
               ORDER BY c.Hora ASC";
    $stmtDia = $conexion->prepare($sqlDia);
    $stmtDia->bind_param("s", $diaSeleccionado);
    $stmtDia->execute();
    $resDia = $stmtDia->get_result();
    while ($fila = $resDia->fetch_assoc()) {
        $citasDiaSeleccionado[] = $fila;
    }
    $resDia->free();
    $stmtDia->close();
}

$tipoBusqueda = isset($_GET["tipo_busqueda"]) ? $_GET["tipo_busqueda"] : "socio";
$valorBusqueda = isset($_GET["valor_busqueda"]) ? trim($_GET["valor_busqueda"]) : "";
$resultadosBusqueda = [];

if ($valorBusqueda !== "") {
    if ($tipoBusqueda === "fecha") {
        $sqlBuscar = "SELECT c.socio, c.servicio, c.Fecha, c.Hora, s.Nombre AS NombreSocio, s.`Teléfono` AS TelefonoSocio, srv.`Descripción` AS NombreServicio
                      FROM citas c
                      INNER JOIN socio s ON c.socio = s.Id
                      INNER JOIN servicio srv ON c.servicio = srv.Id
                      WHERE c.Fecha = ?
                      ORDER BY c.Fecha ASC, c.Hora ASC";
        $stmtBuscar = $conexion->prepare($sqlBuscar);
        $stmtBuscar->bind_param("s", $valorBusqueda);
    } elseif ($tipoBusqueda === "servicio") {
        $patron = "%" . $valorBusqueda . "%";
        $sqlBuscar = "SELECT c.socio, c.servicio, c.Fecha, c.Hora, s.Nombre AS NombreSocio, s.`Teléfono` AS TelefonoSocio, srv.`Descripción` AS NombreServicio
                      FROM citas c
                      INNER JOIN socio s ON c.socio = s.Id
                      INNER JOIN servicio srv ON c.servicio = srv.Id
                      WHERE srv.`Descripción` LIKE ?
                      ORDER BY c.Fecha ASC, c.Hora ASC";
        $stmtBuscar = $conexion->prepare($sqlBuscar);
        $stmtBuscar->bind_param("s", $patron);
    } else {
        $patron = "%" . $valorBusqueda . "%";
        $sqlBuscar = "SELECT c.socio, c.servicio, c.Fecha, c.Hora, s.Nombre AS NombreSocio, s.`Teléfono` AS TelefonoSocio, srv.`Descripción` AS NombreServicio
                      FROM citas c
                      INNER JOIN socio s ON c.socio = s.Id
                      INNER JOIN servicio srv ON c.servicio = srv.Id
                      WHERE s.Nombre LIKE ?
                      ORDER BY c.Fecha ASC, c.Hora ASC";
        $stmtBuscar = $conexion->prepare($sqlBuscar);
        $stmtBuscar->bind_param("s", $patron);
    }

    $stmtBuscar->execute();
    $resBuscar = $stmtBuscar->get_result();
    while ($fila = $resBuscar->fetch_assoc()) {
        $resultadosBusqueda[] = $fila;
    }
    $resBuscar->free();
    $stmtBuscar->close();
}

$stmtSocios = $conexion->prepare("SELECT Id, Nombre, `Teléfono` FROM socio WHERE Id > 0 ORDER BY Nombre ASC");
$stmtSocios->execute();
$resultadoSocios = $stmtSocios->get_result();

$stmtServicios = $conexion->prepare("SELECT Id, `Descripción`, `Duración`, Precio FROM servicio ORDER BY `Descripción` ASC");
$stmtServicios->execute();
$resultadoServicios = $stmtServicios->get_result();

imprimirCabecera("../", "Agenda y Citas - Club Deportivo");
?>

<?php if ($mensaje !== ""): ?>
    <div class="bloque-inicio" style="border-left: 5px solid <?php echo ($tipoMensaje === 'exito') ? '#2e7d32' : '#c62828'; ?>;">
        <strong><?php echo htmlspecialchars($mensaje, ENT_QUOTES, 'UTF-8'); ?></strong>
    </div>
<?php endif; ?>

<section class="bloque-inicio">
    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 1rem; flex-wrap: wrap; gap: 0.5rem;">
        <a href="citas.php?mes=<?php echo $mesAnterior; ?>&anio=<?php echo $anioAnterior; ?>" class="btn">&laquo; Mes anterior</a>
        <h2 style="border: none; margin: 0;">Calendario: <?php echo $nombresMeses[$mes] . " " . $anio; ?></h2>
        <a href="citas.php?mes=<?php echo $mesSiguiente; ?>&anio=<?php echo $anioSiguiente; ?>" class="btn">Mes siguiente &raquo;</a>
    </div>

    <table>
        <thead>
            <tr>
                <th>Lunes</th>
                <th>Martes</th>
                <th>Miércoles</th>
                <th>Jueves</th>
                <th>Viernes</th>
                <th>Sábado</th>
                <th>Domingo</th>
            </tr>
        </thead>
        <tbody>
            <tr>
                <?php
                for ($i = 1; $i < $diaSemanaInicio; $i++) {
                    echo "<td style='background-color: #f0f0f0;'></td>";
                }

                $columnaActual = $diaSemanaInicio;
                for ($dia = 1; $dia <= $totalDiasMes; $dia++) {
                    $fechaCelda = sprintf("%04d-%02d-%02d", $anio, $mes, $dia);
                    $tieneCitas = isset($citasPorDia[$fechaCelda]);
                    $numCitas = $tieneCitas ? count($citasPorDia[$fechaCelda]) : 0;
                    $esHoy = ($fechaCelda === $hoy);

                    $estiloCelda = "vertical-align: top; height: 85px;";
                    if ($tieneCitas) {
                        $estiloCelda .= " background-color: #e3f2fd;";
                    }
                    if ($esHoy) {
                        $estiloCelda .= " border: 2px solid #1e3a5f;";
                    }

                    echo "<td style='$estiloCelda'>";
                    echo "<strong>$dia</strong>";
                    if ($tieneCitas) {
                        echo "<div style='margin-top: 0.4rem;'>";
                        echo "<a href='citas.php?mes=$mes&anio=$anio&dia=$fechaCelda' class='btn' style='padding: 0.25rem 0.5rem; font-size: 0.85rem;'>Ver ($numCitas)</a>";
                        echo "</div>";
                    }
                    echo "</td>";

                    if ($columnaActual === 7 && $dia < $totalDiasMes) {
                        echo "</tr><tr>";
                        $columnaActual = 1;
                    } else {
                        $columnaActual++;
                    }
                }

                while ($columnaActual > 1 && $columnaActual <= 7) {
                    echo "<td style='background-color: #f0f0f0;'></td>";
                    $columnaActual++;
                }
                ?>
            </tr>
        </tbody>
    </table>

    <?php if ($diaSeleccionado !== ""): ?>
        <div style="margin-top: 1.5rem; padding-top: 1rem; border-top: 2px solid #e1e5eb;">
            <h3>Citas del día <?php echo date("d/m/Y", strtotime($diaSeleccionado)); ?></h3>
            <?php if (count($citasDiaSeleccionado) > 0): ?>
                <table>
                    <thead>
                        <tr>
                            <th>Fecha</th>
                            <th>Hora</th>
                            <th>Socio</th>
                            <th>Teléfono</th>
                            <th>Servicio</th>
                            <th>Acciones</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($citasDiaSeleccionado as $cita): ?>
                            <tr>
                                <td><?php echo date("d/m/Y", strtotime($cita['Fecha'])); ?></td>
                                <td><?php echo substr($cita['Hora'], 0, 5); ?></td>
                                <td><?php echo htmlspecialchars($cita['NombreSocio'], ENT_QUOTES, 'UTF-8'); ?></td>
                                <td><?php echo htmlspecialchars($cita['TelefonoSocio'], ENT_QUOTES, 'UTF-8'); ?></td>
                                <td><?php echo htmlspecialchars($cita['NombreServicio'], ENT_QUOTES, 'UTF-8'); ?></td>
                                <td>
                                    <?php if ($cita['Fecha'] > $hoy): ?>
                                        <form action="citas.php?mes=<?php echo $mes; ?>&anio=<?php echo $anio; ?>&dia=<?php echo $diaSeleccionado; ?>" method="post" style="margin: 0;">
                                            <input type="hidden" name="accion" value="borrar">
                                            <input type="hidden" name="socio" value="<?php echo (int) $cita['socio']; ?>">
                                            <input type="hidden" name="fecha" value="<?php echo htmlspecialchars($cita['Fecha'], ENT_QUOTES, 'UTF-8'); ?>">
                                            <input type="hidden" name="hora" value="<?php echo htmlspecialchars($cita['Hora'], ENT_QUOTES, 'UTF-8'); ?>">
                                            <button type="submit" style="background-color: #c62828; margin: 0;" onclick="return confirm('¿Seguro que deseas cancelar esta cita?');">Cancelar cita</button>
                                        </form>
                                    <?php else: ?>
                                        <span style="color: #777; font-size: 0.9rem;">No cancelable</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php else: ?>
                <p>No hay citas registradas para este día.</p>
            <?php endif; ?>
        </div>
    <?php endif; ?>
</section>

<section class="bloque-inicio">
    <h2>Asignar Nueva Cita</h2>

    <?php if ($resultadoSocios->num_rows > 0 && $resultadoServicios->num_rows > 0): ?>
        <form action="citas.php?mes=<?php echo $mes; ?>&anio=<?php echo $anio; ?>" method="post">
            <input type="hidden" name="accion" value="insertar">

            <label for="socio">Socio:</label>
            <select id="socio" name="socio" required>
                <option value="">-- Selecciona un socio --</option>
                <?php while ($socio = $resultadoSocios->fetch_assoc()): ?>
                    <option value="<?php echo (int) $socio['Id']; ?>">
                        <?php echo htmlspecialchars($socio['Nombre'] . " (" . $socio['Teléfono'] . ")", ENT_QUOTES, 'UTF-8'); ?>
                    </option>
                <?php endwhile; ?>
            </select>

            <label for="servicio">Servicio:</label>
            <select id="servicio" name="servicio" required>
                <option value="">-- Selecciona un servicio --</option>
                <?php while ($srv = $resultadoServicios->fetch_assoc()): ?>
                    <option value="<?php echo (int) $srv['Id']; ?>">
                        <?php echo htmlspecialchars($srv['Descripción'] . " - " . $srv['Duración'] . " min (" . number_format((float)$srv['Precio'], 2, ',', '.') . " €)", ENT_QUOTES, 'UTF-8'); ?>
                    </option>
                <?php endwhile; ?>
            </select>

            <label for="fecha">Fecha de la cita:</label>
            <input type="date" id="fecha" name="fecha" min="<?php echo $hoy; ?>" required value="<?php echo $hoy; ?>">

            <label for="hora">Hora de la cita:</label>
            <input type="time" id="hora" name="hora" required>

            <button type="submit">Reservar Cita</button>
        </form>
    <?php else: ?>
        <p>Necesitas tener al menos un socio y un servicio registrados para poder crear citas.</p>
    <?php endif; ?>
</section>

<section class="bloque-inicio">
    <h2>Buscar Citas</h2>
    <form action="citas.php" method="get">
        <input type="hidden" name="mes" value="<?php echo $mes; ?>">
        <input type="hidden" name="anio" value="<?php echo $anio; ?>">

        <label for="tipo_busqueda">Buscar por:</label>
        <select id="tipo_busqueda" name="tipo_busqueda">
            <option value="socio" <?php echo ($tipoBusqueda === 'socio') ? 'selected' : ''; ?>>Nombre del socio</option>
            <option value="fecha" <?php echo ($tipoBusqueda === 'fecha') ? 'selected' : ''; ?>>Fecha (AAAA-MM-DD)</option>
            <option value="servicio" <?php echo ($tipoBusqueda === 'servicio') ? 'selected' : ''; ?>>Servicio contratado</option>
        </select>

        <label for="valor_busqueda">Término o fecha a buscar:</label>
        <input type="text" id="valor_busqueda" name="valor_busqueda" placeholder="Ej: Laura, Pádel o 2026-12-10" value="<?php echo htmlspecialchars($valorBusqueda, ENT_QUOTES, 'UTF-8'); ?>">

        <button type="submit">Buscar Cita</button>
        <?php if ($valorBusqueda !== ""): ?>
            <a href="citas.php?mes=<?php echo $mes; ?>&anio=<?php echo $anio; ?>" class="btn" style="background-color: #6c757d;">Limpiar búsqueda</a>
        <?php endif; ?>
    </form>

    <?php if ($valorBusqueda !== ""): ?>
        <h3 style="margin-top: 1.5rem;">Resultados de búsqueda (<?php echo count($resultadosBusqueda); ?>)</h3>
        <?php if (count($resultadosBusqueda) > 0): ?>
            <table>
                <thead>
                    <tr>
                        <th>Fecha</th>
                        <th>Hora</th>
                        <th>Socio</th>
                        <th>Teléfono</th>
                        <th>Servicio</th>
                        <th>Acciones</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($resultadosBusqueda as $cita): ?>
                        <tr>
                            <td><?php echo date("d/m/Y", strtotime($cita['Fecha'])); ?></td>
                            <td><?php echo substr($cita['Hora'], 0, 5); ?></td>
                            <td><?php echo htmlspecialchars($cita['NombreSocio'], ENT_QUOTES, 'UTF-8'); ?></td>
                            <td><?php echo htmlspecialchars($cita['TelefonoSocio'], ENT_QUOTES, 'UTF-8'); ?></td>
                            <td><?php echo htmlspecialchars($cita['NombreServicio'], ENT_QUOTES, 'UTF-8'); ?></td>
                            <td>
                                <?php if ($cita['Fecha'] > $hoy): ?>
                                    <form action="citas.php?mes=<?php echo $mes; ?>&anio=<?php echo $anio; ?>&tipo_busqueda=<?php echo urlencode($tipoBusqueda); ?>&valor_busqueda=<?php echo urlencode($valorBusqueda); ?>" method="post" style="margin: 0;">
                                        <input type="hidden" name="accion" value="borrar">
                                        <input type="hidden" name="socio" value="<?php echo (int) $cita['socio']; ?>">
                                        <input type="hidden" name="fecha" value="<?php echo htmlspecialchars($cita['Fecha'], ENT_QUOTES, 'UTF-8'); ?>">
                                        <input type="hidden" name="hora" value="<?php echo htmlspecialchars($cita['Hora'], ENT_QUOTES, 'UTF-8'); ?>">
                                        <button type="submit" style="background-color: #c62828; margin: 0;" onclick="return confirm('¿Seguro que deseas cancelar esta cita?');">Cancelar cita</button>
                                    </form>
                                <?php else: ?>
                                    <span style="color: #777; font-size: 0.9rem;">No cancelable</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php else: ?>
            <p>No se encontraron citas con ese criterio.</p>
        <?php endif; ?>
    <?php endif; ?>
</section>

<?php
$resultadoSocios->free();
$stmtSocios->close();
$resultadoServicios->free();
$stmtServicios->close();
$conexion->close();

imprimirPie();
?>